#!/usr/bin/env python3
"""live_baseline.py - read-only live-maaling af et WordPress-site (kun standardbibliotek).

Brug:
  python3 live_baseline.py brygguiden.dk [--out docs/evidence/live-2026-12-17] [--min-words 600] [--workers 8]

Skriver <out>.json og <out>.md. Kun GET/HEAD, ingen login, ingen skrivning. Exit-kode 0 = ingen
blokerende fund, 1 = mindst ét blokerende fund (doede /go/-links, noindex paa sitemap-URL, 404 i
sitemap, <min-words indekserbare indlaeg over graense, Google-tags uden samtykkeblokering).
"""
import argparse, collections, concurrent.futures as cf, html, json, re, sys, urllib.error, urllib.request

UA = "Mozilla/5.0 (live-baseline; read-only)"


class NoRedirect(urllib.request.HTTPRedirectHandler):
    def redirect_request(self, *a, **k):
        return None


def fetch(url, timeout=30, follow=True, method="GET"):
    req = urllib.request.Request(url, headers={"User-Agent": UA}, method=method)
    opener = urllib.request.build_opener() if follow else urllib.request.build_opener(NoRedirect)
    try:
        with opener.open(req, timeout=timeout) as r:
            body = r.read() if method == "GET" else b""
            return r.status, dict(r.headers), body.decode("utf-8", "replace")
    except urllib.error.HTTPError as e:
        body = e.read().decode("utf-8", "replace") if method == "GET" else ""
        return e.code, dict(e.headers or {}), body
    except Exception as e:  # netvaerksfejl
        return 0, {}, f"ERR {e}"


def locs(xml):
    return [html.unescape(x) for x in re.findall(r"<loc>\s*([^<\s]+)\s*</loc>", xml)]


def sitemap_urls(base):
    for cand in ("/sitemap_index.xml", "/wp-sitemap.xml", "/sitemap.xml"):
        st, _, body = fetch(base + cand)
        if st == 200 and "<loc>" in body:
            out, seen = [], set()
            stack = locs(body)
            while stack:
                u = stack.pop(0)
                if u.endswith(".xml"):
                    if u in seen:
                        continue
                    seen.add(u)
                    s2, _, b2 = fetch(u)
                    if s2 == 200:
                        stack += locs(b2)
                else:
                    out.append(u)
            return cand, sorted(set(out))
    return None, []


def main_html(h):
    m = re.search(r"<main[^>]*>(.*?)</main>", h, re.S | re.I) or re.search(r"<article[^>]*>(.*?)</article>", h, re.S | re.I)
    b = m.group(1) if m else h
    return re.sub(r"<(script|style|noscript|svg|form|nav|footer|header|aside)[^>]*>.*?</\1>", " ", b, flags=re.S | re.I)


def analyse(url):
    st, _, h = fetch(url)
    b = main_html(h)
    text = re.sub(r"\s+", " ", html.unescape(re.sub(r"<[^>]+>", " ", b))).strip()
    paras = [re.sub(r"\s+", " ", html.unescape(re.sub(r"<[^>]+>", "", p))).strip() for p in re.findall(r"<p[^>]*>(.*?)</p>", b, re.S | re.I)]
    return dict(
        url=url, status=st, words=len(text.split()),
        noindex=bool(re.search(r"<meta[^>]+name=[\"']robots[\"'][^>]*noindex", h, re.I)),
        canonical=bool(re.search(r"rel=[\"']canonical[\"']", h, re.I)),
        go=sorted(set(re.findall(r"href=[\"']([^\"']*/go/[^\"']*)[\"']", b))),
        imgs=len(re.findall(r"<img", b, re.I)), h2=len(re.findall(r"<h2", b, re.I)),
        schema=sorted(set(re.findall(r"\"@type\"\s*:\s*\"(FAQPage|Article|HowTo|Product|BreadcrumbList|Organization)\"", h))),
        paras=[p for p in paras if len(p) > 60],
    )


