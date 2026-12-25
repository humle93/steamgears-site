#!/usr/bin/env python3
"""meta_connect.py — 1-kliks Meta OAuth, permanente Page-tokens og sikker WordPress-udrulning.

Et enkelt OAuth-klik i ejerens egen browser veksles automatisk til et 60-dages bruger-token og
derfra til permanente Facebook Page Access Tokens (`expires_at == 0`, *Expires: Never*) for alle
ejerens Facebook-sider på én gang — verificeret mod Metas `/debug_token` og klar til sikker
udrulning (`dry-run` som standard, `--apply` ved skrivning) til steamgears.eu, brygguiden.dk,
warpstorm.online og photonsleep.com.

Kommandoer:
    python3 tools/meta_connect.py --configure --app-id <id> [--secret-stdin] [--graph-version v21.0]
    python3 tools/meta_connect.py --status
    python3 tools/meta_connect.py --authorize [--listen] [--redirect http://localhost:8765/callback] [--with-instagram] [--timeout 300]
    python3 tools/meta_connect.py --finish '<callback-URL eller kode>'
    python3 tools/meta_connect.py --exchange-token [--token-stdin]
    python3 tools/meta_connect.py --verify
    python3 tools/meta_connect.py --push-wp [--page <id_eller_navn>] (--via-novamira --site <domæne> | --wp-url <url> | --via-mcp) [--enable-direct] [--with-instagram] [--apply]
    python3 tools/meta_connect.py --selftest

Sikkerhed:
  * Gemmer kun konfiguration og tokens i `~/.config/steamgears-meta/` (mode 0700/0600) — aldrig
    inde i repoet (`META_CONFIG_DIR` kan pege på en anden mappe uden for repoet).
  * Afviser hemmeligheder på kommandolinjen (`--app-secret`, `--secret`, `--token`,
    `--access-token`). Læser kun fra miljøvariabler (`META_APP_SECRET`, `META_USER_TOKEN`,
    `WP_APP_PASSWORD`), `--secret-stdin`/`--token-stdin`, gemt 0600-fil eller `getpass`.
  * Sender aldrig `client_secret` eller tokens i OAuth-URL'er (kun POST form-body og
    `Authorization: Bearer`-header).
  * Udskriver aldrig rå secrets eller tokens — kun længder, 8-tegns SHA-256-fingeraftryk,
    scope- og udløbsstatus.
"""

from __future__ import annotations

import base64
import getpass
import hashlib
import html
import http.server
import io
import json
import os
import re
import secrets
import stat
import subprocess
import sys
import tempfile
import threading
import time
import urllib.error
import urllib.parse
import urllib.request
import webbrowser
from contextlib import redirect_stdout
from pathlib import Path
from typing import Any, Callable

ROOT = Path(__file__).resolve().parent.parent
DEFAULT_GRAPH_VERSION = "v21.0"
DEFAULT_REDIRECT = "http://localhost:8765/callback"
OAUTH_DIALOG_BASE = "https://www.facebook.com"
GRAPH_BASE = "https://graph.facebook.com"
USER_AGENT = "steamgears-agent/1.0"

PAGE_SCOPES = (
    "pages_show_list",
    "pages_read_engagement",
    "pages_manage_posts",
    "pages_manage_engagement",
)
INSTAGRAM_EXTRA_SCOPES = (
    "instagram_basic",
    "instagram_content_publish",
    "instagram_manage_insights",
    "business_management",
)
SECRET_SETTING_KEYS = frozenset({"facebook_access_token", "instagram_access_token"})
FORBIDDEN_ARGV_FLAGS = frozenset({"--app-secret", "--secret", "--token", "--access-token"})
APP_ID_RE = re.compile(r"^\d{5,32}$")
GRAPH_VERSION_RE = re.compile(r"^v\d{1,2}\.\d$")
STATE_TTL_SECONDS = 3600
MAX_ACCOUNT_PAGES = 5
LOCAL_HOSTS = frozenset({"localhost", "127.0.0.1"})
KNOWN_SITE_PAGES: dict[str, dict[str, str]] = {
    "brygguiden.dk": {"page_id": "1480369375162549", "name": "Kaffeguiden", "status": "verified_page_id"},
    "photonsleep.com": {"page_id": "1592274733962632", "name": "PhotonSleep", "status": "verified_page_id"},
    "warpstorm.online": {"page_id": "1492291893974085", "name": "Warpstorm", "status": "verified_page_id"},
    "steamgears.eu": {"page_id": "", "name": "Steamgears", "status": "pending_meta_verification"},
}

TransportFn = Callable[[str, str, dict[str, str], bytes | None], tuple[int, str]]
RunnerFn = Callable[[list[str]], tuple[int, str, str]]


class MetaError(Exception):
    """Fejl med klar dansk besked og valgfri exit-kode."""

    def __init__(self, message: str, exit_code: int = 1, data: dict[str, Any] | None = None) -> None:
        super().__init__(message)
        self.exit_code = exit_code
        self.data = data


# ---------------------------------------------------------------- stier & sikkerhed


def config_dir() -> Path:
    raw = os.environ.get("META_CONFIG_DIR", "").strip()
    path = Path(raw).expanduser() if raw else Path.home() / ".config" / "steamgears-meta"
    resolved = path.resolve()
    root_resolved = ROOT.resolve()
    if resolved == root_resolved or resolved.is_relative_to(root_resolved):
        raise MetaError(
            f"Konfigurationsmappen ({resolved}) må ikke ligge inde i repoet ({root_resolved}). "
            "Brug standardmappen ~/.config/steamgears-meta eller en META_CONFIG_DIR uden for git.",
            exit_code=2,
        )
    return resolved


def paths(cfg_dir: Path | None = None) -> tuple[Path, Path, Path, Path]:
    base = cfg_dir or config_dir()
    return base, base / "app.json", base / "oauth_state.json", base / "tokens.json"


def fingerprint(value: str) -> str:
    """8-tegns SHA-256-fingeraftryk, samme format som SGAP_Keys."""
    return hashlib.sha256(value.encode("utf-8")).hexdigest()[:8]


def redact_secrets(text: str, secret_values: list[str] | tuple[str, ...]) -> str:
    """Fjern alle kendte secrets (rå og URL-encodet) fra tekst før visning."""
    out = str(text or "")
    for val in secret_values:
        if not val or len(val) < 4:
            continue
        out = out.replace(val, f"<redacted len={len(val)} sha256={fingerprint(val)}>")
        encoded = urllib.parse.quote(val, safe="")
        if encoded != val:
            out = out.replace(encoded, f"<redacted len={len(val)} sha256={fingerprint(val)}>")
        encoded_plus = urllib.parse.quote_plus(val)
        if encoded_plus not in (val, encoded):
            out = out.replace(encoded_plus, f"<redacted len={len(val)} sha256={fingerprint(val)}>")
    return out


def check_forbidden_argv(argv: list[str]) -> None:
    """Afvis hemmeligheder sendt som kommandolinje-argumenter (`ps`-lækage)."""
    for arg in argv:
        flag = arg.split("=", 1)[0]
        if flag in FORBIDDEN_ARGV_FLAGS:
            raise MetaError(
                f"Flaget {flag} er afvist af sikkerhedshensyn: send aldrig secrets eller tokens "
                "som kommandolinje-argument (synligt i proceslisten). Brug miljøvariabler "
                "(META_APP_SECRET, META_USER_TOKEN, WP_APP_PASSWORD), --secret-stdin, "
                "--token-stdin eller interaktiv prompt.",
                exit_code=2,
            )


def write_private(path: Path, payload: dict[str, Any]) -> None:
    """Atomisk skrivning med 0700-mappe og 0600-fil."""
    path.parent.mkdir(parents=True, exist_ok=True)
    os.chmod(path.parent, 0o700)
    data = (json.dumps(payload, ensure_ascii=False, indent=2) + "\n").encode("utf-8")
    fd, tmp_name = tempfile.mkstemp(prefix=f".{path.name}.", suffix=".tmp", dir=str(path.parent))
    tmp_path = Path(tmp_name)
    try:
        os.chmod(tmp_path, 0o600)
        with os.fdopen(fd, "wb") as handle:
            handle.write(data)
            handle.flush()
            os.fsync(handle.fileno())
        os.chmod(tmp_path, 0o600)
        os.replace(tmp_path, path)
    except Exception:
        tmp_path.unlink(missing_ok=True)
        raise


def read_json(path: Path) -> dict[str, Any]:
    if not path.is_file():
        return {}
    try:
        raw = json.loads(path.read_text(encoding="utf-8"))
    except (OSError, ValueError):
        return {}
    return raw if isinstance(raw, dict) else {}


def validate_app_id(app_id: str) -> str:
    clean = (app_id or "").strip()
    if not APP_ID_RE.match(clean):
        raise MetaError(
            "Ugyldigt Meta App ID — forventede 5–32 cifre (findes i Meta App Dashboard).",
            exit_code=2,
        )
    return clean


def validate_graph_version(version: str) -> str:
    clean = (version or DEFAULT_GRAPH_VERSION).strip()
    if not GRAPH_VERSION_RE.match(clean):
        raise MetaError(
            f"Ugyldig Graph API-version ({clean!r}) — forventede formatet v21.0.",
            exit_code=2,
        )
    return clean


