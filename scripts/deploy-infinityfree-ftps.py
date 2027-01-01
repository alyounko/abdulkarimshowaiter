#!/usr/bin/env python3
"""
Resilient Explicit FTPS deployer for InfinityFree (Pure-FTPd).

Uses Python's OpenSSL-backed ftplib.FTP_TLS over IPv4 with verified TLS
certificates, per-file retries, automatic locked-stub (553 / mode 0000)
recovery, and a gzipped SHA-256 manifest (.deploy-manifest.json.gz) so
subsequent deploys upload only changed files in seconds without walking
thousands of remote directories or tripping over InfinityFree's in-place
image re-encoding.
"""

from __future__ import annotations

import concurrent.futures
import fnmatch
import ftplib
import gzip
import hashlib
import io
import json
import os
import posixpath
import socket
import ssl
import sys
import threading
import time
from pathlib import Path
from typing import Any

MANIFEST_NAME = ".deploy-manifest.json.gz"
CONNECT_TIMEOUT_SECONDS = 30
MAX_ATTEMPTS = 4
DEFAULT_WORKERS = 3
MAX_WORKERS = 3

# Exact exclusion rules protecting live .env, runtime storage, and dev/test files.
EXCLUDED_TOP_LEVEL_DIRS = frozenset({
    ".git",
    ".github",
    "node_modules",
    "scripts",
    "tests",
    "docs",
})

EXCLUDED_TOP_LEVEL_FILES = frozenset({
    ".env",
    ".editorconfig",
    ".gitignore",
    ".gitattributes",
    ".phpunit.result.cache",
    ".ftp-deploy-sync-state.json",
    MANIFEST_NAME,
    "AGENTS.md",
    "GLOSSARY-MAP.md",
    "package.json",
    "package-lock.json",
    "phpstan.neon",
    "phpunit.xml",
    "pint.json",
    "vite.config.js",
})

EXCLUDED_DIR_PREFIXES = (
    "storage/logs/",
    "storage/framework/cache/data/",
    "storage/framework/sessions/",
)

RUNTIME_DIRS = (
    "vendor",
    "public/media",
    "storage/logs",
    "storage/framework/cache/data",
    "storage/framework/sessions",
    "storage/framework/views",
    "bootstrap/cache",
)

REENCODED_IMAGE_EXTENSIONS = frozenset({
    ".jpg",
    ".jpeg",
    ".png",
    ".webp",
    ".gif",
})


class IPv4FTP_TLS(ftplib.FTP_TLS):
    """Explicit FTPS client forced to IPv4 while preserving TLS hostname SNI."""

    def connect(
        self,
        host: str = "",
        port: int = 0,
        timeout: float = -999,
        source_address: tuple[str, int] | None = None,
    ) -> str:
        if host:
            self.host = host
        if port > 0:
            self.port = port
        if timeout != -999:
            self.timeout = timeout
        if source_address is not None:
            self.source_address = source_address

        infos = socket.getaddrinfo(
            self.host,
            self.port,
            socket.AF_INET,
            socket.SOCK_STREAM,
        )
        last_err: OSError | None = None
        for af, socktype, proto, _, sa in infos:
            sock: socket.socket | None = None
            try:
                sock = socket.socket(af, socktype, proto)
                if self.timeout is not None:
                    sock.settimeout(self.timeout)
                if self.source_address:
                    sock.bind(self.source_address)
                sock.connect(sa)
                self.af = af
                self.sock = sock
                self.file = self.sock.makefile("r", encoding=self.encoding)
                self.welcome = self.getresp()
                return self.welcome
            except OSError as exc:
                last_err = exc
                if sock is not None:
                    sock.close()

        raise last_err or OSError(f"Could not resolve IPv4 address for {self.host}")


