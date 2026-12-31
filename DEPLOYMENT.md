# Ernest Gateway Education Services - Production Deployment & Operations Guide

This guide details the production deployment, container architecture, custom domain configuration, SSL/TLS certificate management, cloud transactional email architecture, and CI/CD pipelines for the **Ernest Gateway Education Services** web portal.

---

## 1. Architecture Overview

- **Runtime**: PHP 8.2 with Apache Web Server running in a Docker container.
- **Hosting Platform**: [Render](https://render.com) Web Service (`render.yaml` infrastructure-as-code blueprint).
- **Database / Backend**: Supabase REST API (PostgREST) with TLS peer and host verification.
- **Transactional Mailer**: Multi-provider email system (Google Workspace / Gmail SMTP with port 443 fallback options: Google Apps Script Webhook, Resend API, Brevo API).
- **Health Monitoring**: Dedicated zero-dependency health probe endpoint at `/health.php`.
- **CI/CD**: GitHub Actions automated pipeline executing syntax linting across the codebase, 4-tier integration test harness, and container build/health verification.

---

## 2. Container Configuration (`Dockerfile`, `docker-entrypoint.sh`, `.dockerignore`)

### 2.1 Production Container Features
The containerized environment is defined in `Dockerfile`:
1. **Base Image**: `php:8.2-apache` with `curl`, `mbstring`, `opcache`, and `fileinfo` PHP extensions enabled.
2. **Apache Modules**: `mod_rewrite` and `mod_headers` enabled.
3. **AllowOverride All**: Configured in `/etc/apache2/apache2.conf` and `/etc/apache2/conf-available/allow-override.conf` so root and subdirectory `.htaccess` rules (URL routing, access restrictions on `data/`, HTTP headers) are strictly enforced.
4. **Security Hardening**:
   - `ServerTokens Prod` and `ServerSignature Off` suppress Apache version and OS disclosures.
   - `expose_php = Off` suppresses the `X-Powered-By: PHP/8.2.x` response header.
   - `display_errors = Off` and `log_errors = On` redirect runtime PHP errors to `/dev/stderr`.
   - File upload limits configured to `upload_max_filesize = 10M` and `post_max_size = 12M`.
   - Apache runs under the unprivileged `www-data` system account.
5. **Dynamic Port Binding (`docker-entrypoint.sh`)**:
   Render dynamically assigns an arbitrary listening port via the `$PORT` environment variable (typically `10000`). The container entrypoint script:
   - Updates `/etc/apache2/ports.conf` to `Listen ${PORT:-80}`.
   - Updates `/etc/apache2/sites-available/000-default.conf` to `<VirtualHost *:${PORT:-80}>`.
   - Configures `ServerName localhost` to prevent FQDN warning notices.
   - Ensures `data/` and `assets/images/uploads/` runtime storage directories exist with `chown -R www-data:www-data` and `chmod -R 775`.
   - Executes `apache2-foreground` as PID 1 to ensure proper Linux signal handling (SIGTERM/SIGINT).
6. **Container Health Probe**:
   Docker healthcheck continuously probes `http://localhost:${PORT:-80}/health.php` every 30 seconds.

### 2.2 Container Build Exclusions (`.dockerignore`)
Sensitive, temporary, and development-only artifacts are excluded from the Docker build context:
- Version control metadata: `.git`, `.gitignore`
- Local credentials: `.env`, `.env*.local`
- Testing and CI files: `.github/`, `tests/`, `test_runner.php`, `test_mail.php`
- Metadata: `.agents/`, `.gemini/`
- Documentation and container configs: `*.md`, `Dockerfile`, `docker-compose.yml`, `render.yaml`
- Runtime caches and logs: `*.log`, `data/sent_emails.json`

---

## 3. Render Blueprint Deployment (`render.yaml`)

The entire cloud infrastructure is defined as code in [`render.yaml`](render.yaml).

### Step-by-Step Deployment:
1. Log in to the [Render Dashboard](https://dashboard.render.com).
2. Click **New +** in the upper navigation bar and choose **Blueprint**.
3. Connect your Git repository hosting the Ernest Gateway Education Services codebase.
4. Render detects `render.yaml` and provisions the `gatewayeduschool` Web Service.
5. Navigate to the service's **Environment** tab to configure the secret environment variables flagged with `sync: false` (see Section 6).
6. Click **Apply Changes**. Render will trigger the initial Docker build and deploy the container.

---

## 4. Custom Domain & DNS Configuration

Render terminates TLS at its global Anycast edge network. You can connect both your apex domain (`gatewayeduschool.com` / `gatewayeducationservices.sc.ug`) and `www` subdomain.

### Step 1: Add Custom Domain in Render Dashboard
1. Open the **gatewayeduschool** Web Service in the Render Dashboard.
2. Select **Settings** from the left-hand menu.
3. Scroll down to the **Custom Domains** section.
4. Click **Add Custom Domain** and enter:
   - Apex domain: `gatewayeduschool.com`
   - Subdomain: `www.gatewayeduschool.com`

### Step 2: Configure DNS Records at Domain Registrar / DNS Host
Add the corresponding DNS records in your DNS management console (Cloudflare, Namecheap, GoDaddy, Route 53, etc.):

| Record Type | Host / Name | Target / Destination | TTL | Purpose |
| :--- | :--- | :--- | :--- | :--- |
| **CNAME** | `www` | `gatewayeduschool.onrender.com` | Auto / 300 | Routes `www` subdomain to Render edge proxy |
| **ANAME / ALIAS** | `@` (apex) | `gatewayeduschool.onrender.com` | Auto / 300 | Routes apex domain (if DNS provider supports ALIAS or CNAME flattening) |
| **A** | `@` (apex) | `216.24.57.1` | Auto / 300 | Direct Anycast A record fallback if provider lacks ALIAS support |

> [!NOTE]
> If using Cloudflare DNS, set the Proxy status to **DNS only** (gray cloud) during initial verification and SSL certificate issuance. Cloudflare proxying (orange cloud) can be re-enabled after Render verifies the domain.

### Step 3: Domain Redirection (Apex to WWW or WWW to Apex)
In the Render Dashboard under **Custom Domains**, select the primary domain and enable automatic redirect:
- Redirect `gatewayeduschool.com` to `www.gatewayeduschool.com` (recommended), or vice versa.
- The project `.htaccess` also enforces canonical HTTPS routing:
  ```apache
  <IfModule mod_rewrite.c>
      RewriteEngine On
      RewriteCond %{HTTP:X-Forwarded-Proto} !https [NC]
      RewriteCond %{HTTPS} off
      RewriteRule ^(.*)$ https://%{HTTP_HOST}%{REQUEST_URI} [L,R=301]
  </IfModule>
  ```

---

## 5. Automated SSL / TLS Management

Render provides end-to-end HTTPS management:
1. **Automated Issuance**: Certificates are issued automatically via **Let's Encrypt** once DNS records point to Render.
2. **Zero-Downtime Auto-Renewal**: Certificates are renewed automatically 30 days prior to expiration with zero downtime.
3. **HTTPS Enforcement**: In the Render Dashboard under **Settings**, ensure **Force HTTPS** is toggled **ON**.
4. **HSTS (HTTP Strict Transport Security)**:
   The application sends security headers including `Strict-Transport-Security: max-age=31536000; includeSubDomains` to ensure modern browsers always connect via encrypted HTTPS.

---

## 6. Cloud Container Email Delivery Architecture

### Why Traditional SMTP Often Fails on Free/Starter Cloud Containers
Most cloud container providers (including Render Free tier, AWS EC2 default, DigitalOcean, and GCP) restrict or block direct outbound traffic on TCP ports **25**, **465**, and **587** to prevent spam abuse. Attempting direct socket connections to `smtp.gmail.com:587` in such environments can lead to socket connection timeouts (`Connection timed out (110)`).

### Multi-Provider Architecture in `mailer.php`
To ensure uninterrupted transactional email delivery, `mailer.php` supports port 443 (HTTPS) alternatives with automatic failover priority:

1. **Google Apps Script Webhook (`MAIL_WEBHOOK_URL`) — Recommended for Render**:
   - Operates over standard HTTPS port **443** (never blocked).
   - Relays emails through your authorized Gmail account via a Google Apps Script Web App.
   - Zero additional monthly costs; bypasses all outbound socket blocks.
2. **Resend REST API (`RESEND_API_KEY`)**:
   - Outbound REST API calls over HTTPS port **443**.
   - Requires setting `RESEND_API_KEY`.
3. **Brevo REST API (`BREVO_API_KEY`)**:
   - Outbound REST API calls over HTTPS port **443**.
   - Requires setting `BREVO_API_KEY`.
4. **Direct SMTP Socket (`SMTP_HOST`, `SMTP_PORT`, `SMTP_PASS`)**:
   - Standard TLS/SSL socket connection, functional on local development, dedicated VMs, or Render paid plans where outbound SMTP ports are unlocked.

---

## 7. Email Inbox Deliverability & Anti-Spam Compliance (Gmail, Yahoo, Outlook 2024+)

Under the 2024+ sender guidelines enforced by Google, Yahoo, and Microsoft, emails without proper domain authentication or matching headers are automatically routed to **Spam** or rejected (Error 550).

### Key Rules to Guarantee Primary Inbox Delivery

#### 1. Sender Authentication (SPF, DKIM, DMARC)
- **If sending from Gmail / Google Workspace (`taritech17@gmail.com`)**:
  - The `SMTP_FROM_EMAIL` **must** match your authenticated Google account (`taritech17@gmail.com`).
  - Google automatically cryptographically signs every outgoing email with Google's DKIM key (`d=gmail.com`) and passes SPF checks.
  - *Never* spoof a different domain in `SMTP_FROM_EMAIL` without adding it as a verified alias in your Google account settings, otherwise Gmail marks it as unauthenticated spam.
- **If sending from a Custom Domain (e.g., `info@gatewayeducationservices.sc.ug`)**:
  Add the following DNS TXT records to your domain's DNS manager (Cloudflare, cPanel, Namecheap, etc.):

  | Type | Host / Name | Value / Content | Description |
  | :--- | :--- | :--- | :--- |
  | **TXT** (SPF) | `@` (apex) | `v=spf1 include:_spf.google.com ~all` | Authorizes Google mail servers to send for your domain (replace with your provider's SPF if using Brevo/Resend). |
  | **TXT** (DMARC) | `_dmarc` | `v=DMARC1; p=none; sp=none; rua=mailto:dmarc-reports@gatewayeducationservices.sc.ug` | Proves domain ownership and prevents unauthorized spoofing. |
  | **CNAME / TXT** (DKIM) | Provider specific | *Generated by your email provider* | Cryptographic signature proving emails weren't altered in transit. |

#### 2. Code-Level Anti-Spam Headers (Built into `mailer.php` & `mailer.py`)
- **Domain-Aligned `Message-ID`**: Generates a unique RFC 5322 identifier (`<{uuid}.{time}@{sender_domain}>`). Filters penalize missing or localhost `Message-ID` headers.
- **`Auto-Submitted: auto-generated`**: Identifies transactional notices (application receipts, inquiry confirmations) to prevent bounce loops and spam flags.
- **Clean `X-Mailer`**: Replaced standard PHP signature with `ErnestGatewayMailer/1.0` to avoid automated spam rule penalties.
- **Multipart/Alternative Structure**: Both plain text and HTML versions are dispatched simultaneously, ensuring spam filter parsers can verify matching content.

#### 3. How to Test Your Deliverability Score
1. Go to [mail-tester.com](https://www.mail-tester.com).
2. Copy the temporary test email address provided on the page.
3. Open `http://localhost:8000/test_mail.php` (or your production deployment URL) and send a test email to that address.
4. Refresh Mail-Tester: aim for a **9/10 or 10/10 score**. It will highlight any missing DNS records or formatting issues.

---

## 8. Production Environment Variables Reference

Below is the complete matrix of all **17** environment variables used across the application:

| # | Environment Variable | Required | Blueprint / Default | Sensitivity | Source & Purpose |
| :-: | :--- | :---: | :--- | :---: | :--- |
| 1 | `SUPABASE_URL` | **Yes** | `https://qtvmyjgmgmizeglrunjn.supabase.co` | Public | Supabase project REST API endpoint for database operations. |
| 2 | `SUPABASE_KEY` | **Yes** | *None (`sync: false`)* | 🚨 **SECRET** | Supabase anonymous/publishable API key. Set in Render Dashboard. |
| 3 | `SUPABASE_SERVICE_ROLE_KEY` | No | *None (`sync: false`)* | 🚨 **SECRET** | Supabase backend service role key (bypasses RLS for admin operations). |
| 4 | `PORT` | Auto | `10000` (Render injected) | Config | Container web server port. Bound dynamically by `docker-entrypoint.sh`. |
| 5 | `SITE_URL` | Recommended | `https://gatewayeduschool.onrender.com` | Public | Canonical URL used in email notification links and redirects. |
| 6 | `SMTP_HOST` | Optional | `smtp.gmail.com` | Config | SMTP mail server hostname. |
| 7 | `SMTP_PORT` | Optional | `587` | Config | Outgoing SMTP port (`587` for TLS / `465` for SSL). |
| 8 | `SMTP_SECURE` | Optional | `tls` | Config | Socket transport encryption (`tls` or `ssl`). |
| 9 | `SMTP_USER` | Optional | `taritech17@gmail.com` | Config | Authenticated username for SMTP transport. |
| 10 | `SMTP_PASS` | Optional | *None (`sync: false`)* | 🚨 **SECRET** | 16-character Google App Password. Set in Render Dashboard. |
| 11 | `SMTP_FROM_EMAIL` | Optional | `taritech17@gmail.com` | Config | Outgoing sender email address displayed on sent emails. |
| 12 | `SMTP_FROM_NAME` | Optional | `Ernest Gateway Education Services` | Config | Outgoing sender display name. |
| 13 | `SMTP_REPLY_TO` | Optional | `taritech17@gmail.com` | Config | Reply-To address on outgoing correspondence. |
| 14 | `ADMIN_EMAIL` | Optional | `taritech17@gmail.com` | Config | Inbox that receives admission alerts and contact inquiry notifications. |
| 15 | `MAIL_WEBHOOK_URL` | Recommended | *None (`sync: false`)* | 🚨 **SECRET** | HTTPS Webhook URL (Google Apps Script) for cloud container email relay. |
| 16 | `RESEND_API_KEY` | Optional | *None (`sync: false`)* | 🚨 **SECRET** | API key for Resend email service over port 443. |
| 17 | `BREVO_API_KEY` | Optional | *None (`sync: false`)* | 🚨 **SECRET** | API key for Brevo (Sendinblue) email service over port 443. |

> [!IMPORTANT]
> **Ephemeral Storage Notice**: Render web service containers run on an ephemeral filesystem. Files saved to `data/` or `assets/images/uploads/` will reset when a new container is deployed or restarted. For permanent photo and backup storage in production, Supabase Storage buckets or an attached Render Persistent Disk is recommended.

---

## 8. Continuous Integration Pipeline (`.github/workflows/ci.yml`)

The repository includes an automated GitHub Actions CI workflow triggered on every push and pull request to `main` and `master`:

1. **Job: `lint-and-test`**:
   - Environment: `ubuntu-latest` with PHP `8.2`.
   - Extensions: `curl`, `json`, `mbstring`, `openssl`, `fileinfo`.
   - Preparation: Copies `.env.example` to `.env` and prepares storage directories (`data/`, `assets/images/uploads/`).
   - PHP Syntax Linting: Runs `php -l` across every PHP file in the repository (excluding `.agents/` and `vendor/`).
   - Test Harness: Executes `php test_runner.php` and requires all 36 tests to pass with exit code 0.
2. **Job: `docker-build-validation`**:
   - Builds the production Docker container from `Dockerfile`.
   - Runs the container with `-e PORT=10000 -p 10000:10000`.
   - Verifies the health check endpoint `/health.php` returns HTTP 200.

---

## 9. Verification & Local Testing Commands

Before pushing changes to production, perform local verification:

```bash
# 1. Run PHP syntax linting across all codebase files
find . -type f -name "*.php" -not -path "./.git/*" -not -path "./.agents/*" -exec php -l {} +

# 2. Run the automated 4-tier integration test suite (must pass 36/36)
php test_runner.php

# 3. Test the container health check probe
php health.php

# 4. Optional: Build and run Docker container locally
docker build -t gatewayeduschool:local .
docker run -d --name gateway-local -p 10000:10000 -e PORT=10000 gatewayeduschool:local
curl -i http://localhost:10000/health.php
docker stop gateway-local && docker rm gateway-local
```