def load_app(cfg_dir: Path | None = None, require_secret: bool = True) -> dict[str, Any]:
    _, app_file, _, _ = paths(cfg_dir)
    saved = read_json(app_file)
    app_id = (os.environ.get("META_APP_ID") or str(saved.get("app_id") or "")).strip()
    env_secret = os.environ.get("META_APP_SECRET", "").strip()
    file_secret = str(saved.get("app_secret") or "").strip()
    if env_secret:
        app_secret, secret_source = env_secret, "env"
    elif file_secret:
        app_secret, secret_source = file_secret, "file"
    else:
        app_secret, secret_source = "", "none"
    version = validate_graph_version(
        os.environ.get("META_GRAPH_VERSION") or str(saved.get("graph_version") or DEFAULT_GRAPH_VERSION)
    )
    if not app_id:
        raise MetaError(
            "Meta App ID mangler. Kør først: python3 tools/meta_connect.py --configure --app-id <dit-app-id>",
            exit_code=2,
        )
    validate_app_id(app_id)
    if require_secret and not app_secret:
        raise MetaError(
            "Meta App Secret mangler. Sæt META_APP_SECRET eller kør: "
            "python3 tools/meta_connect.py --configure --app-id " + app_id,
            exit_code=2,
        )
    return {
        "app_id": app_id,
        "app_secret": app_secret,
        "secret_source": secret_source,
        "graph_version": version,
    }


def read_secret_input(env_name: str, use_stdin: bool, prompt: str) -> str:
    env_val = os.environ.get(env_name, "").strip()
    if env_val and not use_stdin:
        return env_val
    if use_stdin:
        return sys.stdin.read().strip()
    if not sys.stdin.isatty():
        raise MetaError(
            f"Ingen {env_name} fundet og stdin er ikke interaktiv. "
            f"Sæt {env_name} eller send værdien via stdin.",
            exit_code=2,
        )
    try:
        return getpass.getpass(prompt).strip()
    except (EOFError, KeyboardInterrupt):
        raise MetaError("Afbrudt — intet blev gemt.", exit_code=1) from None


def default_transport(method: str, url: str, headers: dict[str, str], body: bytes | None = None) -> tuple[int, str]:
    req_headers = {"User-Agent": USER_AGENT, **headers}
    req = urllib.request.Request(url, data=body, headers=req_headers, method=method)
    try:
        with urllib.request.urlopen(req, timeout=30) as resp:
            return resp.status, resp.read().decode("utf-8", errors="replace")
    except urllib.error.HTTPError as exc:
        return exc.code, exc.read().decode("utf-8", errors="replace")
    except urllib.error.URLError as exc:
        return 0, json.dumps({"error": {"message": f"Netværksfejl: {exc.reason}"}})


def default_runner(cmd: list[str]) -> tuple[int, str, str]:
    done = subprocess.run(cmd, capture_output=True, text=True)
    return done.returncode, done.stdout, done.stderr


# ---------------------------------------------------------------- URL, callback & fejl


def scope_list(with_instagram: bool) -> list[str]:
    scopes = list(PAGE_SCOPES)
    if with_instagram:
        scopes.extend(INSTAGRAM_EXTRA_SCOPES)
    return scopes


def authorize_url(app_id: str, redirect_uri: str, state: str, graph_version: str = DEFAULT_GRAPH_VERSION,
                  with_instagram: bool = False) -> str:
    validate_app_id(app_id)
    version = validate_graph_version(graph_version)
    params = urllib.parse.urlencode({
        "client_id": app_id,
        "redirect_uri": redirect_uri,
        "state": state,
        "scope": ",".join(scope_list(with_instagram)),
        "response_type": "code",
    })
    return f"{OAUTH_DIALOG_BASE}/{version}/dialog/oauth?{params}"


def extract_callback(value: str) -> dict[str, str]:
    """Udtræk code, state, redirect_uri og evt. OAuth-fejl fra callback-URL (fjerner #_=_)."""
    raw = (value or "").strip().strip("'\"")
    if not raw:
        return {"code": "", "state": "", "redirect": "", "error": "", "error_description": ""}
    # Meta tilføjer ofte #_=_ til redirect-URL'en efter login.
    cleaned = raw.split("#", 1)[0]
    if any(marker in cleaned for marker in ("code=", "error=", "error_reason=", "error_description=")):
        if "?" in cleaned:
            base_part, query = cleaned.split("?", 1)
            redirect = base_part if base_part.startswith(("http://", "https://")) else ""
        else:
            query = cleaned
            redirect = ""
        parsed = urllib.parse.parse_qs(query, keep_blank_values=True)
        return {
            "code": (parsed.get("code") or [""])[0].strip(),
            "state": (parsed.get("state") or [""])[0].strip(),
            "redirect": redirect,
            "error": (parsed.get("error") or parsed.get("error_reason") or [""])[0].strip(),
            "error_description": (parsed.get("error_description") or [""])[0].strip(),
        }
    return {"code": cleaned, "state": "", "redirect": "", "error": "", "error_description": ""}


def meta_error_hint(status: int, code: Any, message: str, err_type: str = "") -> str:
    folded = f"{err_type} {message}".lower()
    if code == 190 or "invalid oauth access token" in folded or "error validating access token" in folded:
        return "Tokenet eller koden er udløbet, ugyldigt eller allerede brugt — kør --authorize for et nyt login."
    if code == 100 or "redirect_uri" in folded or "invalid verification code" in folded:
        return (
            "Parametre blev afvist (kode 100). Tjek at redirect_uri er tilføjet præcist under "
            "Valid OAuth Redirect URIs i Meta-appen (Facebook Login for Business → Settings), "
            "og at koden kun bruges én gang."
        )
    if "invalid_client" in folded or "error validating client secret" in folded:
        return "App ID og App Secret passer ikke sammen — tjek værdierne i Meta App Dashboard og kør --configure igen."
    if code in (10, 200) or "permission" in folded or "pages_show_list" in folded:
        return "Manglende rettigheder (kode 10/200). Godkend alle ønskede side-scopes i dialogen, og tjek at du er administrator for siden."
    if status == 0:
        return "Kunne ikke nå graph.facebook.com — tjek internetforbindelse/firewall."
    return ""


def parse_graph_error(status: int, raw: str, known_secrets: list[str]) -> dict[str, Any]:
    body: dict[str, Any] = {}
    try:
        loaded = json.loads(raw)
        if isinstance(loaded, dict):
            body = loaded
    except ValueError:
        pass
    err = body.get("error") if isinstance(body.get("error"), dict) else {}
    code = err.get("code")
    err_type = str(err.get("type") or (body.get("error") if isinstance(body.get("error"), str) else "") or "")
    msg = str(err.get("message") or body.get("error_description") or raw[:240] or f"HTTP {status}")
    msg = redact_secrets(msg, known_secrets)[:300]
    out: dict[str, Any] = {
        "ok": False,
        "status": status,
        "error_code": code,
        "error_type": redact_secrets(err_type, known_secrets)[:80],
        "message": msg,
    }
    hint = meta_error_hint(status, code, msg, err_type)
    if hint:
        out["hint"] = hint
    return out


# ---------------------------------------------------------------- Graph API-kald


def graph_post_form(version: str, path: str, form: dict[str, str],
                    transport: TransportFn, known_secrets: list[str]) -> dict[str, Any]:
    url = f"{GRAPH_BASE}/{version}/{path.lstrip('/')}"
    encoded = urllib.parse.urlencode(form).encode("utf-8")
    status, raw = transport("POST", url, {"Content-Type": "application/x-www-form-urlencoded"}, encoded)
    if status != 200:
        info = parse_graph_error(status, raw, known_secrets)
        raise MetaError(info["message"], exit_code=1, data=info)
    try:
        data = json.loads(raw)
    except ValueError:
        raise MetaError("Ugyldigt JSON-svar fra Meta Graph API.", exit_code=1) from None
    if not isinstance(data, dict):
        raise MetaError("Uventet svarformat fra Meta Graph API.", exit_code=1)
    return data


def graph_get_bearer(url: str, token: str, transport: TransportFn,
                     known_secrets: list[str]) -> dict[str, Any]:
    if not url.startswith(GRAPH_BASE + "/"):
        raise MetaError(
            f"Afviste kald til uventet vært (kun {GRAPH_BASE}/ er tilladt).",
            exit_code=1,
        )
    status, raw = transport("GET", url, {"Authorization": f"Bearer {token}"}, None)
    if status != 200:
        info = parse_graph_error(status, raw, known_secrets)
        raise MetaError(info["message"], exit_code=1, data=info)
    try:
        data = json.loads(raw)
    except ValueError:
        raise MetaError("Ugyldigt JSON-svar fra Meta Graph API.", exit_code=1) from None
    if not isinstance(data, dict):
        raise MetaError("Uventet svarformat fra Meta Graph API.", exit_code=1)
    return data


def exchange_code_for_short_token(app: dict[str, Any], code: str, redirect_uri: str,
                                  transport: TransportFn) -> str:
    data = graph_post_form(
        app["graph_version"],
        "oauth/access_token",
        {
            "client_id": app["app_id"],
            "client_secret": app["app_secret"],
            "redirect_uri": redirect_uri,
            "code": code,
        },
        transport,
        [app["app_secret"], code],
    )
    short_tok = str(data.get("access_token") or "").strip()
    if not short_tok:
        raise MetaError("Meta svarede uden access_token ved kodeveksling.", exit_code=1)
    return short_tok


def exchange_for_long_user_token(app: dict[str, Any], user_token: str,
                                 transport: TransportFn) -> tuple[str, int]:
    data = graph_post_form(
        app["graph_version"],
        "oauth/access_token",
        {
            "grant_type": "fb_exchange_token",
            "client_id": app["app_id"],
            "client_secret": app["app_secret"],
            "fb_exchange_token": user_token,
        },
        transport,
        [app["app_secret"], user_token],
    )
    long_tok = str(data.get("access_token") or "").strip()
    if not long_tok:
        raise MetaError("Meta svarede uden 60-dages bruger-token ved fb_exchange_token.", exit_code=1)
    return long_tok, int(data.get("expires_in") or 0)


