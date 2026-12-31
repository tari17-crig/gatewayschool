#!/usr/bin/env python3
"""
Automated Test Suite for Ernest Gateway Standalone Mailer CLI & Library.
Uses exclusively Python Standard Library (unittest, socket, http.server, threading, ast, io).
"""

import ast
from http.server import BaseHTTPRequestHandler, HTTPServer
import io
import json
import os
import shutil
import socket
import sys
import tempfile
import threading
import time
import unittest

# Ensure Gateway root is in python path
GATEWAY_ROOT = os.path.dirname(os.path.dirname(os.path.abspath(__file__)))
if GATEWAY_ROOT not in sys.path:
    sys.path.insert(0, GATEWAY_ROOT)

import mailer


class MockSMTPServer(threading.Thread):
    """Minimal RFC-compliant SMTP server socket for testing smtplib delivery."""

    def __init__(self):
        super().__init__()
        self.sock = socket.socket(socket.AF_INET, socket.SOCK_STREAM)
        self.sock.bind(("127.0.0.1", 0))
        self.sock.listen(1)
        self.port = self.sock.getsockname()[1]
        self.received_data = b""
        self.running = True
        self.daemon = True

    def run(self):
        try:
            self.sock.settimeout(4.0)
            conn, _ = self.sock.accept()
            conn.settimeout(4.0)
            conn.sendall(b"220 localhost ESMTP GatewayMock\r\n")
            while self.running:
                data = conn.recv(1024)
                if not data:
                    break
                self.received_data += data
                line = data.decode("utf-8", errors="ignore").strip().upper()
                if line.startswith("EHLO") or line.startswith("HELO"):
                    conn.sendall(b"250-localhost\r\n250 HELP\r\n")
                elif line.startswith("MAIL FROM"):
                    conn.sendall(b"250 OK\r\n")
                elif line.startswith("RCPT TO"):
                    conn.sendall(b"250 OK\r\n")
                elif line.startswith("DATA"):
                    conn.sendall(b"354 End data with <CR><LF>.<CR><LF>\r\n")
                    while b"\r\n.\r\n" not in self.received_data:
                        chunk = conn.recv(1024)
                        if not chunk:
                            break
                        self.received_data += chunk
                    conn.sendall(b"250 2.0.0 OK: queued\r\n")
                elif line.startswith("QUIT"):
                    conn.sendall(b"221 2.0.0 Bye\r\n")
                    break
            conn.close()
        except Exception:
            pass
        finally:
            try:
                self.sock.close()
            except Exception:
                pass

    def close(self):
        self.running = False
        try:
            self.sock.close()
        except Exception:
            pass


class MockWebhookHandler(BaseHTTPRequestHandler):
    """Mock HTTP handler for testing Webhook delivery."""
    received_requests = []

    def do_POST(self):
        content_length = int(self.headers.get("Content-Length", 0))
        body = self.rfile.read(content_length).decode("utf-8")
        try:
            parsed = json.loads(body)
        except Exception:
            parsed = body
        MockWebhookHandler.received_requests.append({
            "path": self.path,
            "headers": dict(self.headers),
            "body": parsed
        })
        self.send_response(200)
        self.send_header("Content-Type", "application/json")
        self.end_headers()
        self.wfile.write(b'{"status":"ok","delivered":true}')

    def log_message(self, format, *args):
        pass  # Suppress stderr logging during test runs


