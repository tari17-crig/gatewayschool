#!/usr/bin/env python3
"""
Ernest Gateway Education Services - Email Dispatcher & SMTP Client

Standalone, standard-library-only email CLI script and module supporting:
1. Primary delivery via SMTP (TLS/SSL encryption, authentication).
2. Fallback logging to data/sent_emails.json when SMTP is unavailable or configured for fallback.
3. Delivery via HTTP webhook (HTTP POST with JSON payload).
4. CLI execution with parameters and inputs for recipient, subject, and message content.
"""

import argparse
from datetime import datetime, timezone
from email.header import Header
from email.mime.multipart import MIMEMultipart
from email.mime.text import MIMEText
import email.utils
import html
import json
import os
import re
import smtplib
import ssl
import sys
import time
import urllib.error
import urllib.request

HTML_TAG_PATTERN = re.compile(
    r"<\s*(?:!(?:doctype|--)|/?(?:html|head|body|p|div|span|h[1-6]|table|tr|td|th|tbody|thead|ul|ol|li|br|hr|b|i|u|strong|em|a|img|font|section|header|footer|style|script)\b)[^>]*>",
    re.IGNORECASE,
)


def get_repo_root():
    """Return the absolute path of the repository root where mailer.py resides."""
    return os.path.dirname(os.path.abspath(__file__))


def get_default_fallback_file():
    """Return the default absolute path to data/sent_emails.json."""
    return os.path.join(get_repo_root(), "data", "sent_emails.json")


def load_env_file(filepath=None):
    """
    Parse a .env file and load key-value pairs into os.environ.
    Preserves variables that are already set in os.environ.
    Supports utf-8-sig to cleanly handle Windows UTF-8 BOM without key corruption.
    """
    if filepath is None:
        filepath = os.path.join(get_repo_root(), ".env")
    if not os.path.isfile(filepath):
        return
    try:
        with open(filepath, "r", encoding="utf-8-sig") as f:
            for line in f:
                line = line.strip()
                if not line or line.startswith("#"):
                    continue
                if line.startswith("export "):
                    line = line[7:].strip()
                if "=" in line:
                    key, val = line.split("=", 1)
                    key = key.strip()
                    val = val.strip()
                    # Strip inline comments if unquoted
                    if not (val.startswith('"') or val.startswith("'")):
                        if " #" in val:
                            val = val.split(" #", 1)[0].strip()
                        elif "\t#" in val:
                            val = val.split("\t#", 1)[0].strip()
                    val = val.strip("\"'")
                    if key and key not in os.environ:
                        os.environ[key] = val
    except Exception:
        pass


def get_mail_config(overrides=None):
    """
    Returns email and SMTP configurations matching the project's mailer.php conventions.
    Environment variables take precedence over defaults.
    """
    load_env_file()

    def get_val(key, default=""):
        val = os.environ.get(key)
        return val if val is not None and val != "" else default

    port_raw = get_val("SMTP_PORT", "587")
    try:
        smtp_port = int(port_raw)
    except (ValueError, TypeError):
        smtp_port = 587

    config = {
        "mail_webhook_url": get_val("MAIL_WEBHOOK_URL", ""),
        "resend_api_key": get_val("RESEND_API_KEY", ""),
        "brevo_api_key": get_val("BREVO_API_KEY", ""),
        "smtp_host": get_val("SMTP_HOST", ""),
        "smtp_port": smtp_port,
        "smtp_secure": get_val("SMTP_SECURE", "tls").lower(),
        "smtp_user": get_val("SMTP_USER", ""),
        "smtp_pass": get_val("SMTP_PASS", ""),
        "from_email": get_val("SMTP_FROM_EMAIL", "taritech17@gmail.com"),
        "from_name": get_val("SMTP_FROM_NAME", "Ernest Gateway Education Services"),
        "reply_to": get_val("SMTP_REPLY_TO", "taritech17@gmail.com"),
        "site_url": get_val("SITE_URL", "http://localhost:8000"),
        "fallback_file": get_val("MAIL_FALLBACK_FILE", get_default_fallback_file()),
    }

    if overrides:
        for k, v in overrides.items():
            if v is not None:
                config[k] = v

    return config