def fetch_accounts(version: str, user_token: str, transport: TransportFn,
                   known_secrets: list[str]) -> list[dict[str, Any]]:
    fields = urllib.parse.quote("id,name,category,tasks,access_token,instagram_business_account{id,username}", safe="")
    next_url: str | None = f"{GRAPH_BASE}/{version}/me/accounts?fields={fields}&limit=100"
    pages: list[dict[str, Any]] = []
    seen = 0
    while next_url and seen < MAX_ACCOUNT_PAGES:
        seen += 1
        data = graph_get_bearer(next_url, user_token, transport, known_secrets)
        for item in data.get("data") or []:
            if isinstance(item, dict) and item.get("id"):
                pages.append(item)
        paging = data.get("paging") if isinstance(data.get("paging"), dict) else {}
        cand = str(paging.get("next") or "").strip()
        if cand:
            if not cand.startswith(GRAPH_BASE + "/"):
                raise MetaError(
                    f"Afviste paging.next uden for {GRAPH_BASE}/.",
                    exit_code=1,
                )
            next_url = cand
        else:
            next_url = None
    return pages


def debug_token(version: str, input_token: str, auth_token: str, transport: TransportFn,
                known_secrets: list[str]) -> dict[str, Any]:
    encoded_input = urllib.parse.quote(input_token, safe="")
    url = f"{GRAPH_BASE}/{version}/debug_token?input_token={encoded_input}"
    payload = graph_get_bearer(url, auth_token, transport, known_secrets + [input_token, auth_token])
    data = payload.get("data") if isinstance(payload.get("data"), dict) else {}
    scopes = [str(s) for s in (data.get("scopes") or []) if s]
    missing = [s for s in PAGE_SCOPES if s not in scopes]
    expires_at = int(data.get("expires_at") if data.get("expires_at") is not None else -1)
    token_type = str(data.get("type") or "")
    is_valid = bool(data.get("is_valid"))
    return {
        "is_valid": is_valid,
        "type": token_type,
        "expires_at": expires_at,
        "never_expires": expires_at == 0 and is_valid,
        "data_access_expires_at": int(data.get("data_access_expires_at") or 0),
        "scopes": scopes,
        "missing_scopes": missing,
    }


def sanitize_page_summary(page_id: str, entry: dict[str, Any]) -> dict[str, Any]:
    token = str(entry.get("access_token") or "")
    out: dict[str, Any] = {
        "page_id": page_id,
        "name": str(entry.get("name") or ""),
        "account": str(entry.get("account") or "default"),
        "category": str(entry.get("category") or ""),
        "token_len": len(token),
        "token_sha256": fingerprint(token) if token else "",
        "is_valid": entry.get("is_valid"),
        "type": str(entry.get("type") or ""),
        "expires_at": entry.get("expires_at"),
        "never_expires": bool(entry.get("never_expires")),
        "data_access_expires_at": entry.get("data_access_expires_at"),
        "scopes": list(entry.get("scopes") or []),
        "missing_scopes": list(entry.get("missing_scopes") or []),
        "instagram_business_account": entry.get("instagram_business_account"),
    }
    if "fan_count" in entry:
        out["fan_count"] = entry["fan_count"]
    if "followers_count" in entry:
        out["followers_count"] = entry["followers_count"]
    if "verified_at" in entry:
        out["verified_at"] = entry["verified_at"]
    if "verify_error" in entry:
        out["verify_error"] = entry["verify_error"]
    return out


# ---------------------------------------------------------------- kommandoer


def cmd_configure(app_id: str, secret_stdin: bool, graph_version: str,
                  cfg_dir: Path | None = None) -> dict[str, Any]:
    clean_id = validate_app_id(app_id)
    version = validate_graph_version(graph_version)
    app_secret = read_secret_input("META_APP_SECRET", secret_stdin, "Meta App Secret (vises ikke): ")
    if not app_secret:
        raise MetaError("App Secret må ikke være tom.", exit_code=2)
    base, app_file, _, _ = paths(cfg_dir)
    write_private(app_file, {
        "app_id": clean_id,
        "app_secret": app_secret,
        "graph_version": version,
        "updated_at": int(time.time()),
    })
    return {
        "ok": True,
        "app_id": clean_id,
        "secret_len": len(app_secret),
        "secret_sha256": fingerprint(app_secret),
        "graph_version": version,
        "config_dir": str(base),
    }


def normalize_account(label: str | None) -> str:
    clean = (label or "").strip().lower()
    return clean if clean else "default"


def cmd_status(cfg_dir: Path | None = None) -> dict[str, Any]:
    base, app_file, state_file, tokens_file = paths(cfg_dir)
    app_saved = read_json(app_file)
    tokens_saved = read_json(tokens_file)
    env_secret = os.environ.get("META_APP_SECRET", "").strip()
    file_secret = str(app_saved.get("app_secret") or "").strip()
    if env_secret:
        secret_len, secret_source = len(env_secret), "env"
    elif file_secret:
        secret_len, secret_source = len(file_secret), "file"
    else:
        secret_len, secret_source = 0, "none"
    pages_raw = tokens_saved.get("pages") if isinstance(tokens_saved.get("pages"), dict) else {}
    accounts_raw = tokens_saved.get("accounts") if isinstance(tokens_saved.get("accounts"), dict) else {}
    return {
        "ok": True,
        "config_dir": str(base),
        "app_id": os.environ.get("META_APP_ID", "").strip() or str(app_saved.get("app_id") or ""),
        "secret_len": secret_len,
        "secret_source": secret_source,
        "graph_version": str(tokens_saved.get("graph_version") or app_saved.get("graph_version") or DEFAULT_GRAPH_VERSION),
        "pending_oauth_state": state_file.is_file(),
        "fetched_at": tokens_saved.get("fetched_at"),
        "user_expires_in": tokens_saved.get("user_expires_in"),
        "accounts": sorted(accounts_raw.keys()),
        "page_count": len(pages_raw),
        "pages": [sanitize_page_summary(pid, entry) for pid, entry in sorted(pages_raw.items())],
    }


def complete_with_user_token(app: dict[str, Any], short_or_user_token: str,
                             transport: TransportFn, cfg_dir: Path | None = None,
                             account: str | None = None) -> dict[str, Any]:
    _, _, state_file, tokens_file = paths(cfg_dir)
    account_label = normalize_account(account)
    known = [app["app_secret"], short_or_user_token]
    long_tok, user_expires_in = exchange_for_long_user_token(app, short_or_user_token, transport)
    known.append(long_tok)
    accounts = fetch_accounts(app["graph_version"], long_tok, transport, known)

    # Bevar eksisterende sider fra andre konti i samme profil (fx humle91@hotmail.com + cpaleadsis).
    existing = read_json(tokens_file)
    pages_store: dict[str, dict[str, Any]] = {}
    if isinstance(existing.get("pages"), dict):
        for pid, entry in existing["pages"].items():
            if isinstance(entry, dict):
                pages_store[str(pid)] = dict(entry)
    accounts_store: dict[str, dict[str, Any]] = {}
    if isinstance(existing.get("accounts"), dict):
        for acc, meta in existing["accounts"].items():
            if isinstance(meta, dict):
                accounts_store[str(acc)] = dict(meta)

    fetched_page_ids: list[str] = []
    for item in accounts:
        page_id = str(item.get("id") or "").strip()
        page_tok = str(item.get("access_token") or "").strip()
        if not page_id or not page_tok:
            continue
        known.append(page_tok)
        dbg = debug_token(app["graph_version"], page_tok, long_tok, transport, known)
        ig = item.get("instagram_business_account")
        ig_info = None
        if isinstance(ig, dict) and ig.get("id"):
            ig_info = {"id": str(ig["id"]), "username": str(ig.get("username") or "")}
        pages_store[page_id] = {
            "id": page_id,
            "name": str(item.get("name") or ""),
            "account": account_label,
            "category": str(item.get("category") or ""),
            "tasks": list(item.get("tasks") or []),
            "access_token": page_tok,
            "instagram_business_account": ig_info,
            **dbg,
        }
        fetched_page_ids.append(page_id)
    fetched_at = int(time.time())
    accounts_store[account_label] = {
        "fetched_at": fetched_at,
        "user_expires_in": user_expires_in,
        "page_ids": sorted(fetched_page_ids),
    }
    write_private(tokens_file, {
        "app_id": app["app_id"],
        "graph_version": app["graph_version"],
        "fetched_at": fetched_at,
        "user_expires_in": user_expires_in,
        "accounts": accounts_store,
        "pages": pages_store,
    })
    state_file.unlink(missing_ok=True)
    return {
        "ok": True,
        "account": account_label,
        "accounts": sorted(accounts_store.keys()),
        "graph_version": app["graph_version"],
        "fetched_at": fetched_at,
        "user_expires_in": user_expires_in,
        "page_count": len(pages_store),
        "pages": [sanitize_page_summary(pid, entry) for pid, entry in sorted(pages_store.items())],
        "tokens_file": str(tokens_file),
    }


