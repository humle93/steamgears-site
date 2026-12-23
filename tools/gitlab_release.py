#!/usr/bin/env python3
"""tools/gitlab_release.py — Byg og udgiv Steamgears Autopilot på GitLab Releases + Package Registry.

Bygger den deterministiske zip + `.sha256` med `tools/release.build_zip()`, uploader begge filer til
GitLab Generic Package Registry og opretter (eller opdaterer) GitLab-releasen `v<version>` med direkte
asset-links til `.zip` og `.zip.sha256` — præcis som `SGAP_Updater` i WordPress forventer.

Brug:
    python3 tools/gitlab_release.py --dry-run
    python3 tools/gitlab_release.py --publish --copy-to /storage/emulated/0/Download
"""

from __future__ import annotations

import argparse
import json
import os
from pathlib import Path
import shutil
import subprocess
import sys
import tempfile
import urllib.error
import urllib.parse
import urllib.request

ROOT = Path(__file__).resolve().parent.parent
if str(ROOT) not in sys.path:
    sys.path.insert(0, str(ROOT))

from tools.release import PLUGIN_MAIN, build_zip, parse_header_version, tag_name  # noqa: E402

DEFAULT_PROJECT = "humle93/steamgears-site"
DEFAULT_API_BASE = "https://gitlab.com/api/v4"


def _load_token() -> str:
    env_tok = (os.environ.get("GITLAB_TOKEN") or "").strip()
    if env_tok:
        return env_tok
    cfg = Path.home() / ".config" / "gitlab_token"
    if cfg.is_file():
        return cfg.read_text(encoding="utf-8").strip()
    return ""


def _extract_latest_changelog(version: str) -> str:
    cl_path = ROOT / "plugins" / "steamgears-autopilot" / "CHANGELOG.md"
    if not cl_path.is_file():
        return f"Steamgears Autopilot v{version}"
    lines = cl_path.read_text(encoding="utf-8").splitlines()
    collecting = False
    out: list[str] = []
    for line in lines:
        if line.startswith(f"## {version}"):
            collecting = True
            out.append(line)
            continue
        if collecting:
            if line.startswith("## "):
                break
            out.append(line)
    return "\n".join(out).strip() or f"Steamgears Autopilot v{version}"


def _api_request(
    method: str,
    url: str,
    token: str,
    *,
    body_bytes: bytes | None = None,
    content_type: str = "application/json",
) -> tuple[int, dict | list | str]:
    headers = {
        "PRIVATE-TOKEN": token,
        "User-Agent": "Steamgears-GitLabRelease/1.0",
    }
    if body_bytes is not None:
        headers["Content-Type"] = content_type
    req = urllib.request.Request(url, data=body_bytes, headers=headers, method=method)
    try:
        with urllib.request.urlopen(req, timeout=60) as resp:
            raw = resp.read().decode("utf-8", errors="replace")
            try:
                return resp.status, json.loads(raw)
            except ValueError:
                return resp.status, raw
    except urllib.error.HTTPError as exc:
        raw = exc.read().decode("utf-8", errors="replace")
        try:
            return exc.code, json.loads(raw)
        except ValueError:
            return exc.code, raw