def markers(home):
    def has(p):
        return len(re.findall(p, home, re.I))
    scripts = re.findall(r"<script[^>]*>", home, re.I)
    gated = [s for s in scripts if re.search(r"type=[\"']text/plain[\"']|data-category|data-cmplz|cmplz-script", s, re.I)]
    return dict(
        gtag=has(r"googletagmanager\.com/gtag/js"), gtm=has(r"googletagmanager\.com/gtm\.js"),
        adsense_script=has(r"pagead2\.googlesyndication\.com/pagead/js/adsbygoogle"),
        adsense_ungated=len([s for s in scripts if "adsbygoogle" in s and s not in gated]),
        gtag_ungated=len([s for s in scripts if "googletagmanager.com/gtag/js" in s and s not in gated]),
        consent_plugin=bool(has(r"cmplz|complianz|cookiebot|cookieyes|iubenda|borlabs")),
        consent_banner_markup=bool(has(r"cmplz-cookiebanner|cookiebanner|cookie-notice")),
        ldjson=has(r"application/ld\+json"),
    )


def main():
    ap = argparse.ArgumentParser()
    ap.add_argument("domain"); ap.add_argument("--out", default=None)
    ap.add_argument("--min-words", type=int, default=600); ap.add_argument("--workers", type=int, default=8)
    a = ap.parse_args()
    base = "https://" + a.domain.strip("/")
    R = {"domain": a.domain, "blocking": [], "warnings": []}

    st, _, home = fetch(base + "/")
    R["home_status"] = st
    R["markers"] = markers(home) if st == 200 else {}
    for p in ("/robots.txt", "/ads.txt", "/llms.txt"):
        s, _, b = fetch(base + p)
        R[p] = s
        if p == "/ads.txt" and s == 200:
            R["ads_txt_publishers"] = sorted(set(re.findall(r"pub-\d+", b)))
        if p == "/robots.txt" and s == 200:
            R["robots_sitemaps"] = re.findall(r"(?im)^sitemap:\s*(\S+)", b)
    for kind in ("posts", "pages"):
        s, hd, _ = fetch(f"{base}/wp-json/wp/v2/{kind}?per_page=1", method="GET")
        R[f"rest_{kind}"] = int(hd.get("X-WP-Total", hd.get("x-wp-total", -1))) if s == 200 else None
    s, _, j = fetch(base + "/wp-json/")
    try:
        d = json.loads(j); R["site_name"] = d.get("name"); R["namespaces"] = d.get("namespaces", [])
    except Exception:
        R["site_name"] = None; R["namespaces"] = []

    smap, urls = sitemap_urls(base)
    R["sitemap"] = smap; R["sitemap_urls"] = len(urls)
    with cf.ThreadPoolExecutor(a.workers) as ex:
        pages = list(ex.map(analyse, urls))

    codes = collections.Counter(p["status"] for p in pages)
    R["status_codes"] = dict(codes)
    R["noindex_in_sitemap"] = [p["url"] for p in pages if p["noindex"]]
    R["no_canonical"] = [p["url"] for p in pages if not p["canonical"]]
    R["non_200"] = [(p["url"], p["status"]) for p in pages if p["status"] != 200]
    words = sorted(p["words"] for p in pages if p["status"] == 200)
    R["words"] = dict(median=words[len(words) // 2] if words else 0, min=words[0] if words else 0, max=words[-1] if words else 0,
                      lt300=sum(w < 300 for w in words), lt600=sum(w < 600 for w in words), lt900=sum(w < 900 for w in words))
    R["thin"] = [(p["words"], p["url"]) for p in sorted(pages, key=lambda p: p["words"]) if p["status"] == 200 and p["words"] < a.min_words][:60]
    R["no_images"] = sum(p["imgs"] == 0 for p in pages)
    R["no_schema"] = sum(not p["schema"] for p in pages)

    cnt = collections.Counter()
    for p in pages:
        for t in set(p["paras"]):
            cnt[t] += 1
    R["repeated_paragraphs"] = [(c, t[:140]) for t, c in cnt.most_common(8) if c >= 4]

    gos = sorted({g if g.startswith("http") else base + g for p in pages for g in p["go"]})
    chk = []
    for g in gos:
        s, hd, _ = fetch(g, follow=False, method="GET")
        loc = hd.get("Location") or hd.get("location") or ""
        chk.append((s, re.sub(r"(?<=[?&])(partnerid|id|tag|ref|aff|sid)=[^&]*", r"\1=<redigeret>", loc)[:80], g))
    R["go_links"] = len(gos)
    R["go_redirect_summary"] = dict(collections.Counter(c[0] for c in chk))
    R["go_dead"] = [c for c in chk if not (300 <= c[0] < 400)]
    R["pages_with_go"] = sum(bool(p["go"]) for p in pages)

    m = R["markers"]
    if R["go_dead"]:
        R["blocking"].append(f"{len(R['go_dead'])} /go/-links omdirigerer ikke (doede)")
    if R["noindex_in_sitemap"]:
        R["blocking"].append(f"{len(R['noindex_in_sitemap'])} noindex-URL'er i sitemap")
    if R["non_200"]:
        R["blocking"].append(f"{len(R['non_200'])} sitemap-URL'er svarer ikke 200")
    if m.get("gtag_ungated") or m.get("adsense_ungated"):
        R["blocking"].append("Google-tag/AdSense-script uden samtykkeblokering i HTML (bekraeft med browsertest)")
    if not m.get("consent_plugin") and (m.get("gtag") or m.get("gtm") or m.get("adsense_script")):
        R["blocking"].append("Google-tags tilstede men intet samtykkeplugin fundet")
    if R["words"]["lt600"] and R["words"]["lt600"] / max(1, len(words)) > 0.15:
        R["warnings"].append(f"{R['words']['lt600']} af {len(words)} sider har under 600 ord")
    for c, t in R["repeated_paragraphs"]:
        if re.search(r"ikke testet|anbefaler ingen|no recommendation|we have not tested", t, re.I):
            R["blocking"].append(f"skabelonlinje paa {c} sider: {t[:80]}")

    out = a.out
    if out:
        json.dump({k: v for k, v in R.items()}, open(out + ".json", "w"), ensure_ascii=False, indent=1, default=str)
        with open(out + ".md", "w") as f:
            f.write(f"# Live-baseline {a.domain}\n\n")
            for k in ("home_status", "site_name", "sitemap", "sitemap_urls", "rest_posts", "rest_pages", "status_codes", "words", "no_images", "no_schema",
                      "go_links", "pages_with_go", "go_redirect_summary", "markers", "ads_txt_publishers"):
                f.write(f"- **{k}**: `{R.get(k)}`\n")
            f.write("\n## Blokerende\n" + ("\n".join(f"- {b}" for b in R["blocking"]) or "- ingen") + "\n")
            f.write("\n## Advarsler\n" + ("\n".join(f"- {b}" for b in R["warnings"]) or "- ingen") + "\n")
            f.write("\n## Tynde sider\n" + "\n".join(f"- {w} ord: {u}" for w, u in R["thin"]) + "\n")
            f.write("\n## Doede /go/-links\n" + ("\n".join(f"- {s} {g}" for s, _, g in R["go_dead"]) or "- ingen") + "\n")
    else:
        print(json.dumps(R, ensure_ascii=False, indent=1, default=str))
    print(f"[{a.domain}] urls={R['sitemap_urls']} blocking={len(R['blocking'])} warnings={len(R['warnings'])}", file=sys.stderr)
    sys.exit(1 if R["blocking"] else 0)


if __name__ == "__main__":
    main()