def html_to_plain_text(html_content):
    """Extract plain text alternative from HTML markup."""
    if not html_content:
        return ""
    # Strip script and style blocks completely
    text = re.sub(r"(?is)<style[^>]*>.*?</style>", "", html_content)
    text = re.sub(r"(?is)<script[^>]*>.*?</script>", "", text)
    # Convert breaks, paragraphs, headings, list items, table rows, and hr to newlines
    text = re.sub(r"(?i)<br\s*/?>", "\n", text)
    text = re.sub(r"(?i)</p>", "\n\n", text)
    text = re.sub(r"(?i)</div>", "\n", text)
    text = re.sub(r"(?i)<li\b[^>]*>", "\n• ", text)
    text = re.sub(r"(?i)</li>", "\n", text)
    text = re.sub(r"(?i)</tr>", "\n", text)
    text = re.sub(r"(?i)</h[1-6]>", "\n\n", text)
    text = re.sub(r"(?i)<hr\s*/?>", "\n---\n", text)
    # Strip remaining HTML tags
    text = re.sub(r"<[^>]+>", " ", text)
    # Decode HTML entities (&amp;, &lt;, &gt;, etc.)
    text = html.unescape(text)
    # Normalize whitespace while preserving single blank lines between paragraphs
    output_lines = []
    prev_empty = False
    for line in text.splitlines():
        cleaned = line.strip()
        if cleaned:
            output_lines.append(cleaned)
            prev_empty = False
        elif not prev_empty and output_lines:
            output_lines.append("")
            prev_empty = True
    return "\n".join(output_lines).strip()


def create_email_record(to, subject, plain_text, html_content=None, from_email=None, method="fallback", success=True, error=None):
    """
    Constructs a JSON-serializable record matching the data/sent_emails.json schema
    while including the full payload for fallback auditing.
    """
    preview_src = plain_text or (html_to_plain_text(html_content) if html_content else "")
    preview = (preview_src[:200] + "...") if len(preview_src) > 200 else preview_src
    sent_at = datetime.now(timezone.utc).replace(microsecond=0).isoformat()
    clean_from = email.utils.parseaddr(from_email or "")[1] or from_email or "taritech17@gmail.com"

    return {
        "to": to,
        "subject": subject or "",
        "from": clean_from,
        "method": method,
        "success": success,
        "error": error,
        "sent_at": sent_at,
        "preview": preview,
        "body": plain_text or "",
        "message": plain_text or "",
        "html": html_content,
        "text": plain_text or "",
        "payload": {
            "to": to,
            "subject": subject or "",
            "from": clean_from,
            "body": plain_text or "",
            "html": html_content,
            "text": plain_text or "",
        },
    }


def log_sent_email(record, file_path=None):
    """
    Appends an email record in valid JSON format to data/sent_emails.json.
    Creates parent directories if necessary and performs safe atomic file writing.
    """
    if file_path is None:
        file_path = get_default_fallback_file()

    dir_path = os.path.dirname(os.path.abspath(file_path))
    if dir_path and not os.path.exists(dir_path):
        os.makedirs(dir_path, exist_ok=True)

    records = []
    if os.path.isfile(file_path):
        for attempt in range(5):
            try:
                with open(file_path, "r", encoding="utf-8-sig") as f:
                    content = f.read().strip()
                    if content:
                        parsed = json.loads(content)
                        if isinstance(parsed, list):
                            records = parsed
                        elif isinstance(parsed, dict):
                            records = [parsed]
                break
            except json.JSONDecodeError:
                # Backup corrupted/unparseable historical file to prevent unrecoverable data loss
                try:
                    bak_path = f"{file_path}.bak.{int(time.time())}"
                    with open(file_path, "rb") as src, open(bak_path, "wb") as dst:
                        dst.write(src.read())
                except Exception:
                    pass
                records = []
                break
            except Exception:
                time.sleep(0.05)

    records.append(record)

    temp_file = f"{file_path}.tmp.{os.getpid()}.{time.time_ns()}"
    written = False
    try:
        with open(temp_file, "w", encoding="utf-8") as f:
            json.dump(records, f, indent=4, ensure_ascii=False)
            f.write("\n")

        # Windows can momentarily lock target files; retry with brief exponential backoff
        for attempt in range(5):
            try:
                os.replace(temp_file, file_path)
                written = True
                break
            except Exception:
                time.sleep(0.05)

        if not written:
            with open(file_path, "w", encoding="utf-8") as f:
                json.dump(records, f, indent=4, ensure_ascii=False)
                f.write("\n")
            written = True
    finally:
        if os.path.exists(temp_file):
            try:
                os.remove(temp_file)
            except Exception:
                pass

    return written