def main() -> int:
    parser = argparse.ArgumentParser(description=__doc__)
    parser.add_argument("--project", default=DEFAULT_PROJECT, help="GitLab project path eller ID")
    parser.add_argument("--api-base", default=DEFAULT_API_BASE, help="GitLab API v4 base URL")
    parser.add_argument("--dry-run", action="store_true", help="Byg og verificér uden at uploade til GitLab")
    parser.add_argument("--publish", action="store_true", help="Tag, upload pakker og opret GitLab Release")
    parser.add_argument("--copy-to", default="", help="Valgfri lokal mappe til kopi af .zip og .sha256")
    args = parser.parse_args()

    php_src = (ROOT / PLUGIN_MAIN).read_text(encoding="utf-8")
    version = parse_header_version(php_src)
    if not version:
        print(f"FEJL: Kunne ikke læse Version: fra {PLUGIN_MAIN}", file=sys.stderr)
        return 1

    tag = tag_name(version)
    notes = _extract_latest_changelog(version)

    with tempfile.TemporaryDirectory() as tmp:
        out_dir = Path(tmp)
        zip_path, sha256 = build_zip(out_dir, ROOT)
        sha_path = Path(str(zip_path) + ".sha256")
        if not sha_path.is_file():
            sha_path.write_text(f"{sha256}  {zip_path.name}\n", encoding="utf-8")

        print(f"Bygget: {zip_path.name} ({zip_path.stat().st_size} bytes)")
        print(f"SHA256: {sha256}")

        if args.copy_to:
            dest_dir = Path(args.copy_to)
            dest_dir.mkdir(parents=True, exist_ok=True)
            shutil.copyfile(zip_path, dest_dir / zip_path.name)
            shutil.copyfile(sha_path, dest_dir / sha_path.name)
            print(f"Kopieret til: {dest_dir / zip_path.name} (+ .sha256)")

        if args.dry_run or not args.publish:
            print(f"[DRY-RUN] Klar til GitLab Release {tag} på {args.project}")
            return 0

        token = _load_token()
        if not token:
            print("FEJL: GITLAB_TOKEN (eller ~/.config/gitlab_token) mangler.", file=sys.stderr)
            return 1

        api = args.api_base.rstrip("/")
        enc_proj = urllib.parse.quote(args.project, safe="")
        st, proj_info = _api_request("GET", f"{api}/projects/{enc_proj}", token)
        if st != 200 or not isinstance(proj_info, dict):
            print(f"FEJL: Kunne ikke slå GitLab-projekt op (HTTP {st}): {proj_info}", file=sys.stderr)
            return 1
        pid = proj_info["id"]

        # 1. Sørg for at git-tagget findes på origin
        existing_tags = subprocess.run(
            ["git", "-C", str(ROOT), "tag", "-l", tag],
            capture_output=True,
            text=True,
            check=True,
        ).stdout.strip()
        if not existing_tags:
            subprocess.run(
                ["git", "-C", str(ROOT), "tag", "-a", tag, "-m", f"Steamgears Autopilot {version}"],
                check=True,
            )
        subprocess.run(["git", "-C", str(ROOT), "push", "origin", tag], check=True)
        print(f"Git-tag pushet til origin: {tag}")

        # 2. Upload .zip og .zip.sha256 til GitLab Generic Package Registry
        pkg_base = f"{api}/projects/{pid}/packages/generic/steamgears-autopilot/{urllib.parse.quote(version, safe='')}"
        zip_url = f"{pkg_base}/{urllib.parse.quote(zip_path.name, safe='')}"
        sha_url = f"{pkg_base}/{urllib.parse.quote(sha_path.name, safe='')}"

        for local_file, target_url, ctype in (
            (zip_path, zip_url, "application/zip"),
            (sha_path, sha_url, "text/plain; charset=utf-8"),
        ):
            code, resp = _api_request(
                "PUT",
                target_url,
                token,
                body_bytes=local_file.read_bytes(),
                content_type=ctype,
            )
            if code not in (200, 201):
                print(f"FEJL ved upload af {local_file.name} (HTTP {code}): {resp}", file=sys.stderr)
                return 1
            print(f"Uploadet til GitLab Package Registry: {local_file.name} -> HTTP {code}")

        # 3. Opret (eller opdatér) GitLab Release med direkte links til begge assets
        release_payload = {
            "name": f"Steamgears Autopilot v{version}",
            "tag_name": tag,
            "description": notes,
            "assets": {
                "links": [
                    {"name": zip_path.name, "url": zip_url, "link_type": "package"},
                    {"name": sha_path.name, "url": sha_url, "link_type": "other"},
                ]
            },
        }
        code, resp = _api_request(
            "POST",
            f"{api}/projects/{pid}/releases",
            token,
            body_bytes=json.dumps(release_payload, ensure_ascii=False).encode("utf-8"),
        )
        if code == 409:
            code, resp = _api_request(
                "PUT",
                f"{api}/projects/{pid}/releases/{urllib.parse.quote(tag, safe='')}",
                token,
                body_bytes=json.dumps(
                    {"name": release_payload["name"], "description": notes}, ensure_ascii=False
                ).encode("utf-8"),
            )
        if code not in (200, 201):
            print(f"FEJL ved oprettelse af GitLab Release (HTTP {code}): {resp}", file=sys.stderr)
            return 1

        rel_url = (resp.get("_links") or {}).get("self") if isinstance(resp, dict) else ""
        print(f"GitLab Release publiceret: {rel_url or tag}")
    return 0


if __name__ == "__main__":
    raise SystemExit(main())