def is_excluded_path(rel_path: str) -> bool:
    rel = rel_path.strip("/")
    if not rel:
        return True

    parts = rel.split("/")
    top = parts[0]

    if top in EXCLUDED_TOP_LEVEL_DIRS:
        return True

    if len(parts) == 1:
        if top in EXCLUDED_TOP_LEVEL_FILES or top.startswith(".env.") or top.startswith(".git"):
            return True

    if rel == "bootstrap/cache/config.php":
        return True

    for prefix in EXCLUDED_DIR_PREFIXES:
        if rel == prefix.rstrip("/") or rel.startswith(prefix):
            return True

    if rel.startswith("storage/framework/views/") and rel.endswith(".php"):
        return True

    if rel.startswith("database/") and fnmatch.fnmatch(parts[-1], "*.sqlite*"):
        return True

    if parts[-1] == ".env" or parts[-1].startswith(".env.") or parts[-1].startswith(".git"):
        return True

    return False


def sha256_file(path: Path) -> str:
    digest = hashlib.sha256()
    with path.open("rb") as handle:
        while chunk := handle.read(65536):
            digest.update(chunk)
    return digest.hexdigest()


def scan_local_files(root: Path) -> tuple[dict[str, str], dict[str, int]]:
    hashes: dict[str, str] = {}
    sizes: dict[str, int] = {}

    for dirpath, dirnames, filenames in os.walk(root):
        rel_dir = Path(dirpath).relative_to(root).as_posix()
        rel_dir = "" if rel_dir == "." else rel_dir

        kept_dirs: list[str] = []
        for dirname in sorted(dirnames):
            candidate = f"{rel_dir}/{dirname}" if rel_dir else dirname
            if not is_excluded_path(candidate):
                kept_dirs.append(dirname)
        dirnames[:] = kept_dirs

        for filename in sorted(filenames):
            rel = f"{rel_dir}/{filename}" if rel_dir else filename
            if is_excluded_path(rel):
                continue
            full = Path(dirpath) / filename
            hashes[rel] = sha256_file(full)
            sizes[rel] = full.stat().st_size

    return hashes, sizes


class FtpsSession:
    def __init__(self, host: str, user: str, password: str) -> None:
        self.host = host
        self.user = user
        self.password = password
        self.client: IPv4FTP_TLS | None = None

    def ensure(self) -> IPv4FTP_TLS:
        if self.client is not None:
            return self.client

        ctx = ssl.create_default_context()
        ctx.check_hostname = True
        ctx.verify_mode = ssl.CERT_REQUIRED

        ftps = IPv4FTP_TLS(context=ctx, timeout=CONNECT_TIMEOUT_SECONDS)
        ftps.connect(self.host, 21, timeout=CONNECT_TIMEOUT_SECONDS)
        ftps.login(self.user, self.password)
        ftps.prot_p()
        ftps.set_pasv(True)
        self.client = ftps
        return ftps

    def reset(self) -> None:
        if self.client is not None:
            try:
                self.client.close()
            except Exception:
                pass
            self.client = None

    def close(self) -> None:
        if self.client is not None:
            try:
                self.client.quit()
            except Exception:
                self.reset()
            self.client = None


def load_remote_manifest(session: FtpsSession, remote_dir: str) -> dict[str, str] | None:
    manifest_path = posixpath.join(remote_dir, MANIFEST_NAME)
    buf = io.BytesIO()
    try:
        ftps = session.ensure()
        ftps.retrbinary(f"RETR {manifest_path}", buf.write)
    except ftplib.error_perm:
        return None
    except Exception:
        session.reset()
        return None

    try:
        raw = gzip.decompress(buf.getvalue())
        parsed: Any = json.loads(raw.decode("utf-8"))
        if isinstance(parsed, dict) and isinstance(parsed.get("files"), dict):
            return {
                str(k): str(v)
                for k, v in parsed["files"].items()
                if isinstance(k, str) and isinstance(v, str)
            }
    except Exception:
        return None

    return None


def save_remote_manifest(session: FtpsSession, remote_dir: str, hashes: dict[str, str]) -> None:
    payload = json.dumps({"version": 1, "files": hashes}, separators=(",", ":")).encode("utf-8")
    compressed = gzip.compress(payload, compresslevel=6)

    for attempt in range(1, MAX_ATTEMPTS + 1):
        try:
            ftps = session.ensure()
            ftps.cwd(remote_dir)
            ftps.storbinary(f"STOR {MANIFEST_NAME}", io.BytesIO(compressed))
            return
        except ftplib.error_perm as exc:
            if "553" in str(exc) or "550" in str(exc):
                try:
                    session.ensure().delete(posixpath.join(remote_dir, MANIFEST_NAME))
                except Exception:
                    pass
            if attempt == MAX_ATTEMPTS:
                raise
            time.sleep(attempt)
        except Exception:
            session.reset()
            if attempt == MAX_ATTEMPTS:
                raise
            time.sleep(attempt)