def cmd_authorize(redirect_uri: str, with_instagram: bool, listen: bool, timeout: int,
                  transport: TransportFn = default_transport, cfg_dir: Path | None = None,
                  open_browser: bool = True, account: str | None = None) -> dict[str, Any]:
    app = load_app(cfg_dir, require_secret=listen)
    parsed = urllib.parse.urlsplit(redirect_uri)
    if listen:
        if parsed.scheme != "http" or parsed.hostname not in LOCAL_HOSTS:
            raise MetaError(
                "--listen kræver en lokal http-redirect (fx http://localhost:8765/callback eller http://127.0.0.1:8765/callback).",
                exit_code=2,
            )
    state = secrets.token_urlsafe(24)
    scopes = scope_list(with_instagram)
    account_label = normalize_account(account)
    _, _, state_file, _ = paths(cfg_dir)
    write_private(state_file, {
        "state": state,
        "redirect_uri": redirect_uri,
        "app_id": app["app_id"],
        "graph_version": app["graph_version"],
        "scope": ",".join(scopes),
        "account": account_label,
        "at": int(time.time()),
    })
    url = authorize_url(
        app_id=app["app_id"],
        redirect_uri=redirect_uri,
        state=state,
        graph_version=app["graph_version"],
        with_instagram=with_instagram,
    )
    if not listen:
        return {
            "ok": True,
            "account": account_label,
            "authorize_url": url,
            "redirect_uri": redirect_uri,
            "scope": scopes,
            "next": "Åbn linket i din egen browser, godkend siderne, og kør: python3 tools/meta_connect.py --finish '<hele callback-adressen>'",
        }
    return listen_for_callback(
        url=url,
        parsed_redirect=parsed,
        timeout=timeout,
        transport=transport,
        cfg_dir=cfg_dir,
        open_browser=open_browser,
    )


def listen_for_callback(url: str, parsed_redirect: urllib.parse.SplitResult, timeout: int,
                        transport: TransportFn, cfg_dir: Path | None, open_browser: bool) -> dict[str, Any]:
    port = parsed_redirect.port or 8765
    expected_path = parsed_redirect.path or "/callback"
    captured: dict[str, str] = {}
    done_event = threading.Event()

    class CallbackHandler(http.server.BaseHTTPRequestHandler):
        def log_message(self, format: str, *args: Any) -> None:
            return

        def do_GET(self) -> None:
            req_parsed = urllib.parse.urlsplit(self.path)
            if req_parsed.path == "/favicon.ico":
                self.send_response(204)
                self.end_headers()
                return
            if req_parsed.path != expected_path:
                self.send_response(404)
                self.end_headers()
                return
            full_callback = f"{parsed_redirect.scheme}://{parsed_redirect.netloc}{self.path}"
            captured["url"] = full_callback
            parts = extract_callback(full_callback)
            if parts["error"]:
                title = "Meta-login blev afbrudt"
                body = f"Fejl: {html.escape(parts['error_description'] or parts['error'])}. Du kan lukke fanen."
                status_code = 400
            elif parts["code"]:
                title = "Callback modtaget"
                body = "Meta sendte godkendelseskoden tilbage. Terminalen henter nu dine permanente Page-tokens — du kan lukke denne fane."
                status_code = 200
            else:
                title = "Mangler kode"
                body = "Ingen OAuth-kode fundet i callbacket. Prøv igen fra terminalen."
                status_code = 400
            page = (
                "<!doctype html><html lang='da'><head><meta charset='utf-8'>"
                f"<title>{title}</title></head><body style='font-family:sans-serif;padding:2rem;max-width:40rem'>"
                f"<h1>{title}</h1><p>{body}</p></body></html>"
            ).encode("utf-8")
            self.send_response(status_code)
            self.send_header("Content-Type", "text/html; charset=utf-8")
            self.send_header("Content-Length", str(len(page)))
            self.end_headers()
            self.wfile.write(page)
            done_event.set()

    server = http.server.HTTPServer(("127.0.0.1", port), CallbackHandler)
    server.timeout = 1.0
    print(url, flush=True)
    print(f"\nLytter på http://127.0.0.1:{port}{expected_path} (timeout {timeout} s)...", flush=True)
    if open_browser:
        try:
            webbrowser.open(url)
        except Exception:
            pass
    deadline = time.time() + max(1, timeout)
    try:
        while not done_event.is_set() and time.time() < deadline:
            server.handle_request()
    finally:
        server.server_close()
    if "url" not in captured:
        raise MetaError(
            f"Timeout efter {timeout} s uden callback på http://127.0.0.1:{port}{expected_path}. "
            "Kør --authorize --listen igen, eller brug --finish '<callback-URL>'.",
            exit_code=1,
        )
    return cmd_finish(captured["url"], redirect_uri=None, transport=transport, cfg_dir=cfg_dir)


def cmd_finish(value: str, redirect_uri: str | None = None,
               transport: TransportFn = default_transport, cfg_dir: Path | None = None,
               account: str | None = None) -> dict[str, Any]:
    parts = extract_callback(value)
    if parts["error"]:
        detail = parts["error_description"] or parts["error"]
        raise MetaError(
            f"Meta afviste godkendelsen: {detail}",
            exit_code=1,
            data={"ok": False, "why": "oauth_error", "error": parts["error"], "message": detail},
        )
    if not parts["code"]:
        raise MetaError("Ingen OAuth-kode fundet i inputtet.", exit_code=2, data={"ok": False, "why": "no_code"})

    _, _, state_file, _ = paths(cfg_dir)
    saved_state = read_json(state_file)
    if saved_state:
        saved_at = int(saved_state.get("at") or 0)
        if saved_at and (time.time() - saved_at) > STATE_TTL_SECONDS:
            state_file.unlink(missing_ok=True)
            raise MetaError(
                "Den gemte OAuth-state er udløbet (ældre end 1 time) — kør --authorize igen.",
                exit_code=2,
                data={"ok": False, "why": "state_expired"},
            )
        expected_state = str(saved_state.get("state") or "")
        if expected_state and parts["state"] != expected_state:
            raise MetaError(
                "Callbackens state matcher ikke den seneste --authorize — kør --authorize igen.",
                exit_code=2,
                data={"ok": False, "why": "state_mismatch"},
            )

    app = load_app(cfg_dir, require_secret=True)
    target_redirect = parts["redirect"] or redirect_uri or str(saved_state.get("redirect_uri") or DEFAULT_REDIRECT)
    target_account = account or str(saved_state.get("account") or "") or None
    short_token = exchange_code_for_short_token(app, parts["code"], target_redirect, transport)
    return complete_with_user_token(app, short_token, transport, cfg_dir=cfg_dir, account=target_account)


def cmd_exchange_token(token_stdin: bool, transport: TransportFn = default_transport,
                       cfg_dir: Path | None = None, account: str | None = None) -> dict[str, Any]:
    app = load_app(cfg_dir, require_secret=True)
    user_token = read_secret_input("META_USER_TOKEN", token_stdin, "Meta bruger-token (vises ikke): ")
    if not user_token:
        raise MetaError("Bruger-token må ikke være tomt.", exit_code=2)
    return complete_with_user_token(app, user_token, transport, cfg_dir=cfg_dir, account=account)


def cmd_verify(transport: TransportFn = default_transport, cfg_dir: Path | None = None) -> dict[str, Any]:
    _, app_file, _, tokens_file = paths(cfg_dir)
    saved = read_json(tokens_file)
    pages = saved.get("pages") if isinstance(saved.get("pages"), dict) else {}
    if not pages:
        raise MetaError("Ingen gemte Page-tokens fundet. Kør --authorize og --finish først.", exit_code=2)
    version = validate_graph_version(str(saved.get("graph_version") or DEFAULT_GRAPH_VERSION))
    app_saved = read_json(app_file)
    app_id = os.environ.get("META_APP_ID", "").strip() or str(saved.get("app_id") or app_saved.get("app_id") or "")
    app_secret = os.environ.get("META_APP_SECRET", "").strip() or str(app_saved.get("app_secret") or "")
    app_auth = f"{app_id}|{app_secret}" if (app_id and app_secret) else ""
    known = [s for s in (app_secret, app_auth) if s]

    now = int(time.time())
    all_ok = True
    results: list[dict[str, Any]] = []
    for page_id, entry in sorted(pages.items()):
        page_tok = str(entry.get("access_token") or "")
        if not page_tok:
            all_ok = False
            entry["verify_error"] = "missing_token"
            results.append(sanitize_page_summary(page_id, entry))
            continue
        known.append(page_tok)
        try:
            info = graph_get_bearer(
                f"{GRAPH_BASE}/{version}/{urllib.parse.quote(page_id, safe='')}?fields=id,name,fan_count,followers_count",
                page_tok,
                transport,
                known,
            )
            entry["name"] = str(info.get("name") or entry.get("name") or "")
            if "fan_count" in info:
                entry["fan_count"] = info["fan_count"]
            if "followers_count" in info:
                entry["followers_count"] = info["followers_count"]
            dbg = debug_token(version, page_tok, app_auth or page_tok, transport, known)
            entry.update(dbg)
            entry.pop("verify_error", None)
            entry["verified_at"] = now
            if not dbg["is_valid"] or not dbg["never_expires"] or dbg["missing_scopes"]:
                all_ok = False
        except MetaError as exc:
            all_ok = False
            entry["verify_error"] = redact_secrets(str(exc), known)[:200]
            entry["verified_at"] = now
        results.append(sanitize_page_summary(page_id, entry))
    saved["pages"] = pages
    write_private(tokens_file, saved)
    return {
        "ok": all_ok,
        "graph_version": version,
        "checked_at": now,
        "page_count": len(results),
        "pages": results,
    }


def select_page(pages: dict[str, dict[str, Any]], selector: str | None) -> dict[str, Any]:
    if not pages:
        raise MetaError("Ingen gemte Page-tokens fundet. Kør --authorize og --finish først.", exit_code=2)
    if not selector:
        if len(pages) == 1:
            return next(iter(pages.values()))
        names = ", ".join(f"{pid} ({entry.get('name', '')})" for pid, entry in sorted(pages.items()))
        raise MetaError(
            f"Der findes {len(pages)} gemte sider — angiv --page <id_eller_navn>. Fundet: {names}",
            exit_code=2,
        )
    target = selector.strip()
    if target in pages:
        return pages[target]
    folded = target.casefold()
    exact_names = [entry for entry in pages.values() if str(entry.get("name") or "").casefold() == folded]
    if len(exact_names) == 1:
        return exact_names[0]
    partial = [entry for entry in pages.values() if folded in str(entry.get("name") or "").casefold()]
    if len(partial) == 1:
        return partial[0]
    if len(partial) > 1 or len(exact_names) > 1:
        matches = exact_names if len(exact_names) > 1 else partial
        names = ", ".join(f"{e.get('id')} ({e.get('name', '')})" for e in matches)
        raise MetaError(f"--page {target!r} er flertydigt: {names}", exit_code=2)
    names = ", ".join(f"{pid} ({entry.get('name', '')})" for pid, entry in sorted(pages.items()))
    raise MetaError(f"Fandt ingen side der matcher {target!r}. Tilgængelige: {names}", exit_code=2)