def send_smtp(to, subject, plain_text, html_content=None, config=None):
    """
    Dispatches an email directly via standard SMTP socket.
    Returns: dict(success=bool, method='smtp', error=str|None)
    """
    if config is None:
        config = get_mail_config()

    host = config.get("smtp_host", "").strip()
    if not host:
        return {"success": False, "method": "smtp", "error": "SMTP host not configured (SMTP_HOST is empty)"}

    port = int(config.get("smtp_port", 587))
    secure = str(config.get("smtp_secure", "tls")).lower()
    user = config.get("smtp_user", "").strip()
    password = config.get("smtp_pass", "").strip()
    from_email = config.get("from_email", "taritech17@gmail.com")
    from_name = config.get("from_name", "Ernest Gateway Education Services")
    reply_to = config.get("reply_to", from_email)

    if password:
        password = password.replace(" ", "")

    if user and not password:
        return {
            "success": False,
            "method": "smtp",
            "error": f"SMTP_PASS (Google App Password) is required in environment for {user}",
        }

    if not plain_text and html_content:
        plain_text = html_to_plain_text(html_content)

    def _create_mime_part(text, subtype):
        text_str = str(text or "")
        try:
            text_str.encode("ascii")
            return MIMEText(text_str, subtype, "us-ascii")
        except UnicodeEncodeError:
            return MIMEText(text_str, subtype, "utf-8")

    if html_content:
        msg = MIMEMultipart("alternative")
        part_text = _create_mime_part(plain_text, "plain")
        part_html = _create_mime_part(html_content, "html")
        msg.attach(part_text)
        msg.attach(part_html)
    else:
        msg = _create_mime_part(plain_text, "plain")

    clean_from_name = re.sub(r"[\r\n]+", " ", str(from_name or "")).strip()
    clean_from_email = re.sub(r"[\r\n]+", "", str(from_email or "")).strip()
    clean_subject = re.sub(r"[\r\n]+", " ", str(subject or "")).strip()

    if isinstance(to, (list, tuple)):
        clean_to = ", ".join(str(a).strip() for a in to if a)
    else:
        clean_to = str(to or "").strip()
    clean_to = clean_to.replace(";", ",")
    clean_to = re.sub(r"[\r\n]+", " ", clean_to).strip()

    clean_reply_to = re.sub(r"[\r\n]+", " ", str(reply_to or "")).strip()

    try:
        clean_subject.encode("ascii")
        msg["Subject"] = clean_subject
    except UnicodeEncodeError:
        msg["Subject"] = Header(clean_subject, "utf-8")
    parsed_from_name, parsed_from_email = email.utils.parseaddr(clean_from_email)
    effective_from_name = clean_from_name or parsed_from_name
    effective_from_email = parsed_from_email or clean_from_email
    msg["From"] = email.utils.formataddr((effective_from_name, effective_from_email), charset="utf-8")

    parsed_recipients = email.utils.getaddresses([clean_to])
    if parsed_recipients:
        formatted_tos = [
            email.utils.formataddr((name, addr), charset="utf-8") if name else addr
            for name, addr in parsed_recipients if addr
        ]
        msg["To"] = ", ".join(formatted_tos)
    else:
        msg["To"] = clean_to

    if clean_reply_to:
        clean_reply_to = clean_reply_to.replace(";", ",")
        parsed_reply_tos = email.utils.getaddresses([clean_reply_to])
        if parsed_reply_tos:
            formatted_reply_tos = [
                email.utils.formataddr((name, addr), charset="utf-8") if name else addr
                for name, addr in parsed_reply_tos if addr
            ]
            msg["Reply-To"] = ", ".join(formatted_reply_tos)
        else:
            msg["Reply-To"] = clean_reply_to

    msg["Date"] = email.utils.formatdate(localtime=True)
    sender_domain = effective_from_email.split("@")[-1] if "@" in effective_from_email else "gatewayeducationservices.sc.ug"
    msg["Message-ID"] = email.utils.make_msgid(domain=sender_domain)
    msg["X-Mailer"] = "ErnestGatewayMailer/1.0"
    msg["Auto-Submitted"] = "auto-generated"

    # Extract clean envelope sender and recipient addresses for SMTP protocol
    envelope_from = effective_from_email
    envelope_recipients = [addr for _, addr in parsed_recipients if addr]
    if not envelope_recipients:
        envelope_recipients = [addr.strip() for addr in clean_to.split(",") if addr.strip()]

    if not envelope_recipients:
        return {"success": False, "method": "smtp", "error": "No valid recipient email address found"}

    timeout = 10
    server = None
    try:
        if secure == "ssl" or (secure != "none" and port == 465):
            context = ssl.create_default_context()
            server = smtplib.SMTP_SSL(host, port, timeout=timeout, context=context)
            server.ehlo()
        else:
            server = smtplib.SMTP(host, port, timeout=timeout)
            server.ehlo()
            if secure == "tls" or (secure != "none" and port == 587):
                context = ssl.create_default_context()
                server.starttls(context=context)
                server.ehlo()

        if user and password:
            server.login(user, password)

        server.sendmail(envelope_from, envelope_recipients, msg.as_string())
        try:
            server.quit()
        except Exception:
            pass
        return {"success": True, "method": "smtp", "error": None}
    except Exception as e:
        if server:
            try:
                server.close()
            except Exception:
                pass
        return {"success": False, "method": "smtp", "error": str(e)}