def list_remote_dir_entries(
    session: FtpsSession,
    remote_path: str,
) -> dict[str, tuple[str, int]]:
    """Returns {name: (mode_string, size_bytes)} for files in remote_path."""
    entries: dict[str, tuple[str, int]] = {}
    for attempt in range(1, MAX_ATTEMPTS + 1):
        try:
            ftps = session.ensure()
            ftps.cwd(remote_path)
            lines: list[str] = []
            ftps.retrlines("LIST", lines.append)
            for line in lines:
                parts = line.split(None, 8)
                if len(parts) < 9:
                    continue
                mode = parts[0]
                name = parts[8]
                if name in (".", ".."):
                    continue
                try:
                    size = int(parts[4])
                except ValueError:
                    size = -1
                entries[name] = (mode, size)
            return entries
        except ftplib.error_perm:
            return {}
        except Exception:
            session.reset()
            if attempt == MAX_ATTEMPTS:
                return {}
            time.sleep(attempt)
    return entries


def bootstrap_diff(
    host: str,
    user: str,
    password: str,
    remote_dir: str,
    local_hashes: dict[str, str],
    local_sizes: dict[str, int],
    workers: int,
) -> list[str]:
    """
    When no remote manifest exists yet, check remote vendor/ and public/media/
    directories so already-uploaded files are skipped, locked mode-0000 stubs
    are deleted & re-uploaded, and all app code/views/config/build files upload fresh.
    """
    vendor_dirs = sorted({posixpath.dirname(p) for p in local_hashes if p.startswith("vendor/")})
    media_dirs = sorted({posixpath.dirname(p) for p in local_hashes if p.startswith("public/media/")})
    dirs_to_inspect = vendor_dirs + media_dirs

    print(
        f"Bootstrap mode (no remote manifest): inspecting {len(dirs_to_inspect)} remote vendor/media dirs...",
        flush=True,
    )

    remote_state: dict[str, tuple[str, int]] = {}
    state_lock = threading.Lock()
    thread_local = threading.local()

    def get_session() -> FtpsSession:
        sess = getattr(thread_local, "session", None)
        if sess is None:
            sess = FtpsSession(host, user, password)
            thread_local.session = sess
        return sess

    all_sessions: list[FtpsSession] = []
    sessions_lock = threading.Lock()

    def inspect_one(rel_dir: str) -> None:
        sess = get_session()
        with sessions_lock:
            if sess not in all_sessions:
                all_sessions.append(sess)
        remote_path = posixpath.join(remote_dir, rel_dir)
        entries = list_remote_dir_entries(sess, remote_path)
        with state_lock:
            for name, info in entries.items():
                if not info[0].startswith("d"):
                    remote_state[f"{rel_dir}/{name}"] = info

    try:
        with concurrent.futures.ThreadPoolExecutor(max_workers=workers) as pool:
            list(pool.map(inspect_one, dirs_to_inspect))
    finally:
        for sess in all_sessions:
            sess.close()

    to_upload: list[str] = []
    skipped = 0
    for rel_path in sorted(local_hashes):
        if rel_path.startswith("vendor/"):
            remote_info = remote_state.get(rel_path)
            if (
                remote_info is not None
                and remote_info[0].startswith("-r")
                and remote_info[1] == local_sizes[rel_path]
            ):
                skipped += 1
                continue
            to_upload.append(rel_path)
        elif rel_path.startswith("public/media/"):
            remote_info = remote_state.get(rel_path)
            ext = Path(rel_path).suffix.lower()
            if remote_info is not None and remote_info[0].startswith("-r"):
                # InfinityFree re-encodes raster images in place (changing byte size),
                # so accept readable non-empty images; require exact byte size for PDFs/other files.
                if ext in REENCODED_IMAGE_EXTENSIONS and remote_info[1] > 0:
                    skipped += 1
                    continue
                if ext not in REENCODED_IMAGE_EXTENSIONS and remote_info[1] == local_sizes[rel_path]:
                    skipped += 1
                    continue
            to_upload.append(rel_path)
        else:
            # Always upload all app code, views, config, routes, .htaccess, and Vite build assets.
            to_upload.append(rel_path)

    print(
        f"Bootstrap scan complete: skipping {skipped} verified remote vendor/media files; queuing {len(to_upload)} uploads.",
        flush=True,
    )
    return to_upload