def validate_wp_url(url: str) -> str:
    clean = (url or "").strip().rstrip("/")
    parsed = urllib.parse.urlsplit(clean)
    if not parsed.netloc:
        raise MetaError(f"Ugyldig --wp-url: {url!r}", exit_code=2)
    if parsed.scheme == "https":
        return clean
    if parsed.scheme == "http" and parsed.hostname in LOCAL_HOSTS:
        return clean
    raise MetaError(
        "Ugyldig --wp-url: kræver https:// (http:// er kun tilladt for localhost/127.0.0.1).",
        exit_code=2,
    )


def redact_settings_preview(settings: dict[str, str]) -> dict[str, str]:
    out: dict[str, str] = {}
    for key, val in settings.items():
        if key in SECRET_SETTING_KEYS:
            out[key] = f"<redacted len={len(val)} sha256={fingerprint(val)}>"
        else:
            out[key] = val
    return out


def call_mcp_update_settings(settings: dict[str, str]) -> dict[str, Any]:
    """Kalder steamgears-autopilot_update-settings in-process via tools/mcp_rest.py (ingen argv-secrets)."""
    tools_dir = str(ROOT / "tools")
    if tools_dir not in sys.path:
        sys.path.insert(0, tools_dir)
    import mcp_rest  # noqa: PLC0415

    auth = mcp_rest.resolve_auth()
    if not auth:
        raise MetaError("Ingen MCP-credential fundet — kør tools/mcp_oauth.py eller sæt WP-credentials.", exit_code=1)
    ok, detail = mcp_rest.handshake(auth)
    if not ok:
        raise MetaError(f"MCP-handshake fejlede: {detail}", exit_code=1)
    payload = {
        "jsonrpc": "2.0",
        "id": 3,
        "method": "tools/call",
        "params": {
            "name": "steamgears-autopilot_update-settings",
            "arguments": {"settings": settings},
        },
    }
    status, raw, _ = mcp_rest.post(payload, auth)
    body = mcp_rest.parse_body(raw) or {}
    if status != 200 or "result" not in body:
        raise MetaError(f"MCP update-settings fejlede (HTTP {status}): {raw[:200]}", exit_code=1)
    return body["result"]


def resolve_known_page(site_or_url: str | None) -> tuple[str, dict[str, str]] | None:
    raw = (site_or_url or "").strip().lower()
    if not raw:
        return None
    if "://" in raw:
        raw = (urllib.parse.urlsplit(raw).hostname or "").lower()
    raw = raw.removeprefix("www.")
    if raw in KNOWN_SITE_PAGES:
        return raw, KNOWN_SITE_PAGES[raw]
    for domain, info in KNOWN_SITE_PAGES.items():
        if info["page_id"] and raw == info["page_id"]:
            return domain, info
    return None


def cmd_site_map(cfg_dir: Path | None = None) -> dict[str, Any]:
    _, _, _, tokens_file = paths(cfg_dir)
    saved = read_json(tokens_file)
    pages = saved.get("pages") if isinstance(saved.get("pages"), dict) else {}
    rows: list[dict[str, Any]] = []
    for domain, info in KNOWN_SITE_PAGES.items():
        pid = info["page_id"]
        stored = pages.get(pid) if pid else None
        tok = str((stored or {}).get("access_token") or "")
        rows.append({
            "site": domain,
            "page_name": info["name"],
            "page_id": pid or None,
            "status": info["status"],
            "token_saved": bool(tok),
            "token_sha256": fingerprint(tok) if tok else None,
            "never_expires": bool((stored or {}).get("never_expires")) if stored else None,
        })
    return {"ok": True, "sites": rows}


def cmd_save_page_token(
    site_or_page: str,
    token_stdin: bool = False,
    page_name: str = "",
    cfg_dir: Path | None = None,
) -> dict[str, Any]:
    """Gemmer et enkelt Page Access Token (fx fra Graph API Explorer) i ~/.config/steamgears-meta/tokens.json (0600)."""
    target = (site_or_page or "").strip()
    if not target:
        raise MetaError("Angiv --site <domæne> eller --page-id <cifre> til --save-page-token.", exit_code=2)
    known = resolve_known_page(target)
    if known:
        domain, info = known
        page_id = info["page_id"]
        if not page_id:
            raise MetaError(
                f"{domain} har endnu intet registreret Facebook-side-ID ({info['status']}). Angiv --page-id <cifre>, når siden er verificeret.",
                exit_code=2,
            )
        resolved_name = page_name.strip() or info["name"]
    elif APP_ID_RE.match(target):
        domain = ""
        page_id = target
        resolved_name = page_name.strip() or f"Page {page_id}"
    else:
        raise MetaError(
            f"Ukendt site eller side-ID {target!r}. Kendte sites: {', '.join(KNOWN_SITE_PAGES)}.",
            exit_code=2,
        )

    token = read_secret_input("META_PAGE_TOKEN", token_stdin, f"Indsæt Facebook Page Access Token for {resolved_name} ({page_id}): ")
    if len(token) < 40:
        raise MetaError(
            f"Page Access Token er for kort ({len(token)} tegn; forventede mindst 40 tegn jf. SGAP_Channel_Setup).",
            exit_code=2,
        )
    _, _, _, tokens_file = paths(cfg_dir)
    saved = read_json(tokens_file)
    pages = saved.get("pages") if isinstance(saved.get("pages"), dict) else {}
    now = int(time.time())
    existing = pages.get(page_id) if isinstance(pages.get(page_id), dict) else {}
    pages[page_id] = {
        **existing,
        "id": page_id,
        "name": resolved_name,
        "site": domain or existing.get("site", ""),
        "access_token": token,
        "saved_at": now,
    }
    saved["graph_version"] = validate_graph_version(str(saved.get("graph_version") or DEFAULT_GRAPH_VERSION))
    saved["updated_at"] = now
    saved["pages"] = pages
    write_private(tokens_file, saved)
    return {
        "ok": True,
        "site": domain or None,
        "page_id": page_id,
        "page_name": resolved_name,
        "token_len": len(token),
        "token_sha256": fingerprint(token),
        "tokens_file": str(tokens_file),
    }