def send_webhook(to, subject, plain_text, html_content=None, webhook_url=None, config=None):
    """
    Sends email payload to an HTTP webhook URL via HTTP POST.
    Returns: dict(success=bool, method='webhook', error=str|None)
    """
    if config is None:
        config = get_mail_config()

    url = (webhook_url or config.get("mail_webhook_url", "")).strip()
    if not url:
        return {"success": False, "method": "webhook", "error": "Webhook URL is missing"}

    if not plain_text and html_content:
        plain_text = html_to_plain_text(html_content)

    reply_to = config.get("reply_to", config.get("from_email", "taritech17@gmail.com"))
    payload = {
        "to": to,
        "subject": subject or "",
        "html": html_content or plain_text or "",
        "text": plain_text or "",
        "body": plain_text or "",
        "from_name": config.get("from_name", "Ernest Gateway Education Services"),
        "from_email": config.get("from_email", "taritech17@gmail.com"),
        "reply_to": reply_to,
    }

    data = json.dumps(payload).encode("utf-8")
    req = urllib.request.Request(
        url,
        data=data,
        headers={
            "Content-Type": "application/json",
            "Accept": "application/json",
            "User-Agent": "Ernest-Gateway-Mailer/1.0",
        },
        method="POST",
    )

    class WebhookRedirectHandler(urllib.request.HTTPRedirectHandler):
        # Support HTTP 308 Permanent Redirect identically to 307
        http_error_308 = urllib.request.HTTPRedirectHandler.http_error_307

        def redirect_request(self, req, fp, code, msg, headers, newurl):
            # Preserve POST method and payload on redirects (e.g. Google Apps Script 302, 307, 308)
            new_req = super().redirect_request(req, fp, code, msg, headers, newurl)
            if new_req and req.data and code in (301, 302, 303, 307, 308):
                new_req.data = req.data
                for h in ("Content-Type", "Accept", "User-Agent"):
                    if req.has_header(h):
                        new_req.add_header(h, req.get_header(h))
                new_req.add_unredirected_header("Content-length", str(len(req.data)))
                new_req.get_method = lambda: "POST"
            return new_req

    opener = urllib.request.build_opener(WebhookRedirectHandler())
    try:
        with opener.open(req, timeout=10) as resp:
            status = resp.getcode()
            body_resp = resp.read().decode("utf-8", errors="replace")
            if 200 <= status < 400:
                return {"success": True, "method": "webhook", "status_code": status, "response": body_resp, "error": None}
            else:
                return {"success": False, "method": "webhook", "status_code": status, "error": f"Webhook returned HTTP {status}: {body_resp}"}
    except urllib.error.HTTPError as e:
        err_body = e.read().decode("utf-8", errors="replace")
        return {"success": False, "method": "webhook", "status_code": e.code, "error": f"HTTP {e.code}: {err_body}"}
    except Exception as e:
        return {"success": False, "method": "webhook", "error": f"Webhook connection error: {str(e)}"}


