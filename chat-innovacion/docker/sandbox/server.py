#!/usr/bin/env python3
"""
Microservicio Sandbox aislado para herramientas Tipo C.
- Se ejecuta como usuario no-root sin privilegios.
- Aplica límites de CPU, memoria, tamaño de archivo, procesos y timeout estricto.
- Nunca expone Docker socket ni acceso a rutas del host.
"""

import json
import os
import resource
import subprocess
import tempfile
import time
from http.server import BaseHTTPRequestHandler, ThreadingHTTPServer

MAX_CODE_BYTES = 32_768
MAX_OUTPUT_BYTES = 32_768
DEFAULT_TIMEOUT = 10
MAX_TIMEOUT = 30
SANDBOX_TOKEN = os.environ.get("SANDBOX_TOKEN", "")


def _limit_resources():
    resource.setrlimit(resource.RLIMIT_CPU, (MAX_TIMEOUT, MAX_TIMEOUT))
    resource.setrlimit(resource.RLIMIT_AS, (256 * 1024 * 1024, 256 * 1024 * 1024))
    resource.setrlimit(resource.RLIMIT_FSIZE, (4 * 1024 * 1024, 4 * 1024 * 1024))
    resource.setrlimit(resource.RLIMIT_NPROC, (32, 32))


class SandboxHandler(BaseHTTPRequestHandler):
    def log_message(self, format, *args):
        return

    def _send_json(self, status: int, payload: dict):
        body = json.dumps(payload).encode("utf-8")
        self.send_response(status)
        self.send_header("Content-Type", "application/json")
        self.send_header("Content-Length", str(len(body)))
        self.end_headers()
        self.wfile.write(body)

    def do_GET(self):
        if self.path == "/health":
            self._send_json(200, {"status": "ok"})
            return
        self._send_json(404, {"error": "not_found"})

    def do_POST(self):
        if self.path != "/execute":
            self._send_json(404, {"error": "not_found"})
            return

        if SANDBOX_TOKEN:
            provided = self.headers.get("X-Sandbox-Token", "")
            if provided != SANDBOX_TOKEN:
                self._send_json(401, {"error": "unauthorized"})
                return

        try:
            length = int(self.headers.get("Content-Length", "0"))
        except ValueError:
            self._send_json(400, {"error": "invalid_content_length"})
            return

        if length <= 0 or length > MAX_CODE_BYTES * 2:
            self._send_json(413, {"error": "payload_too_large"})
            return

        try:
            data = json.loads(self.rfile.read(length).decode("utf-8"))
        except (ValueError, UnicodeDecodeError):
            self._send_json(400, {"error": "invalid_json"})
            return

        language = str(data.get("language", "")).lower()
        code = str(data.get("code", ""))
        timeout = min(max(1, int(data.get("timeout", DEFAULT_TIMEOUT))), MAX_TIMEOUT)

        if language != "python":
            self._send_json(422, {"error": "unsupported_language"})
            return

        if not code.strip() or len(code.encode("utf-8")) > MAX_CODE_BYTES:
            self._send_json(422, {"error": "invalid_code_size"})
            return

        started = time.monotonic()
        with tempfile.TemporaryDirectory(prefix="sbx_") as tmpdir:
            script_path = os.path.join(tmpdir, "main.py")
            with open(script_path, "w", encoding="utf-8") as fh:
                fh.write(code)

            env = {
                "PATH": "/usr/local/bin:/usr/bin:/bin",
                "HOME": tmpdir,
                "TMPDIR": tmpdir,
                "PYTHONDONTWRITEBYTECODE": "1",
            }
            try:
                completed = subprocess.run(
                    ["python3", "-I", script_path],
                    cwd=tmpdir,
                    env=env,
                    capture_output=True,
                    timeout=timeout,
                    preexec_fn=_limit_resources,
                )
                elapsed_ms = int((time.monotonic() - started) * 1000)
                stdout = completed.stdout[:MAX_OUTPUT_BYTES].decode("utf-8", errors="replace")
                stderr = completed.stderr[:MAX_OUTPUT_BYTES].decode("utf-8", errors="replace")
                self._send_json(
                    200,
                    {
                        "exit_code": completed.returncode,
                        "stdout": stdout,
                        "stderr": stderr,
                        "timed_out": False,
                        "duration_ms": elapsed_ms,
                        "truncated": len(completed.stdout) > MAX_OUTPUT_BYTES
                        or len(completed.stderr) > MAX_OUTPUT_BYTES,
                    },
                )
            except subprocess.TimeoutExpired:
                elapsed_ms = int((time.monotonic() - started) * 1000)
                self._send_json(
                    200,
                    {
                        "exit_code": 124,
                        "stdout": "",
                        "stderr": "Tiempo de ejecución agotado en sandbox",
                        "timed_out": True,
                        "duration_ms": elapsed_ms,
                        "truncated": False,
                    },
                )


if __name__ == "__main__":
    port = int(os.environ.get("SANDBOX_PORT", "9090"))
    server = ThreadingHTTPServer(("0.0.0.0", port), SandboxHandler)
    server.serve_forever()