def cmd_push_wp(
    page_selector: str | None,
    via_novamira: bool,
    site: str | None,
    wp_url: str | None,
    via_mcp: bool,
    enable_direct: bool,
    with_instagram: bool,
    apply: bool,
    transport: TransportFn = default_transport,
    runner: RunnerFn = default_runner,
    mcp_caller: Callable[[dict[str, str]], dict[str, Any]] | None = None,
    cfg_dir: Path | None = None,
) -> dict[str, Any]:
    modes = sum([bool(via_novamira), bool(wp_url), bool(via_mcp)])
    if modes != 1:
        raise MetaError(
            "Vælg præcis én transport: --via-novamira --site <domæne>, --wp-url <url>, eller --via-mcp.",
            exit_code=2,
        )
    if via_novamira and not (site or "").strip():
        raise MetaError("--via-novamira kræver --site <domæne>.", exit_code=2)
    clean_wp_url = validate_wp_url(wp_url) if wp_url else ""

    base, _, _, tokens_file = paths(cfg_dir)
    saved = read_json(tokens_file)
    pages = saved.get("pages") if isinstance(saved.get("pages"), dict) else {}
    effective_selector = page_selector
    if not effective_selector:
        known = resolve_known_page(site or clean_wp_url)
        if known and known[1]["page_id"] and known[1]["page_id"] in pages:
            effective_selector = known[1]["page_id"]
    page = select_page(pages, effective_selector)
    page_id = str(page.get("id") or "")
    page_tok = str(page.get("access_token") or "")
    if not page_tok:
        raise MetaError(f"Siden {page_id} mangler access_token i tokens.json.", exit_code=2)
    version = validate_graph_version(str(saved.get("graph_version") or DEFAULT_GRAPH_VERSION))

    settings: dict[str, str] = {
        "facebook_page_id": page_id,
        "facebook_access_token": page_tok,
        "facebook_graph_version": version,
    }
    if enable_direct:
        settings["facebook_direct"] = "yes"
    warnings: list[str] = []
    if not page.get("never_expires"):
        warnings.append("Tokenet er ikke markeret never_expires (expires_at != 0) — tjek /debug_token.")
    if page.get("missing_scopes"):
        warnings.append(f"Mangler scopes: {', '.join(page['missing_scopes'])}.")
    if with_instagram:
        ig = page.get("instagram_business_account")
        if not isinstance(ig, dict) or not ig.get("id"):
            raise MetaError(
                f"Siden {page_id} ({page.get('name', '')}) har ingen tilknyttet instagram_business_account.",
                exit_code=2,
            )
        settings["instagram_user_id"] = str(ig["id"])
        settings["instagram_access_token"] = page_tok
        settings["instagram_graph_host"] = "graph.facebook.com"
        warnings.append(
            "Instagram via Facebook Login (graph.facebook.com) fornyer sig ikke selv i pluginnet — "
            "til selvfornyende 60-dages IG-token skal Instagram Login (graph.instagram.com) bruges."
        )

    transport_name = "novamira" if via_novamira else ("wp_rest" if wp_url else "mcp")
    target = (site or "").strip() if via_novamira else (clean_wp_url if wp_url else "mcp")
    report: dict[str, Any] = {
        "ok": True,
        "dry_run": not apply,
        "transport": transport_name,
        "target": target,
        "page_id": page_id,
        "page_name": str(page.get("name") or ""),
        "never_expires": bool(page.get("never_expires")),
        "missing_scopes": list(page.get("missing_scopes") or []),
        "settings": redact_settings_preview(settings),
        "warnings": warnings,
    }
    if not apply:
        report["next"] = "Intet blev ændret (dry-run). Tilføj --apply for at gemme i WordPress."
        return report

    known = [page_tok]
    if via_novamira:
        base.mkdir(parents=True, exist_ok=True)
        os.chmod(base, 0o700)
        fd, tmp_name = tempfile.mkstemp(prefix="meta-push-", suffix=".json", dir=str(base))
        tmp_path = Path(tmp_name)
        try:
            os.chmod(tmp_path, 0o600)
            with os.fdopen(fd, "w", encoding="utf-8") as handle:
                json.dump({"settings": settings}, handle)
                handle.flush()
            cmd = [
                "novamira", "--site", target, "--json", "--yes",
                "run", "steamgears-autopilot/update-settings",
                "--input", f"@{tmp_path}",
            ]
            code, stdout, stderr = runner(cmd)
        finally:
            tmp_path.unlink(missing_ok=True)
        safe_out = redact_secrets(stdout, known)
        safe_err = redact_secrets(stderr, known)
        if code != 0:
            raise MetaError(
                f"novamira update-settings fejlede (exit {code}): {(safe_err or safe_out)[:240]}",
                exit_code=1,
            )
        try:
            report["response"] = json.loads(safe_out) if safe_out.strip() else {}
        except ValueError:
            report["response"] = {"raw": safe_out[:300]}
        return report

    if wp_url:
        wp_user = os.environ.get("WP_USER", "").strip()
        wp_pass = os.environ.get("WP_APP_PASSWORD", "").strip()
        if not wp_user or not wp_pass:
            raise MetaError(
                "--wp-url --apply kræver WP_USER og WP_APP_PASSWORD i miljøet.",
                exit_code=2,
            )
        known.append(wp_pass)
        endpoint = f"{clean_wp_url}/wp-json/wp-abilities/v1/abilities/steamgears-autopilot/update-settings/run"
        auth_val = base64.b64encode(f"{wp_user}:{wp_pass}".encode("utf-8")).decode("ascii")
        payload_bytes = json.dumps({"input": {"settings": settings}}).encode("utf-8")
        status, raw = transport(
            "POST",
            endpoint,
            {"Authorization": f"Basic {auth_val}", "Content-Type": "application/json"},
            payload_bytes,
        )
        safe_raw = redact_secrets(raw, known)
        if status not in (200, 201):
            raise MetaError(
                f"WordPress update-settings fejlede (HTTP {status}): {safe_raw[:240]}",
                exit_code=1,
            )
        try:
            report["response"] = json.loads(safe_raw) if safe_raw.strip() else {}
        except ValueError:
            report["response"] = {"raw": safe_raw[:300]}
        return report

    caller = mcp_caller or call_mcp_update_settings
    report["response"] = caller(settings)
    return report


# ---------------------------------------------------------------- selftest (offline)