def send_email(to, subject, message, html=None, config=None, method="auto", webhook_url=None, fallback=True, fallback_file=None):
    """
    High-level email dispatch:
    - Primary: SMTP
    - Webhook: HTTP POST to configured webhook
    - Fallback: Appends payload to data/sent_emails.json when SMTP is unavailable, fails, or fallback is configured.
    """
    config = get_mail_config(config)
    if fallback_file:
        config["fallback_file"] = fallback_file

    if isinstance(to, (list, tuple)):
        to = ", ".join(str(addr).strip() for addr in to if addr)
    else:
        to = str(to or "").strip()

    if not to:
        return {"success": False, "method": "none", "to": to, "subject": subject, "error": "Recipient email is required"}

    plain_text = str(message) if message is not None else ""
    html_content = html

    # Auto-detect HTML if not explicitly supplied, using precise HTML tag matching
    is_html_tag = bool(plain_text and HTML_TAG_PATTERN.search(plain_text))
    if (not html_content) and plain_text and is_html_tag:
        html_content = plain_text
        plain_text = html_to_plain_text(html_content)
    elif not plain_text and html_content:
        plain_text = html_to_plain_text(html_content)

    from_email = config.get("from_email", "taritech17@gmail.com")
    method_normalized = (method or "auto").lower().strip()

    # 1. Mock mode
    is_mock = os.environ.get("MAILER_MOCK_MODE") in ("1", "true", "True") or method_normalized == "mock"
    if is_mock:
        record = create_email_record(to, subject, plain_text, html_content=html_content, from_email=from_email, method="mock", success=True, error=None)
        log_sent_email(record, config.get("fallback_file"))
        return {"success": True, "method": "mock", "to": to, "subject": subject, "record": record, "error": None}

    # 2. Forced Fallback mode
    is_forced_fallback = method_normalized == "fallback" or os.environ.get("MAILER_FALLBACK") in ("1", "true", "True")
    if is_forced_fallback:
        record = create_email_record(to, subject, plain_text, html_content=html_content, from_email=from_email, method="fallback", success=True, error=None)
        log_sent_email(record, config.get("fallback_file"))
        return {"success": True, "method": "fallback", "to": to, "subject": subject, "fallback_logged": True, "record": record, "error": None}

    # 3. Explicit Webhook delivery
    if method_normalized == "webhook":
        res = send_webhook(to, subject, plain_text, html_content=html_content, webhook_url=webhook_url, config=config)
        res["to"] = to
        res["subject"] = subject
        if res["success"]:
            return res
        if fallback:
            err_detail = f"Webhook failed: {res.get('error')}"
            record = create_email_record(to, subject, plain_text, html_content=html_content, from_email=from_email, method="fallback", success=True, error=err_detail)
            log_sent_email(record, config.get("fallback_file"))
            return {"success": True, "method": "fallback", "to": to, "subject": subject, "fallback_logged": True, "webhook_error": res.get("error"), "record": record, "error": None}
        return res

    # 4. Auto mode with Webhook URL explicitly passed
    if method_normalized == "auto" and (webhook_url or (config.get("mail_webhook_url") and not config.get("smtp_host"))):
        res = send_webhook(to, subject, plain_text, html_content=html_content, webhook_url=webhook_url, config=config)
        res["to"] = to
        res["subject"] = subject
        if res["success"]:
            return res
        if not config.get("smtp_host"):
            if fallback:
                err_detail = f"Webhook failed: {res.get('error')}"
                record = create_email_record(to, subject, plain_text, html_content=html_content, from_email=from_email, method="fallback", success=True, error=err_detail)
                log_sent_email(record, config.get("fallback_file"))
                return {"success": True, "method": "fallback", "to": to, "subject": subject, "fallback_logged": True, "webhook_error": res.get("error"), "record": record, "error": None}
            return res

    # 5. Primary: SMTP delivery
    if not config.get("smtp_host"):
        if fallback:
            err_msg = "SMTP server is unavailable or not configured (SMTP_HOST is empty)"
            record = create_email_record(to, subject, plain_text, html_content=html_content, from_email=from_email, method="fallback", success=True, error=err_msg)
            log_sent_email(record, config.get("fallback_file"))
            return {"success": True, "method": "fallback", "to": to, "subject": subject, "fallback_logged": True, "smtp_error": err_msg, "record": record, "error": None}
        return {"success": False, "method": "smtp", "to": to, "subject": subject, "error": "SMTP_HOST is empty"}

    smtp_res = send_smtp(to, subject, plain_text, html_content=html_content, config=config)
    smtp_res["to"] = to
    smtp_res["subject"] = subject
    if smtp_res["success"]:
        return smtp_res

    # SMTP failed: Fallback to sent_emails.json
    smtp_err = smtp_res.get("error", "SMTP delivery failed")
    if fallback:
        record = create_email_record(to, subject, plain_text, html_content=html_content, from_email=from_email, method="fallback", success=True, error=f"SMTP Error: {smtp_err}")
        log_sent_email(record, config.get("fallback_file"))
        return {"success": True, "method": "fallback", "to": to, "subject": subject, "fallback_logged": True, "smtp_error": smtp_err, "record": record, "error": None}

    return smtp_res