class Deployer:
    def __init__(self, host: str, user: str, password: str, remote_dir: str, root: Path) -> None:
        self.host = host
        self.user = user
        self.password = password
        self.remote_dir = remote_dir
        self.root = root
        self.created_dirs: set[str] = {remote_dir}
        self.dir_lock = threading.Lock()
        self.progress_lock = threading.Lock()
        self.uploaded_count = 0
        self.total_uploads = 0
        self.thread_local = threading.local()
        self.sessions: list[FtpsSession] = []
        self.sessions_lock = threading.Lock()

    def _session(self) -> FtpsSession:
        sess = getattr(self.thread_local, "session", None)
        if sess is None:
            sess = FtpsSession(self.host, self.user, self.password)
            self.thread_local.session = sess
            with self.sessions_lock:
                self.sessions.append(sess)
        return sess

    def ensure_remote_dir(self, session: FtpsSession, rel_dir: str) -> str:
        rel_dir = rel_dir.strip("/")
        target = posixpath.join(self.remote_dir, rel_dir) if rel_dir else self.remote_dir
        if target in self.created_dirs:
            return target

        with self.dir_lock:
            if target in self.created_dirs:
                return target
            parts = rel_dir.split("/") if rel_dir else []
            current = self.remote_dir
            ftps = session.ensure()
            for part in parts:
                current = posixpath.join(current, part)
                if current in self.created_dirs:
                    continue
                try:
                    ftps.mkd(current)
                except ftplib.error_perm:
                    # Directory already exists.
                    pass
                self.created_dirs.add(current)
            return target

    def upload_file(self, rel_path: str) -> str | None:
        local_file = self.root / rel_path
        rel_dir = posixpath.dirname(rel_path)
        filename = posixpath.basename(rel_path)
        sess = self._session()

        for attempt in range(1, MAX_ATTEMPTS + 1):
            try:
                remote_parent = self.ensure_remote_dir(sess, rel_dir)
                ftps = sess.ensure()
                ftps.cwd(remote_parent)
                with local_file.open("rb") as handle:
                    ftps.storbinary(f"STOR {filename}", handle, blocksize=16384)
                with self.progress_lock:
                    self.uploaded_count += 1
                    if self.uploaded_count % 50 == 0 or self.uploaded_count == self.total_uploads:
                        print(
                            f"Uploaded {self.uploaded_count}/{self.total_uploads}: {rel_path}",
                            flush=True,
                        )
                return None
            except ftplib.error_perm as exc:
                msg = str(exc)
                # InfinityFree Pure-FTPd leaves interrupted uploads as mode 0000 (553 Permission denied).
                if "553" in msg or "550" in msg:
                    try:
                        remote_parent = posixpath.join(self.remote_dir, rel_dir) if rel_dir else self.remote_dir
                        ftps = sess.ensure()
                        ftps.cwd(remote_parent)
                        ftps.delete(filename)
                    except Exception:
                        sess.reset()
                else:
                    sess.reset()
                if attempt == MAX_ATTEMPTS:
                    return f"{rel_path}: {exc}"
                time.sleep(attempt)
            except Exception as exc:
                sess.reset()
                if attempt == MAX_ATTEMPTS:
                    return f"{rel_path}: {exc}"
                time.sleep(attempt)

        return f"{rel_path}: exhausted retries"

    def delete_file(self, rel_path: str) -> None:
        if is_excluded_path(rel_path):
            return
        sess = self._session()
        remote_path = posixpath.join(self.remote_dir, rel_path)
        for attempt in range(1, 3):
            try:
                sess.ensure().delete(remote_path)
                print(f"Deleted stale remote file: {rel_path}", flush=True)
                return
            except ftplib.error_perm:
                return
            except Exception:
                sess.reset()
                time.sleep(attempt)

    def close_all(self) -> None:
        for sess in self.sessions:
            sess.close()


