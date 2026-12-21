#!/usr/bin/env python3
"""quality_gate.py - read-only AdSense/low-value-content gate (CODEX-ROADMAP-4-SITES, X-B).
Usage: quality_gate.py DOMAIN [--min-words 600] [--out docs/quality/DOMAIN.md] [--json]
Exit 1 if any published post fails. Pages (utility/legal) are only reported, not failed."""
import sys, re, json, html, argparse, urllib.request
UA = {"User-Agent": "Mozilla/5.0 quality-gate"}
BLACKLIST = [r"ikke testet", r"anbefaler ingen", r"we have not tested", r"in this article,? we will",
             r"i denne artikel (vil vi|skal vi)", r"as an ai", r"lorem ipsum", r"\[(?:todo|tbd|insert)[^\]]*\]"]
def get(u):
    with urllib.request.urlopen(urllib.request.Request(u, headers=UA), timeout=40) as r:
        return json.load(r), r.headers
def fetch_all(d, kind):
    out, pg = [], 1
    while True:
        try:
            data, h = get(f"https://{d}/wp-json/wp/v2/{kind}?per_page=100&page={pg}&status=publish&_fields=link,slug,title,content,meta")
        except Exception:
            break
        out += data
        if pg >= int(h.get("X-WP-TotalPages", 1)): break
        pg += 1
    return out
def text(h):
    h = re.sub(r"<(script|style)[^>]*>.*?</\1>", " ", h, flags=re.S)
    return html.unescape(re.sub(r"<[^>]+>", " ", h))
def check(item, min_words):
    h = item["content"]["rendered"]; t = text(h); w = len(t.split()); f = []
    if w < min_words: f.append(f"for kort ({w} ord < {min_words})")
    for b in BLACKLIST:
        if re.search(b, t, re.I): f.append(f"skabelonfrase: /{b}/")
    paras = [p.strip() for p in re.findall(r"<p[^>]*>(.*?)</p>", h, flags=re.S)]
    paras = [text(p).strip() for p in paras if len(text(p).split()) > 12]
    if len(paras) != len(set(paras)): f.append("gentagne afsnit")
    if len(re.findall(r"<h[23]", h)) < 2 and w >= min_words: f.append("<2 underoverskrifter")
    if "/go/" in h and not re.search(r"affiliate|reklame|provision|commission|sponsor", t, re.I):
        f.append("affiliate-links uden oplysning")
    if "/go/" in h and not re.search(r'rel="[^"]*(sponsored)', h): f.append("/go/ uden rel=sponsored")
    return w, f
def main():
    ap = argparse.ArgumentParser(); ap.add_argument("domain"); ap.add_argument("--min-words", type=int, default=600)
    ap.add_argument("--out"); ap.add_argument("--json", action="store_true"); a = ap.parse_args()
    posts, pages = fetch_all(a.domain, "posts"), fetch_all(a.domain, "pages")
    res = []
    for kind, items in (("post", posts), ("page", pages)):
        for it in items:
            w, f = check(it, a.min_words if kind == "post" else 0 if False else 150)
            res.append({"type": kind, "url": it["link"], "words": w, "fails": f})
    pf = [r for r in res if r["type"] == "post" and r["fails"]]
    npost = sum(r["type"] == "post" for r in res)
    summ = f"{a.domain}: {npost-len(pf)}/{npost} posts bestaar gate; {sum(1 for r in res if r['type']=='page' and r['fails'])} sider med fund"
    if a.json: print(json.dumps({"summary": summ, "results": res}, ensure_ascii=False, indent=1))
    else:
        print(summ)
        for r in sorted(res, key=lambda r: r["words"]):
            if r["fails"]: print(f"  [{r['type']}] {r['words']:>5} {r['url']}  -> {'; '.join(r['fails'])}")
    if a.out:
        import os; os.makedirs(os.path.dirname(a.out) or ".", exist_ok=True)
        with open(a.out, "w") as fh:
            fh.write(f"# Kvalitetsgate {a.domain}\n\n{summ}\n\n| Type | Ord | URL | Fund |\n|---|---|---|---|\n")
            for r in sorted(res, key=lambda r: r["words"]):
                fh.write(f"| {r['type']} | {r['words']} | {r['url']} | {'; '.join(r['fails']) or 'OK'} |\n")
    sys.exit(1 if pf else 0)
if __name__ == "__main__": main()