def send_newsletter_confirmation(recipient_email, **kwargs):
    """Parity helper: send newsletter confirmation matching mailer.php."""
    config = get_mail_config(kwargs.get("config"))
    site_url = config.get("site_url", "http://localhost:8000")
    subject = "Subscription Confirmed - Ernest Gateway Education Services Newsletter"
    plain_text = (
        f"Welcome to Ernest Gateway Education Services Newsletter!\n\n"
        f"Thank you for subscribing with {recipient_email}.\n\n"
        f"Your subscription is now confirmed. You will receive the latest updates, admissions news, and announcements.\n\n"
        f"Ernest Gateway Education Services\n"
        f"Kawuku-Bwerenga, Entebbe, Uganda\n"
        f"Phone: +256 7098 01 722 / +256 760 8679 60\n"
        f"Website: {site_url}\n"
    )
    html_content = (
        f"<div style='font-family:sans-serif;max-width:600px;margin:20px auto;padding:25px;border:1px solid #c8e6c9;border-radius:8px;'>"
        f"<h2 style='color:#1b5e20;'>Welcome to Our Newsletter Community! 🎉</h2>"
        f"<p>Thank you for subscribing to Ernest Gateway Education Services with <strong>{html.escape(str(recipient_email))}</strong>.</p>"
        f"<p>Your subscription is now confirmed!</p>"
        f"<p><a href='{html.escape(site_url)}' style='display:inline-block;padding:10px 20px;background:#2e7d32;color:#fff;text-decoration:none;border-radius:4px;'>Visit Our Website</a></p>"
        f"</div>"
    )
    return send_email(
        to=recipient_email,
        subject=subject,
        message=plain_text,
        html=html_content,
        **kwargs
    )


def send_admission_confirmation(data, **kwargs):
    """Parity helper: send admission acknowledgement email matching mailer.php."""
    student_name = f"{data.get('firstname', '')} {data.get('surname', '')}".strip()
    class_applied = data.get("classapplied", "Not specified")
    parent_name = data.get("parentname", "Parent / Guardian")
    recipient_email = (data.get("email") or "").strip()

    if not recipient_email:
        return {"success": False, "method": "none", "error": "Missing applicant email address"}

    subject = f"Admission Application Received - Ernest Gateway Education Services ({student_name})"
    plain_text = (
        f"Admission Application Received - Ernest Gateway Education Services\n\n"
        f"Dear {parent_name},\n"
        f"We have successfully received your application for {student_name} ({class_applied}).\n"
        f"Our admissions team will review your application and contact you for the next steps.\n\n"
        f"Ernest Gateway Education Services\nCampus: Kawuku-Bwerenga, Entebbe, Uganda\n"
    )
    html_content = (
        f"<div style='font-family:sans-serif;max-width:600px;margin:20px auto;padding:25px;border:1px solid #c8e6c9;border-radius:8px;'>"
        f"<h2 style='color:#1b5e20;'>Ernest Gateway Education Services</h2>"
        f"<h3>Dear {html.escape(str(parent_name))},</h3>"
        f"<p>Thank you for submitting an admission application for <strong>{html.escape(str(student_name))}</strong>.</p>"
        f"<p><strong>Class Applied:</strong> {html.escape(str(class_applied))}</p>"
        f"<p>Our admissions team will contact you for assessment and interview arrangements.</p>"
        f"</div>"
    )
    return send_email(
        to=recipient_email,
        subject=subject,
        message=plain_text,
        html=html_content,
        **kwargs
    )