def selftest() -> int:
    failures: list[str] = []
    checks = 0

    def check(name: str, condition: bool, detail: str = "") -> None:
        nonlocal checks
        checks += 1
        if not condition:
            failures.append(f"{name}{(': ' + detail) if detail else ''}")

    def check_raises(name: str, fn: Callable[[], Any], needle: str = "") -> None:
        nonlocal checks
        checks += 1
        try:
            fn()
        except MetaError as exc:
            if needle and needle not in str(exc):
                failures.append(f"{name}: forkert fejl ({exc!r}, forventede {needle!r})")
            return
        failures.append(f"{name}: forventede MetaError")

    # 1. URL og callback-udtræk
    url_basic = authorize_url("1234567890", DEFAULT_REDIRECT, "st_1", "v21.0", with_instagram=False)
    check("authorize: dialog-host", url_basic.startswith("https://www.facebook.com/v21.0/dialog/oauth?"))
    check("authorize: client_id", "client_id=1234567890" in url_basic)
    check("authorize: pages_manage_posts", "pages_manage_posts" in urllib.parse.unquote(url_basic))
    check("authorize: ingen instagram uden flag", "instagram_basic" not in url_basic)
    url_ig = authorize_url("1234567890", DEFAULT_REDIRECT, "st_2", "v21.0", with_instagram=True)
    check("authorize: instagram_content_publish med --with-instagram", "instagram_content_publish" in url_ig)

    cb = extract_callback("http://localhost:8765/callback?code=AQ%2Bcode123&state=st_xyz#_=_")
    check("extract: fjerner #_=_ og URL-dekoder kode", cb["code"] == "AQ+code123", str(cb))
    check("extract: state", cb["state"] == "st_xyz")
    check("extract: redirect uden fragment/query", cb["redirect"] == "http://localhost:8765/callback")
    cb_err = extract_callback("http://localhost:8765/callback?error=access_denied&error_description=User+cancelled#_=_")
    check("extract: OAuth-fejl", cb_err["error"] == "access_denied" and cb_err["error_description"] == "User cancelled")
    check("extract: rå kode", extract_callback("  barecode99  ")["code"] == "barecode99")

    # 2. argv-værn & redaction
    for bad in (["--app-secret", "x"], ["--secret=y"], ["--token", "z"], ["--access-token=w"]):
        check_raises(f"argv afviser {bad[0]}", lambda b=bad: check_forbidden_argv(b), "afvist")
    check("argv tillader --secret-stdin og --token-stdin", check_forbidden_argv(["--secret-stdin", "--token-stdin"]) is None)
    redacted = redact_secrets("fejl med SEC+123 og SEC%2B123", ["SEC+123"])
    check("redact: rå + URL-encodet secret fjernet", "SEC+123" not in redacted and "SEC%2B123" not in redacted, redacted)

    # 3. repo-sti-afvisning
    old_env = os.environ.get("META_CONFIG_DIR")
    try:
        os.environ["META_CONFIG_DIR"] = str(ROOT / "tools" / "should-not-be-allowed")
        check_raises("config_dir afviser sti i repo", config_dir, "repoet")
    finally:
        if old_env is None:
            os.environ.pop("META_CONFIG_DIR", None)
        else:
            os.environ["META_CONFIG_DIR"] = old_env

    # 4. Meta-fejlhints
    check("hint: kode 190", "udløbet" in meta_error_hint(400, 190, "Error validating access token"))
    check("hint: kode 100", "redirect_uri" in meta_error_hint(400, 100, "Invalid redirect_uri"))
    check("hint: kode 10/200", "rettigheder" in meta_error_hint(403, 200, "Permissions error"))
    check("hint: invalid_client", "App ID og App Secret" in meta_error_hint(400, 0, "invalid_client"))

    # 5. End-to-end offline i midlertidig mappe uden for repoet
    secret_val = "s3cr3t_app_value_999"
    short_tok = "short_user_tok_111"
    long_tok = "long_user_tok_222"
    page1_tok = "page_perm_tok_333"
    page2_tok = "page_temp_tok_444"
    wp_pass_val = "wp_app_pass_555"
    all_secrets = [secret_val, short_tok, long_tok, page1_tok, page2_tok, wp_pass_val]

    with tempfile.TemporaryDirectory(prefix="meta-connect-test-") as td:
        cfg = Path(td) / "meta-cfg"
        os.environ["META_APP_SECRET"] = secret_val
        try:
            res_cfg = cmd_configure("123456789012", secret_stdin=False, graph_version="v21.0", cfg_dir=cfg)
        finally:
            os.environ.pop("META_APP_SECRET", None)
        check("configure: ok", res_cfg["ok"] and res_cfg["secret_len"] == len(secret_val))
        dir_mode = stat.S_IMODE(cfg.stat().st_mode)
        app_mode = stat.S_IMODE((cfg / "app.json").stat().st_mode)
        check("configure: 0700 mappe og 0600 fil", dir_mode == 0o700 and app_mode == 0o600,
              f"dir={oct(dir_mode)} file={oct(app_mode)}")

        # --authorize --listen afviser ikke-localhost
        check_raises(
            "authorize --listen afviser ikke-localhost",
            lambda: cmd_authorize("https://example.com/cb", False, True, 5, cfg_dir=cfg, open_browser=False),
            "lokal",
        )

        # --authorize
        auth_res = cmd_authorize(DEFAULT_REDIRECT, with_instagram=True, listen=False, timeout=5, cfg_dir=cfg)
        st_parsed = extract_callback(auth_res["authorize_url"])
        saved_state = read_json(cfg / "oauth_state.json")["state"]
        check("authorize: gemmer state (0600)",
              bool(saved_state) and stat.S_IMODE((cfg / "oauth_state.json").stat().st_mode) == 0o600)

        # state_mismatch
        check_raises(
            "finish afviser state_mismatch",
            lambda: cmd_finish(f"{DEFAULT_REDIRECT}?code=abc&state=WRONG#_=_", cfg_dir=cfg),
            "matcher ikke",
        )

        # Fake Graph API transport
        calls: list[tuple[str, str, dict[str, str], str]] = []

        def fake_graph(method: str, url: str, headers: dict[str, str], body: bytes | None) -> tuple[int, str]:
            body_str = body.decode("utf-8") if body else ""
            calls.append((method, url, dict(headers), body_str))
            if method == "POST" and url == f"{GRAPH_BASE}/v21.0/oauth/access_token":
                if "grant_type=fb_exchange_token" in body_str:
                    return 200, json.dumps({"access_token": long_tok, "token_type": "bearer", "expires_in": 5184000})
                return 200, json.dumps({"access_token": short_tok, "token_type": "bearer", "expires_in": 3600})
            if method == "GET" and "/me/accounts?" in url:
                if "after=page2" in url:
                    return 200, json.dumps({
                        "data": [{
                            "id": "2002",
                            "name": "Brygguiden",
                            "category": "Coffee",
                            "access_token": page2_tok,
                        }],
                    })
                return 200, json.dumps({
                    "data": [{
                        "id": "1001",
                        "name": "Steamgears",
                        "category": "Media",
                        "tasks": ["CREATE_CONTENT", "MANAGE"],
                        "access_token": page1_tok,
                        "instagram_business_account": {"id": "1784140001", "username": "steamgears"},
                    }],
                    "paging": {"next": f"{GRAPH_BASE}/v21.0/me/accounts?after=page2"},
                })
            if method == "GET" and "/debug_token?" in url:
                if urllib.parse.quote(page1_tok, safe="") in url:
                    return 200, json.dumps({"data": {
                        "is_valid": True, "type": "PAGE", "expires_at": 0,
                        "data_access_expires_at": 1800000000,
                        "scopes": list(PAGE_SCOPES),
                    }})
                return 200, json.dumps({"data": {
                    "is_valid": True, "type": "PAGE", "expires_at": 1790000000,
                    "data_access_expires_at": 1790000000,
                    "scopes": ["pages_show_list", "pages_read_engagement"],
                }})
            if method == "GET" and "/1001?" in url:
                return 200, json.dumps({"id": "1001", "name": "Steamgears", "fan_count": 42, "followers_count": 50})
            if method == "GET" and "/2002?" in url:
                return 200, json.dumps({"id": "2002", "name": "Brygguiden", "fan_count": 7, "followers_count": 9})
            return 404, json.dumps({"error": {"code": 100, "message": "unknown"}})

        fin_res = cmd_finish(
            f"{DEFAULT_REDIRECT}?code=my_auth_code_777&state={urllib.parse.quote(saved_state)}#_=_",
            transport=fake_graph,
            cfg_dir=cfg,
        )
        check("finish: henter begge sider via paging.next", fin_res["page_count"] == 2, str(fin_res))
        check("finish: sletter oauth_state.json", not (cfg / "oauth_state.json").exists())
        check("finish: tokens.json har mode 0600", stat.S_IMODE((cfg / "tokens.json").stat().st_mode) == 0o600)
        by_id = {p["page_id"]: p for p in fin_res["pages"]}
        check("finish: side 1 er permanent (never_expires)", by_id["1001"]["never_expires"] is True and not by_id["1001"]["missing_scopes"])
        check("finish: side 2 er midlertidig med manglende scopes",
              by_id["2002"]["never_expires"] is False and "pages_manage_posts" in by_id["2002"]["missing_scopes"])
        oauth_posts = [c for c in calls if c[0] == "POST"]
        check("finish: POST oauth/access_token x2 uden secrets i URL",
              len(oauth_posts) == 2 and all(secret_val not in c[1] and short_tok not in c[1] for c in oauth_posts))
        check("finish: intet råt token i output", all(s not in json.dumps(fin_res) for s in all_secrets))

        # afvis paging.next til anden host
        def evil_paging(method: str, url: str, headers: dict[str, str], body: bytes | None) -> tuple[int, str]:
            return 200, json.dumps({"data": [], "paging": {"next": "https://evil.example/steal"}})

        check_raises("fetch_accounts afviser fremmed paging.next",
                     lambda: fetch_accounts("v21.0", long_tok, evil_paging, []), "paging.next")

        # state_expired
        write_private(cfg / "oauth_state.json", {
            "state": "old_state", "redirect_uri": DEFAULT_REDIRECT, "at": int(time.time()) - STATE_TTL_SECONDS - 10,
        })
        check_raises("finish afviser udløbet state",
                     lambda: cmd_finish(f"{DEFAULT_REDIRECT}?code=abc&state=old_state#_=_", cfg_dir=cfg),
                     "udløbet")
        check("finish sletter udløbet oauth_state.json", not (cfg / "oauth_state.json").exists())

        # OAuth-afslag i callback
        check_raises("finish rapporterer oauth_error",
                     lambda: cmd_finish(f"{DEFAULT_REDIRECT}?error=access_denied&error_description=Afvist#_=_", cfg_dir=cfg),
                     "Afvist")

        # --exchange-token via stdin
        old_stdin = sys.stdin
        try:
            sys.stdin = io.StringIO(short_tok + "\n")
            ex_res = cmd_exchange_token(token_stdin=True, transport=fake_graph, cfg_dir=cfg)
        finally:
            sys.stdin = old_stdin
        check("exchange-token: ok med 2 sider", ex_res["ok"] and ex_res["page_count"] == 2)

        # --verify
        ver_res = cmd_verify(transport=fake_graph, cfg_dir=cfg)
        check("verify: fanger side 2 som ikke-permanent", ver_res["ok"] is False and ver_res["page_count"] == 2)
        v_by_id = {p["page_id"]: p for p in ver_res["pages"]}
        check("verify: opdaterer fan_count", v_by_id["1001"].get("fan_count") == 42)
        check("verify: intet råt token i output", all(s not in json.dumps(ver_res) for s in all_secrets))

        # sidevalg
        check_raises("push-wp kræver --page når flere sider findes",
                     lambda: cmd_push_wp(None, True, "steamgears.eu", None, False, False, False, False, cfg_dir=cfg),
                     "--page")
        check_raises("push-wp afviser http:// på ikke-localhost",
                     lambda: cmd_push_wp("1001", False, None, "http://steamgears.eu", False, False, False, False, cfg_dir=cfg),
                     "https://")
        check_raises("push-wp --with-instagram fejler uden IG-konto",
                     lambda: cmd_push_wp("2002", True, "brygguiden.dk", None, False, False, True, False, cfg_dir=cfg),
                     "instagram_business_account")

        # dry-run (0 kald)
        ran_cmds: list[list[str]] = []
        dry_res = cmd_push_wp(
            "steamgears", True, "steamgears.eu", None, False, True, True, False,
            runner=lambda cmd: (ran_cmds.append(cmd) or (0, "{}", "")),
            cfg_dir=cfg,
        )
        check("push-wp dry-run: 0 eksterne kald og redacted preview",
              dry_res["dry_run"] is True and not ran_cmds and "<redacted" in dry_res["settings"]["facebook_access_token"]
              and all(s not in json.dumps(dry_res) for s in all_secrets))

        # --apply --via-novamira (verificér 0600 temp-fil og oprydning)
        observed_tmp: dict[str, Any] = {}

        def fake_novamira(cmd: list[str]) -> tuple[int, str, str]:
            idx = cmd.index("--input")
            tmp_f = Path(cmd[idx + 1].lstrip("@"))
            observed_tmp["path"] = tmp_f
            observed_tmp["mode"] = stat.S_IMODE(tmp_f.stat().st_mode)
            observed_tmp["body"] = json.loads(tmp_f.read_text(encoding="utf-8"))
            return 0, json.dumps({"changed": {"facebook_access_token": "updated"}}), ""

        nm_res = cmd_push_wp(
            "1001", True, "steamgears.eu", None, False, False, False, True,
            runner=fake_novamira, cfg_dir=cfg,
        )
        check("push-wp novamira: skrev 0600 temp-fil og ryddede op",
              nm_res["ok"] and observed_tmp.get("mode") == 0o600
              and not observed_tmp["path"].exists()
              and observed_tmp["body"]["settings"]["facebook_page_id"] == "1001"
              and all(s not in json.dumps(nm_res) for s in all_secrets))

        # --apply --via-novamira rydder op også ved fejl
        err_tmp: list[Path] = []

        def failing_novamira(cmd: list[str]) -> tuple[int, str, str]:
            tmp_f = Path(cmd[cmd.index("--input") + 1].lstrip("@"))
            err_tmp.append(tmp_f)
            return 1, "", f"fejl med {page1_tok}"

        check_raises("push-wp novamira fejl redacter token",
                     lambda: cmd_push_wp("1001", True, "steamgears.eu", None, False, False, False, True,
                                         runner=failing_novamira, cfg_dir=cfg),
                     "<redacted")
        check("push-wp novamira: sletter temp-fil ved fejl", bool(err_tmp) and not err_tmp[0].exists())

        # --apply --wp-url
        wp_calls: list[tuple[str, str, dict[str, str], str]] = []

        def fake_wp(method: str, url: str, headers: dict[str, str], body: bytes | None) -> tuple[int, str]:
            wp_calls.append((method, url, headers, body.decode("utf-8") if body else ""))
            return 200, json.dumps({"changed": {"facebook_page_id": "1001", "facebook_access_token": "updated"}})

        os.environ["WP_USER"] = "admin"
        os.environ["WP_APP_PASSWORD"] = wp_pass_val
        try:
            wp_res = cmd_push_wp(
                "1001", False, None, "http://127.0.0.1:8080", False, False, False, True,
                transport=fake_wp, cfg_dir=cfg,
            )
        finally:
            os.environ.pop("WP_USER", None)
            os.environ.pop("WP_APP_PASSWORD", None)
        check("push-wp wp-url: korrekt endpoint, Basic auth og payload",
              wp_res["ok"] and len(wp_calls) == 1
              and wp_calls[0][1].endswith("/wp-json/wp-abilities/v1/abilities/steamgears-autopilot/update-settings/run")
              and wp_calls[0][2].get("Authorization", "").startswith("Basic ")
              and json.loads(wp_calls[0][3])["input"]["settings"]["facebook_page_id"] == "1001"
              and all(s not in json.dumps(wp_res) for s in all_secrets))

        # --apply --via-mcp
        mcp_seen: dict[str, Any] = {}
        mcp_res = cmd_push_wp(
            "1001", False, None, None, True, False, False, True,
            mcp_caller=lambda s: (mcp_seen.update(s) or {"ok": True}),
            cfg_dir=cfg,
        )
        check("push-wp via-mcp: kalder in-process med settings",
              mcp_res["ok"] and mcp_seen.get("facebook_page_id") == "1001"
              and all(s not in json.dumps(mcp_res) for s in all_secrets))

        # Multi-konto i samme profil: humle91@hotmail.com + cpaleadsis bevares side om side
        page3_tok = "page_cpaleadsis_tok_666"

        def fake_graph_cpaleadsis(method: str, url: str, headers: dict[str, str], body: bytes | None) -> tuple[int, str]:
            body_str = body.decode("utf-8") if body else ""
            if method == "POST" and url == f"{GRAPH_BASE}/v21.0/oauth/access_token":
                if "grant_type=fb_exchange_token" in body_str:
                    return 200, json.dumps({"access_token": long_tok, "token_type": "bearer", "expires_in": 5184000})
                return 200, json.dumps({"access_token": short_tok, "token_type": "bearer", "expires_in": 3600})
            if method == "GET" and "/me/accounts?" in url:
                return 200, json.dumps({
                    "data": [{
                        "id": "3003",
                        "name": "PhotonSleep",
                        "category": "Health",
                        "access_token": page3_tok,
                    }],
                })
            if method == "GET" and "/debug_token?" in url:
                return 200, json.dumps({"data": {
                    "is_valid": True, "type": "PAGE", "expires_at": 0,
                    "data_access_expires_at": 1800000000,
                    "scopes": list(PAGE_SCOPES),
                }})
            return 404, json.dumps({"error": {"code": 100, "message": "unknown"}})

        old_stdin = sys.stdin
        try:
            sys.stdin = io.StringIO(short_tok + "\n")
            cmd_exchange_token(token_stdin=True, transport=fake_graph, cfg_dir=cfg, account="humle91@hotmail.com")
            sys.stdin = io.StringIO(short_tok + "\n")
            merged = cmd_exchange_token(token_stdin=True, transport=fake_graph_cpaleadsis, cfg_dir=cfg, account="cpaleadsis")
        finally:
            sys.stdin = old_stdin
        m_by_id = {p["page_id"]: p for p in merged["pages"]}
        check("multi-konto: fletter sider fra humle91@hotmail.com og cpaleadsis",
              merged["page_count"] == 3 and "1001" in m_by_id and "3003" in m_by_id
              and m_by_id["1001"]["account"] == "humle91@hotmail.com"
              and m_by_id["3003"]["account"] == "cpaleadsis"
              and "humle91@hotmail.com" in merged["accounts"]
              and "cpaleadsis" in merged["accounts"],
              str(merged.get("accounts")))

        # --status uden secrets
        st_res = cmd_status(cfg_dir=cfg)
        check("status: ingen rå tokens i output",
              st_res["page_count"] == 3
              and "humle91@hotmail.com" in st_res["accounts"]
              and "cpaleadsis" in st_res["accounts"]
              and all(s not in json.dumps(st_res) for s in all_secrets + [page3_tok]))

        # --site-map + --save-page-token + auto-opslag på brygguiden.dk (1480369375162549)
        bg_tok = "EAAB_kaffeguiden_perm_token_value_12345678901234567890"
        all_secrets.append(bg_tok)
        old_stdin2 = sys.stdin
        try:
            sys.stdin = io.StringIO(bg_tok + "\n")
            save_bg = cmd_save_page_token("brygguiden.dk", token_stdin=True, cfg_dir=cfg)
        finally:
            sys.stdin = old_stdin2
        check("save-page-token: mapper brygguiden.dk til 1480369375162549 uden råt token",
              save_bg["ok"] and save_bg["page_id"] == "1480369375162549" and bg_tok not in json.dumps(save_bg))
        smap = cmd_site_map(cfg_dir=cfg)
        by_site = {r["site"]: r for r in smap["sites"]}
        check("site-map: kender alle 4 sites og ser gemt token på brygguiden.dk",
              by_site["brygguiden.dk"]["token_saved"] is True
              and by_site["photonsleep.com"]["page_id"] == "1592274733962632"
              and by_site["warpstorm.online"]["page_id"] == "1492291893974085"
              and by_site["steamgears.eu"]["page_id"] is None
              and bg_tok not in json.dumps(smap))
        auto_bg = cmd_push_wp(None, True, "brygguiden.dk", None, False, False, False, False, cfg_dir=cfg)
        check("push-wp: vælger automatisk 1480369375162549 ud fra --site brygguiden.dk",
              auto_bg["ok"] and auto_bg["page_id"] == "1480369375162549" and bg_tok not in json.dumps(auto_bg))
        check_raises("save-page-token afviser steamgears.eu uden --page-id før Meta-verifikation",
                     lambda: cmd_save_page_token("steamgears.eu", token_stdin=True, cfg_dir=cfg),
                     "pending_meta_verification")

    if failures:
        for item in failures:
            print("FAIL", item)
        return 1
    print(f"meta_connect: {checks} checks OK")
    return 0