def main() -> int:
    host = os.environ.get("FTPS_HOST", "").strip()
    user = os.environ.get("FTPS_USER", "").strip()
    password = os.environ.get("FTPS_PASSWORD", "").replace("\r", "").replace("\n", "")
    server_dir = os.environ.get("FTPS_SERVER_DIR", "/htdocs/").strip()
    remote_dir = server_dir.rstrip("/") or "/"
    force_full = os.environ.get("FORCE_FULL_SYNC", "false").strip().lower() == "true"
    workers = max(1, min(MAX_WORKERS, int(os.environ.get("FTPS_WORKERS", str(DEFAULT_WORKERS)))))

    if not host or not user or not password:
        print("Missing required FTPS_HOST, FTPS_USER, or FTPS_PASSWORD environment variables.", file=sys.stderr)
        return 2

    root = Path.cwd()
    print(f"Scanning local verified bundle in {root}...", flush=True)
    local_hashes, local_sizes = scan_local_files(root)
    print(f"Local deployable files: {len(local_hashes)}", flush=True)

    control = FtpsSession(host, user, password)
    try:
        ftps = control.ensure()
        ftps.cwd(remote_dir)
        print(f"Explicit FTPS (TLS verified, IPv4) connected to {host}:21 -> {remote_dir}", flush=True)

        remote_manifest = None if force_full else load_remote_manifest(control, remote_dir)
        if remote_manifest is not None:
            print(f"Loaded remote manifest ({len(remote_manifest)} tracked files).", flush=True)
            to_upload = sorted(p for p, h in local_hashes.items() if remote_manifest.get(p) != h)
            to_delete = sorted(p for p in remote_manifest if p not in local_hashes and not is_excluded_path(p))
        elif force_full:
            print("Force full sync enabled: queuing all local deployable files.", flush=True)
            prev = load_remote_manifest(control, remote_dir) or {}
            to_upload = sorted(local_hashes)
            to_delete = sorted(p for p in prev if p not in local_hashes and not is_excluded_path(p))
        else:
            control.close()
            to_upload = bootstrap_diff(host, user, password, remote_dir, local_hashes, local_sizes, workers)
            to_delete = []
    finally:
        control.close()

    deployer = Deployer(host, user, password, remote_dir, root)
    deployer.total_uploads = len(to_upload)

    try:
        # Ensure runtime writable directories exist before uploading.
        init_sess = deployer._session()
        for runtime_dir in RUNTIME_DIRS:
            deployer.ensure_remote_dir(init_sess, runtime_dir)

        errors: list[str] = []
        if to_upload:
            print(f"Uploading {len(to_upload)} file(s) with {workers} Explicit FTPS worker(s)...", flush=True)
            with concurrent.futures.ThreadPoolExecutor(max_workers=workers) as pool:
                for err in pool.map(deployer.upload_file, to_upload):
                    if err is not None:
                        errors.append(err)

        if errors:
            print(f"ERROR: {len(errors)} file(s) failed to upload:", file=sys.stderr)
            for err in errors[:30]:
                print(f"  - {err}", file=sys.stderr)
            return 1

        if to_delete:
            print(f"Removing {len(to_delete)} stale file(s)...", flush=True)
            for rel_path in to_delete:
                deployer.delete_file(rel_path)
    finally:
        deployer.close_all()

    save_sess = FtpsSession(host, user, password)
    try:
        save_remote_manifest(save_sess, remote_dir, local_hashes)
        print(f"Saved remote manifest ({MANIFEST_NAME}) with {len(local_hashes)} files.", flush=True)
    finally:
        save_sess.close()

    print(f"PASS — Deployed {len(to_upload)} uploaded, {len(to_delete)} deleted cleanly.", flush=True)
    return 0


if __name__ == "__main__":
    raise SystemExit(main())