def parse_arguments(argv=None):
    """Configure command-line interface arguments."""
    parser = argparse.ArgumentParser(
        description="Ernest Gateway Education Services - Standalone Email Dispatcher CLI",
        formatter_class=argparse.RawDescriptionHelpFormatter,
        epilog="""
Examples:
  python mailer.py --to student@example.com --subject "Admission" --message "Welcome"
  python mailer.py student@example.com "Admission" "Welcome"
  python mailer.py --to parent@example.com "Notice" "Welcome"
  python mailer.py --to parent@example.com --subject "Notice" --fallback
  python mailer.py --to admin@example.com --subject "Alert" --message "Hello" --method webhook --webhook-url https://example.com/hook
  echo "Body from stdin" | python mailer.py --to user@example.com --subject "Piped Subject"
        """,
    )

    # Named parameters
    parser.add_argument("--to", "-t", dest="to_opt", help="Recipient email address")
    parser.add_argument("--subject", "-s", dest="subject_opt", help="Email subject line")
    parser.add_argument("--message", "-m", "--body", "-b", dest="message_opt", help="Message body content")
    parser.add_argument("--html", dest="html_opt", help="HTML body content")

    # Positional parameters (consumed sequentially for any omitted named arguments)
    parser.add_argument("positional_args", nargs="*", default=[], help="Positional arguments: [to] [subject] [message]")

    # Delivery mechanism options
    parser.add_argument("--method", choices=["auto", "smtp", "webhook", "fallback", "mock"], default="auto", help="Delivery method (default: auto)")
    parser.add_argument("--fallback", action="store_true", default=False, help="Force fallback logging to data/sent_emails.json")
    parser.add_argument("--no-fallback", action="store_true", default=False, help="Disable fallback logging on SMTP failure")
    parser.add_argument("--webhook-url", dest="webhook_url", help="HTTP Webhook URL for webhook delivery")
    parser.add_argument("--env-file", dest="env_file", help="Path to custom .env file to load")

    # SMTP configuration overrides
    parser.add_argument("--smtp-host", help="SMTP server hostname")
    parser.add_argument("--smtp-port", type=int, help="SMTP server port (587, 465, 25)")
    parser.add_argument("--smtp-secure", choices=["tls", "ssl", "none"], help="SMTP encryption")
    parser.add_argument("--smtp-user", help="SMTP username / email")
    parser.add_argument("--smtp-pass", help="SMTP password")
    parser.add_argument("--from-email", help="Sender email address")
    parser.add_argument("--from-name", help="Sender display name")
    parser.add_argument("--reply-to", help="Reply-To email address")
    parser.add_argument("--fallback-file", help="Path to fallback JSON log file (default: data/sent_emails.json)")

    # Output options
    parser.add_argument("--json", action="store_true", help="Output result in JSON format to stdout")
    parser.add_argument("--quiet", "-q", action="store_true", help="Suppress non-error human output")

    return parser.parse_args(argv)