# ---------------------------------------------------------------- CLI


def take_flag(args: list[str], name: str) -> bool:
    if name in args:
        args.remove(name)
        return True
    return False


def take_opt(args: list[str], name: str) -> str | None:
    for idx, val in enumerate(list(args)):
        if val == name:
            if idx + 1 >= len(args):
                raise MetaError(f"{name} mangler en værdi.", exit_code=2)
            found = args[idx + 1]
            del args[idx:idx + 2]
            return found
        if val.startswith(name + "="):
            found = val.split("=", 1)[1]
            del args[idx]
            return found
    return None


def main(argv: list[str] | None = None) -> int:
    raw_args = list(sys.argv[1:] if argv is None else argv)
    try:
        check_forbidden_argv(raw_args)
        if not raw_args or raw_args[0] in ("-h", "--help"):
            print(__doc__)
            return 0 if raw_args else 2
        if raw_args[0] == "--selftest":
            return selftest()

        args = list(raw_args)
        if take_flag(args, "--configure"):
            app_id = take_opt(args, "--app-id") or ""
            secret_stdin = take_flag(args, "--secret-stdin")
            graph_version = take_opt(args, "--graph-version") or DEFAULT_GRAPH_VERSION
            result = cmd_configure(app_id, secret_stdin, graph_version)
            print(json.dumps(result, ensure_ascii=False, indent=2))
            return 0
        if take_flag(args, "--status"):
            print(json.dumps(cmd_status(), ensure_ascii=False, indent=2))
            return 0
        if take_flag(args, "--site-map"):
            print(json.dumps(cmd_site_map(), ensure_ascii=False, indent=2))
            return 0
        if take_flag(args, "--save-page-token"):
            target = take_opt(args, "--page-id") or take_opt(args, "--site") or ""
            name = take_opt(args, "--name") or ""
            token_stdin = take_flag(args, "--token-stdin")
            result = cmd_save_page_token(target, token_stdin=token_stdin, page_name=name)
            print(json.dumps(result, ensure_ascii=False, indent=2))
            return 0
        if take_flag(args, "--authorize"):
            redirect = take_opt(args, "--redirect") or os.environ.get("META_REDIRECT_URI") or DEFAULT_REDIRECT
            with_ig = take_flag(args, "--with-instagram")
            listen = take_flag(args, "--listen")
            timeout_raw = take_opt(args, "--timeout")
            timeout = int(timeout_raw) if timeout_raw else 300
            account = take_opt(args, "--account")
            result = cmd_authorize(redirect, with_ig, listen, timeout, account=account)
            print(json.dumps(result, ensure_ascii=False, indent=2))
            return 0 if result.get("ok") else 1
        if take_flag(args, "--finish"):
            redirect = take_opt(args, "--redirect")
            account = take_opt(args, "--account")
            if not args:
                raise MetaError("Brug: python3 tools/meta_connect.py --finish '<hele callback-URL'en eller koden>'", exit_code=2)
            result = cmd_finish(args[0], redirect_uri=redirect, account=account)
            print(json.dumps(result, ensure_ascii=False, indent=2))
            return 0 if result.get("ok") else 1
        if take_flag(args, "--exchange-token"):
            token_stdin = take_flag(args, "--token-stdin")
            account = take_opt(args, "--account")
            result = cmd_exchange_token(token_stdin, account=account)
            print(json.dumps(result, ensure_ascii=False, indent=2))
            return 0 if result.get("ok") else 1
        if take_flag(args, "--verify"):
            result = cmd_verify()
            print(json.dumps(result, ensure_ascii=False, indent=2))
            return 0 if result.get("ok") else 1
        if take_flag(args, "--push-wp"):
            page = take_opt(args, "--page")
            via_novamira = take_flag(args, "--via-novamira")
            site = take_opt(args, "--site")
            wp_url = take_opt(args, "--wp-url")
            via_mcp = take_flag(args, "--via-mcp")
            enable_direct = take_flag(args, "--enable-direct")
            with_ig = take_flag(args, "--with-instagram")
            apply = take_flag(args, "--apply")
            result = cmd_push_wp(page, via_novamira, site, wp_url, via_mcp, enable_direct, with_ig, apply)
            print(json.dumps(result, ensure_ascii=False, indent=2))
            return 0 if result.get("ok") else 1

        print(__doc__)
        return 2
    except MetaError as exc:
        payload = exc.data if isinstance(exc.data, dict) else {"ok": False, "message": str(exc)}
        print(json.dumps(payload, ensure_ascii=False, indent=2))
        return exc.exit_code


if __name__ == "__main__":
    raise SystemExit(main())