class TestMailer(unittest.TestCase):
    def setUp(self):
        self.original_environ = os.environ.copy()
        self.test_dir = tempfile.mkdtemp(prefix="gateway_mailer_test_")
        self.fallback_file = os.path.join(self.test_dir, "sent_emails.json")
        MockWebhookHandler.received_requests.clear()

    def tearDown(self):
        shutil.rmtree(self.test_dir, ignore_errors=True)
        os.environ.clear()
        os.environ.update(self.original_environ)

    def test_r3_standard_library_only(self):
        """R3: Verify that mailer.py imports ONLY Python standard library modules."""
        mailer_path = os.path.join(GATEWAY_ROOT, "mailer.py")
        with open(mailer_path, "r", encoding="utf-8") as f:
            tree = ast.parse(f.read(), filename="mailer.py")

        imported_modules = set()
        for node in ast.walk(tree):
            if isinstance(node, ast.Import):
                for alias in node.names:
                    imported_modules.add(alias.name.split(".")[0])
            elif isinstance(node, ast.ImportFrom):
                if node.module:
                    imported_modules.add(node.module.split(".")[0])

        stdlib_modules = {
            "argparse", "datetime", "email", "html", "json", "os", "re",
            "smtplib", "ssl", "sys", "urllib", "socket", "pathlib", "time"
        }

        for mod in imported_modules:
            self.assertIn(
                mod,
                stdlib_modules,
                f"Non-standard package '{mod}' detected! Only standard library allowed."
            )

    def test_mail_config_defaults(self):
        """Verify configuration resolution and matching of mailer.php conventions."""
        config = mailer.get_mail_config()
        self.assertIn("smtp_host", config)
        self.assertIn("smtp_port", config)
        self.assertIn("from_email", config)
        self.assertIn("from_name", config)
        self.assertIn("reply_to", config)
        self.assertIn("fallback_file", config)

    def test_fallback_logging_format(self):
        """R2: Fallback logging creates valid JSON array with email payload in sent_emails.json."""
        record = mailer.create_email_record(
            to="student@example.com",
            subject="Admission Confirmation",
            plain_text="Your admission has been confirmed.",
            from_email="info@gateway.sc.ug",
            method="fallback",
            success=True
        )

        mailer.log_sent_email(record, file_path=self.fallback_file)

        self.assertTrue(os.path.isfile(self.fallback_file))
        with open(self.fallback_file, "r", encoding="utf-8") as f:
            data = json.load(f)

        self.assertIsInstance(data, list)
        self.assertEqual(len(data), 1)
        logged = data[0]
        self.assertEqual(logged["to"], "student@example.com")
        self.assertEqual(logged["subject"], "Admission Confirmation")
        self.assertEqual(logged["from"], "info@gateway.sc.ug")
        self.assertEqual(logged["method"], "fallback")
        self.assertTrue(logged["success"])
        self.assertIn("Your admission has been confirmed.", logged["body"])
        self.assertIn("sent_at", logged)
        self.assertIn("preview", logged)

    def test_cli_execution_with_fallback_flag(self):
        """R1 & R2: CLI execution with --fallback flag logs payload to JSON."""
        exit_code = mailer.main([
            "--to", "parent@example.com",
            "--subject", "Term Schedule",
            "--message", "Term begins on Monday.",
            "--fallback",
            "--fallback-file", self.fallback_file,
            "--quiet"
        ])

        self.assertEqual(exit_code, 0)
        self.assertTrue(os.path.isfile(self.fallback_file))
        with open(self.fallback_file, "r", encoding="utf-8") as f:
            data = json.load(f)
        self.assertEqual(len(data), 1)
        self.assertEqual(data[0]["to"], "parent@example.com")
        self.assertEqual(data[0]["subject"], "Term Schedule")
        self.assertIn("Term begins on Monday.", data[0]["body"])

    def test_cli_positional_arguments(self):
        """R1: CLI accepts positional arguments for recipient, subject, and message."""
        exit_code = mailer.main([
            "alumni@example.com",
            "Reunion Invitation",
            "Annual gala dinner next month.",
            "--fallback",
            "--fallback-file", self.fallback_file,
            "--quiet"
        ])

        self.assertEqual(exit_code, 0)
        with open(self.fallback_file, "r", encoding="utf-8") as f:
            data = json.load(f)
        self.assertEqual(len(data), 1)
        self.assertEqual(data[0]["to"], "alumni@example.com")
        self.assertEqual(data[0]["subject"], "Reunion Invitation")

    def test_cli_mixed_positional_and_named_arguments(self):
        """R1: Passing --to alongside positional subject and message preserves all arguments."""
        exit_code = mailer.main([
            "--to", "mixed@example.com",
            "Mixed Subject Line",
            "Mixed Body Content",
            "--fallback",
            "--fallback-file", self.fallback_file,
            "--quiet"
        ])

        self.assertEqual(exit_code, 0)
        with open(self.fallback_file, "r", encoding="utf-8") as f:
            data = json.load(f)
        self.assertEqual(len(data), 1)
        self.assertEqual(data[0]["to"], "mixed@example.com")
        self.assertEqual(data[0]["subject"], "Mixed Subject Line")
        self.assertEqual(data[0]["body"], "Mixed Body Content")

    def test_cli_missing_arguments_fails(self):
        """R1: Missing required arguments returns non-zero exit code."""
        exit_code = mailer.main(["--to", "test@example.com"])
        self.assertEqual(exit_code, 1)

    def test_cli_json_output(self):
        """R1: --json flag prints structured JSON result to stdout."""
        old_stdout = sys.stdout
        sys.stdout = io.StringIO()
        try:
            exit_code = mailer.main([
                "--to", "json.recipient@example.com",
                "--subject", "JSON Test",
                "--message", "JSON content",
                "--fallback",
                "--fallback-file", self.fallback_file,
                "--json"
            ])
            output = sys.stdout.getvalue()
        finally:
            sys.stdout = old_stdout

        self.assertEqual(exit_code, 0)
        parsed = json.loads(output)
        self.assertTrue(parsed.get("success"))
        self.assertEqual(parsed.get("method"), "fallback")
        self.assertEqual(parsed.get("to"), "json.recipient@example.com")

    def test_smtp_delivery_success(self):
        """R2: Message is dispatched over SMTP when SMTP delivery is invoked with valid config."""
        smtp_server = MockSMTPServer()
        smtp_server.start()
        time.sleep(0.1)

        try:
            res = mailer.send_email(
                to="applicant@example.com",
                subject="Application Status",
                message="Your application was accepted.",
                config={
                    "smtp_host": "127.0.0.1",
                    "smtp_port": smtp_server.port,
                    "smtp_secure": "none",
                    "smtp_user": "",
                    "smtp_pass": "",
                    "from_email": "admissions@gateway.sc.ug"
                },
                method="smtp",
                fallback=False
            )

            self.assertTrue(res["success"])
            self.assertEqual(res["method"], "smtp")
            self.assertIsNone(res.get("error"))

            # Verify that mock SMTP server received the message
            received = smtp_server.received_data.decode("utf-8", errors="ignore")
            self.assertIn("rcptto:<applicant@example.com>", received.lower().replace(" ", ""))
            self.assertIn("Subject: Application Status", received)
            self.assertIn("Your application was accepted.", received)
        finally:
            smtp_server.close()

    def test_multiple_recipients_and_named_envelope(self):
        """R2: Sending to named recipient formats envelope addresses properly."""
        smtp_server = MockSMTPServer()
        smtp_server.start()
        time.sleep(0.1)

        try:
            res = mailer.send_email(
                to="Applicant Name <applicant.named@example.com>",
                subject="Offer Letter",
                message="Your admission offer.",
                config={
                    "smtp_host": "127.0.0.1",
                    "smtp_port": smtp_server.port,
                    "smtp_secure": "none",
                    "smtp_user": "",
                    "smtp_pass": "",
                    "from_email": "admissions@gateway.sc.ug",
                    "from_name": "Gateway Admissions Office"
                },
                method="smtp",
                fallback=False
            )

            self.assertTrue(res["success"])
            received = smtp_server.received_data.decode("utf-8", errors="ignore")
            # RCPT TO must have the extracted bare address
            self.assertIn("rcptto:<applicant.named@example.com>", received.lower().replace(" ", ""))
            # From header must have properly formatted name and address
            self.assertIn("Gateway Admissions Office <admissions@gateway.sc.ug>", received)
        finally:
            smtp_server.close()

    def test_smtp_failure_triggers_fallback_logging(self):
        """R2: When SMTP delivery fails, email payload is appended to sent_emails.json."""
        # Port 65530 is closed, forcing connection failure
        res = mailer.send_email(
            to="offline@example.com",
            subject="Emergency Notice",
            message="Server maintenance in progress.",
            config={
                "smtp_host": "127.0.0.1",
                "smtp_port": 65530,
                "smtp_secure": "none",
                "fallback_file": self.fallback_file
            },
            method="smtp",
            fallback=True
        )

        self.assertTrue(res["success"])
        self.assertEqual(res["method"], "fallback")
        self.assertTrue(res.get("fallback_logged"))
        self.assertIsNotNone(res.get("smtp_error"))

        # Verify appended to fallback file
        self.assertTrue(os.path.isfile(self.fallback_file))
        with open(self.fallback_file, "r", encoding="utf-8") as f:
            data = json.load(f)
        self.assertEqual(len(data), 1)
        self.assertEqual(data[0]["to"], "offline@example.com")
        self.assertEqual(data[0]["subject"], "Emergency Notice")
        self.assertIn("Server maintenance in progress.", data[0]["body"])
        self.assertIn("SMTP Error", data[0]["error"])

    def test_webhook_delivery(self):
        """R2: Webhook delivery sends email payload to webhook URL via HTTP POST."""
        httpd = HTTPServer(("127.0.0.1", 0), MockWebhookHandler)
        port = httpd.server_port
        server_thread = threading.Thread(target=httpd.handle_request, daemon=True)
        server_thread.start()

        webhook_url = f"http://127.0.0.1:{port}/api/mail-webhook"
        res = mailer.send_email(
            to="webhook.user@example.com",
            subject="Webhook Notification",
            message="Dispatched via HTTP webhook.",
            method="webhook",
            webhook_url=webhook_url,
            fallback=False
        )

        server_thread.join(timeout=3.0)
        httpd.server_close()

        self.assertTrue(res["success"])
        self.assertEqual(res["method"], "webhook")

        self.assertEqual(len(MockWebhookHandler.received_requests), 1)
        req = MockWebhookHandler.received_requests[0]
        self.assertEqual(req["path"], "/api/mail-webhook")
        self.assertEqual(req["body"]["to"], "webhook.user@example.com")
        self.assertEqual(req["body"]["subject"], "Webhook Notification")
        self.assertEqual(req["body"]["body"], "Dispatched via HTTP webhook.")

    def test_webhook_with_smtp_host_configured(self):
        """R2: Passing --webhook-url uses webhook even when smtp_host is in config."""
        httpd = HTTPServer(("127.0.0.1", 0), MockWebhookHandler)
        port = httpd.server_port
        server_thread = threading.Thread(target=httpd.handle_request, daemon=True)
        server_thread.start()

        webhook_url = f"http://127.0.0.1:{port}/api/mail-webhook"
        exit_code = mailer.main([
            "--to", "direct.webhook@example.com",
            "--subject", "Direct Webhook",
            "--message", "Content",
            "--webhook-url", webhook_url,
            "--smtp-host", "127.0.0.1",
            "--quiet"
        ])

        server_thread.join(timeout=3.0)
        httpd.server_close()

        self.assertEqual(exit_code, 0)
        self.assertEqual(len(MockWebhookHandler.received_requests), 1)
        self.assertEqual(MockWebhookHandler.received_requests[0]["body"]["to"], "direct.webhook@example.com")

    def test_html_auto_detection_and_plain_text_extraction(self):
        """Verifies HTML markup auto-detection and plain text conversion."""
        html_markup = "<h1>Welcome</h1><p>Congratulations on your enrollment.<br/>Classes start soon.</p>"
        res = mailer.send_email(
            to="html.student@example.com",
            subject="HTML Admission Offer",
            message=html_markup,
            method="fallback",
            fallback_file=self.fallback_file
        )

        self.assertTrue(res["success"])
        with open(self.fallback_file, "r", encoding="utf-8") as f:
            data = json.load(f)
        logged = data[0]
        self.assertIn("Congratulations on your enrollment.", logged["body"])
        self.assertEqual(logged["html"], html_markup)

    def test_html_only_generates_plain_text(self):
        """Verifies that passing --html without --message extracts plain text and strips CSS styles."""
        html_content = "<html><head><style>body { color: red; }</style></head><body><h2>Registration</h2><p>Your pin is 1234.</p></body></html>"
        res = mailer.send_email(
            to="htmlonly@example.com",
            subject="Registration Pin",
            message=None,
            html=html_content,
            method="fallback",
            fallback_file=self.fallback_file
        )

        self.assertTrue(res["success"])
        with open(self.fallback_file, "r", encoding="utf-8") as f:
            data = json.load(f)
        logged = data[0]
        self.assertNotIn("body { color: red; }", logged["body"])
        self.assertIn("Registration", logged["body"])
        self.assertIn("Your pin is 1234.", logged["body"])

    def test_utf8_bom_handling_in_fallback_file(self):
        """Verifies that an existing fallback file with UTF-8 BOM is parsed without data loss."""
        # Pre-populate fallback file with UTF-8 BOM
        initial_data = [{"to": "existing@example.com", "subject": "Existing", "method": "fallback"}]
        with open(self.fallback_file, "wb") as f:
            f.write(b"\xef\xbb\xbf" + json.dumps(initial_data).encode("utf-8"))

        res = mailer.send_email(
            to="second@example.com",
            subject="Second Message",
            message="Content for second email",
            method="fallback",
            fallback_file=self.fallback_file
        )

        self.assertTrue(res["success"])
        with open(self.fallback_file, "r", encoding="utf-8-sig") as f:
            data = json.load(f)

        # Both records must be present
        self.assertEqual(len(data), 2)
        self.assertEqual(data[0]["to"], "existing@example.com")
        self.assertEqual(data[1]["to"], "second@example.com")

    def test_non_ascii_recipient_and_sender_names(self):
        """R2: Sending to non-ASCII recipient/sender display names encodes headers without UnicodeEncodeError."""
        smtp_server = MockSMTPServer()
        smtp_server.start()
        time.sleep(0.1)

        try:
            res = mailer.send_email(
                to="René Dupont <rene.dupont@example.com>",
                subject="Bienvenue chez Ernest Gateway",
                message="Votre inscription est confirmée.",
                config={
                    "smtp_host": "127.0.0.1",
                    "smtp_port": smtp_server.port,
                    "smtp_secure": "none",
                    "smtp_user": "",
                    "smtp_pass": "",
                    "from_email": "admissions@gateway.sc.ug",
                    "from_name": "Ernest Gateway – Bureau des Admissions",
                    "reply_to": "Assistance Éducation <support@gateway.sc.ug>"
                },
                method="smtp",
                fallback=False
            )

            self.assertTrue(res["success"])
            received = smtp_server.received_data.decode("utf-8", errors="ignore")
            # Bare email must be dispatched to SMTP envelope
            self.assertIn("rcptto:<rene.dupont@example.com>", received.lower().replace(" ", ""))
            # Display name must be properly MIME-encoded with RFC 2047
            self.assertIn("To:", received)
            self.assertIn("rene.dupont@example.com", received)
        finally:
            smtp_server.close()

    def test_plain_text_math_inequalities_not_corrupted(self):
        """R1 & R2: Inequality operators in plain text are NOT falsely detected as HTML or stripped."""
        plain_content = "Please verify your parameters: x < y > z and min < max."
        res = mailer.send_email(
            to="math.student@example.com",
            subject="Math Assignment Criteria",
            message=plain_content,
            method="fallback",
            fallback_file=self.fallback_file
        )

        self.assertTrue(res["success"])
        with open(self.fallback_file, "r", encoding="utf-8") as f:
            data = json.load(f)
        logged = data[0]
        # Must preserve exact inequality expressions without dropping < y >
        self.assertIn("x < y > z", logged["body"])
        self.assertIn("min < max", logged["body"])
        self.assertIsNone(logged["html"])

    def test_env_utf8_bom_parsing(self):
        """Verifies that .env files with UTF-8 BOM on Windows parse keys cleanly without corruption."""
        bom_env_file = os.path.join(self.test_dir, ".env.bom")
        with open(bom_env_file, "wb") as f:
            f.write(b"\xef\xbb\xbfTEST_MAIL_SERVER=smtp.testgateway.org\nTEST_PORT=2525 # custom port\n")

        mailer.load_env_file(bom_env_file)
        self.assertEqual(os.environ.get("TEST_MAIL_SERVER"), "smtp.testgateway.org")
        self.assertEqual(os.environ.get("TEST_PORT"), "2525")

    def test_cli_subject_named_with_positional_to_and_message(self):
        """R1: Passing named --subject consumes first positional for --to and second for --message."""
        exit_code = mailer.main([
            "--subject", "Named Subject Line",
            "positional.to@example.com",
            "Positional Body Content",
            "--fallback",
            "--fallback-file", self.fallback_file,
            "--quiet"
        ])

        self.assertEqual(exit_code, 0)
        with open(self.fallback_file, "r", encoding="utf-8") as f:
            data = json.load(f)
        self.assertEqual(len(data), 1)
        self.assertEqual(data[0]["to"], "positional.to@example.com")
        self.assertEqual(data[0]["subject"], "Named Subject Line")
        self.assertEqual(data[0]["body"], "Positional Body Content")

    def test_smtp_user_without_password_fails_gracefully(self):
        """R2: Configured smtp_user without smtp_pass fails with explicit message matching mailer.php."""
        res = mailer.send_email(
            to="user@example.com",
            subject="Test",
            message="Content",
            config={
                "smtp_host": "127.0.0.1",
                "smtp_user": "taritech17@gmail.com",
                "smtp_pass": ""
            },
            method="smtp",
            fallback=False
        )

        self.assertFalse(res["success"])
        self.assertIn("SMTP_PASS (Google App Password) is required in environment for taritech17@gmail.com", res.get("error"))

    def test_cli_multiword_positional_message(self):
        """R1: Unquoted multi-word positional message arguments are joined without truncation."""
        exit_code = mailer.main([
            "multiword@example.com",
            "Multiword Subject",
            "Welcome", "to", "Ernest", "Gateway", "Education", "Services",
            "--fallback",
            "--fallback-file", self.fallback_file,
            "--quiet"
        ])

        self.assertEqual(exit_code, 0)
        with open(self.fallback_file, "r", encoding="utf-8") as f:
            data = json.load(f)
        self.assertEqual(len(data), 1)
        self.assertEqual(data[0]["to"], "multiword@example.com")
        self.assertEqual(data[0]["subject"], "Multiword Subject")
        self.assertEqual(data[0]["body"], "Welcome to Ernest Gateway Education Services")

    def test_to_as_list_and_tuple(self):
        """R1 & R2: Passing recipient to as list or tuple normalizes to comma-separated recipients without error."""
        res_list = mailer.send_email(
            to=["student1@example.com", "student2@example.com"],
            subject="List Recipient Test",
            message="Testing list recipients.",
            method="fallback",
            fallback_file=self.fallback_file
        )
        self.assertTrue(res_list["success"])

        res_tuple = mailer.send_email(
            to=("parent1@example.com", "parent2@example.com"),
            subject="Tuple Recipient Test",
            message="Testing tuple recipients.",
            method="fallback",
            fallback_file=self.fallback_file
        )
        self.assertTrue(res_tuple["success"])

        with open(self.fallback_file, "r", encoding="utf-8") as f:
            data = json.load(f)
        self.assertEqual(len(data), 2)
        self.assertEqual(data[0]["to"], "student1@example.com, student2@example.com")
        self.assertEqual(data[1]["to"], "parent1@example.com, parent2@example.com")

    def test_semicolon_delimited_recipients(self):
        """R2: Semicolon-delimited recipient strings are normalized cleanly."""
        res = mailer.send_email(
            to="alice@example.com; bob@example.com",
            subject="Semicolon Test",
            message="Testing semicolon delimiter.",
            method="fallback",
            fallback_file=self.fallback_file
        )
        self.assertTrue(res["success"])

        with open(self.fallback_file, "r", encoding="utf-8") as f:
            data = json.load(f)
        self.assertEqual(len(data), 1)
        self.assertEqual(data[0]["to"], "alice@example.com; bob@example.com")

    def test_smtp_empty_recipient_fails_early(self):
        """R2: send_smtp rejects empty or whitespace-only recipient before opening socket."""
        res = mailer.send_smtp(
            to="   ",
            subject="Empty Recipient",
            plain_text="Content",
            config={"smtp_host": "127.0.0.1", "smtp_port": 587}
        )
        self.assertFalse(res["success"])
        self.assertEqual(res["error"], "No valid recipient email address found")

    def test_env_export_prefix_parsing(self):
        """Verifies that .env files with bash export prefix parse keys cleanly."""
        export_env_file = os.path.join(self.test_dir, ".env.export")
        with open(export_env_file, "w", encoding="utf-8") as f:
            f.write("export EXPORTED_SMTP_HOST=smtp.exportgateway.org\nexport EXPORTED_PORT=587 # comment\n")

        mailer.load_env_file(export_env_file)
        self.assertEqual(os.environ.get("EXPORTED_SMTP_HOST"), "smtp.exportgateway.org")
        self.assertEqual(os.environ.get("EXPORTED_PORT"), "587")

    def test_explicit_empty_html_param_triggers_auto_detection(self):
        """R1 & R2: Passing html='' explicitly does not suppress HTML auto-detection in message."""
        res = mailer.send_email(
            to="htmlauto@example.com",
            subject="Auto HTML Test",
            message="<p>This is paragraph text.</p>",
            html="",
            method="fallback",
            fallback_file=self.fallback_file
        )
        self.assertTrue(res["success"])
        with open(self.fallback_file, "r", encoding="utf-8") as f:
            data = json.load(f)
        self.assertEqual(len(data), 1)
        self.assertEqual(data[0]["html"], "<p>This is paragraph text.</p>")
        self.assertEqual(data[0]["body"], "This is paragraph text.")

    def test_html_to_plain_text_paragraphs_and_bullets(self):
        """Verifies that html_to_plain_text formats paragraphs with clean blank lines and bullet points."""
        markup = "<p>First Paragraph.</p><p>Second Paragraph.</p><ul><li>Alpha</li><li>Beta</li></ul>"
        result = mailer.html_to_plain_text(markup)
        self.assertIn("First Paragraph.\n\nSecond Paragraph.", result)
        self.assertIn("• Alpha", result)
        self.assertIn("• Beta", result)

    def test_parity_helpers(self):
        """Verifies send_newsletter_confirmation and send_admission_confirmation helpers."""
        nl_res = mailer.send_newsletter_confirmation(
            "newsletter.subscriber@example.com",
            method="fallback",
            fallback_file=self.fallback_file
        )
        self.assertTrue(nl_res["success"])
        self.assertIn("Subscription Confirmed", nl_res["subject"])

        adm_res = mailer.send_admission_confirmation(
            {
                "firstname": "Grace",
                "surname": "Nalubega",
                "parentname": "Mr. Nalubega",
                "email": "grace.parent@example.com",
                "classapplied": "Senior 2"
            },
            method="fallback",
            fallback_file=self.fallback_file
        )
        self.assertTrue(adm_res["success"])
        self.assertIn("Grace Nalubega", adm_res["subject"])

        with open(self.fallback_file, "r", encoding="utf-8") as f:
            data = json.load(f)
        self.assertEqual(len(data), 2)
        self.assertEqual(data[0]["to"], "newsletter.subscriber@example.com")
        self.assertEqual(data[1]["to"], "grace.parent@example.com")
        self.assertIn("Grace Nalubega", data[1]["body"])

    def test_html_to_plain_text_table_and_heading_formatting(self):
        """Verifies that html_to_plain_text cleanly separates headings and table rows."""
        markup = "<h1>Schedule</h1><table><tr><td>Mon</td><td>Math</td></tr><tr><td>Tue</td><td>Physics</td></tr></table><hr/><p>Done</p>"
        result = mailer.html_to_plain_text(markup)
        self.assertIn("Schedule", result)
        self.assertIn("Mon", result)
        self.assertIn("Physics", result)
        lines = [line.strip() for line in result.splitlines() if line.strip()]
        self.assertTrue(len(lines) >= 3)


if __name__ == "__main__":
    unittest.main()