def main(argv=None):
    """Main CLI entrypoint."""
    args = parse_arguments(argv)

    if getattr(args, "env_file", None):
        load_env_file(args.env_file)

    pos_args = list(args.positional_args or [])

    to = args.to_opt
    if not to and pos_args:
        to = pos_args.pop(0)

    subject = args.subject_opt
    if not subject and pos_args:
        subject = pos_args.pop(0)

    message = args.message_opt
    if not message and pos_args:
        message = " ".join(pos_args)
        pos_args.clear()
    elif message and pos_args:
        message = (message + " " + " ".join(pos_args)).strip()
        pos_args.clear()

    html = args.html_opt

    if not message and not html:
        try:
            # If argv was explicitly passed in-process and stdin is not mocked StringIO, skip reading stdin
            is_stringio = getattr(sys.stdin, "__class__", None) and sys.stdin.__class__.__name__ == "StringIO"
            if not (argv is not None and not is_stringio):
                if sys.stdin is not None:
                    is_tty = False
                    try:
                        is_tty = sys.stdin.isatty()
                    except Exception:
                        is_tty = False
                    if not is_tty:
                        if is_stringio:
                            stdin_data = sys.stdin.read().strip()
                            if stdin_data:
                                message = stdin_data
                        elif sys.platform == "win32":
                            try:
                                _msvcrt = __import__("msvcrt")
                                _ctypes = __import__("ctypes")
                                _handle = _msvcrt.get_osfhandle(sys.stdin.fileno())
                                _avail = _ctypes.c_ulong()
                                if _ctypes.windll.kernel32.PeekNamedPipe(_ctypes.c_void_p(_handle), None, 0, None, _ctypes.byref(_avail), None) and _avail.value > 0:
                                    stdin_data = sys.stdin.read(_avail.value).strip()
                                    if stdin_data:
                                        message = stdin_data
                            except Exception:
                                pass
                        else:
                            try:
                                _sel = __import__("select")
                                if _sel.select([sys.stdin], [], [], 0)[0]:
                                    stdin_data = sys.stdin.read().strip()
                                    if stdin_data:
                                        message = stdin_data
                            except Exception:
                                pass
        except Exception:
            pass

    missing = []
    if not to:
        missing.append("recipient (--to)")
    if not subject:
        missing.append("subject (--subject)")
    if not message and not html:
        missing.append("message (--message/--html)")

    if missing:
        err_msg = f"Error: Missing required parameter(s): {', '.join(missing)}"
        if args.json:
            print(json.dumps({"success": False, "error": err_msg}, indent=2, default=str))
        else:
            print(err_msg, file=sys.stderr)
        return 1

    overrides = {}
    if args.smtp_host is not None:
        overrides["smtp_host"] = args.smtp_host
    if args.smtp_port is not None:
        overrides["smtp_port"] = args.smtp_port
    if args.smtp_secure is not None:
        overrides["smtp_secure"] = args.smtp_secure
    if args.smtp_user is not None:
        overrides["smtp_user"] = args.smtp_user
    if args.smtp_pass is not None:
        overrides["smtp_pass"] = args.smtp_pass
    if args.from_email is not None:
        overrides["from_email"] = args.from_email
    if args.from_name is not None:
        overrides["from_name"] = args.from_name
    if args.reply_to is not None:
        overrides["reply_to"] = args.reply_to
    if args.webhook_url is not None:
        overrides["mail_webhook_url"] = args.webhook_url
    if args.fallback_file is not None:
        overrides["fallback_file"] = args.fallback_file

    method = "fallback" if args.fallback else args.method
    if method == "auto" and args.webhook_url:
        method = "webhook"

    enable_fallback = not args.no_fallback

    result = send_email(
        to=to,
        subject=subject,
        message=message,
        html=html,
        config=overrides,
        method=method,
        webhook_url=args.webhook_url,
        fallback=enable_fallback,
        fallback_file=args.fallback_file,
    )

    if args.json:
        clean_res = dict(result)
        print(json.dumps(clean_res, indent=2, default=str))
    elif not args.quiet:
        if result["success"]:
            method_used = result.get("method", "unknown")
            if method_used == "fallback":
                fb_path = overrides.get("fallback_file") or get_default_fallback_file()
                reason = result.get("smtp_error") or result.get("webhook_error") or "fallback mode configured"
                print(f"[FALLBACK] Email payload appended to {fb_path} ({reason})")
            elif method_used == "smtp":
                print(f"[SUCCESS] Email dispatched via SMTP to {to}")
            elif method_used == "webhook":
                hook_dest = args.webhook_url or overrides.get("mail_webhook_url", "configured webhook")
                print(f"[SUCCESS] Email dispatched via Webhook to {hook_dest}")
            else:
                print(f"[SUCCESS] Email dispatched via {method_used} to {to}")
        else:
            print(f"[ERROR] Email delivery failed: {result.get('error')}", file=sys.stderr)

    return 0 if result["success"] else 1


if __name__ == "__main__":
    sys.exit(main())
