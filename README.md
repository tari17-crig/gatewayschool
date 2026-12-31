# Ernest Gateway Education Services Website 🏫

Official website for **Ernest Gateway Education Services** (Kawuku-Bwerenga, Entebbe, Uganda).

## 🚀 Features

- **Responsive Multi-Page Design**: Home, About Us, Admissions, Contact Us, Photo Gallery, and Thank-You pages.
- **Student Admission System**: Online registration form with validation and cloud database storage.
- **Inquiry & Contact Form**: Direct messaging to school administrators.
- **Newsletter Subscription**:
  - Live asynchronous AJAX signup across all page footers.
  - Automatic confirmation email dispatched directly to subscriber inboxes via Gmail SMTP.
  - Redundant backup storage in `data/` and Supabase.
- **Supabase Cloud Database**: Stores submissions in real-time with Row Level Security (RLS) policies.

---

## 🛠️ Technology Stack

- **Frontend**: HTML5, CSS3, Modern JavaScript (Vanilla ES6+), FontAwesome Icons
- **Backend**: PHP 8.x
- **Database**: Supabase (PostgreSQL REST API)
- **Email Delivery**: Pure-PHP RFC-compliant SMTP client with TLS encryption (configured for Gmail)

---

## ⚙️ Local Development Setup

1. **Clone the repository**:
   ```bash
   git clone https://github.com/tari17-crig/gatewayschool.git
   cd gatewayschool
   ```

2. **Configure Environment Variables**:
   Copy the example environment file and fill in your credentials:
   ```bash
   cp .env.example .env
   ```
   Add your Supabase URL/Key and Gmail App Password:
   ```ini
   SUPABASE_URL=https://qtvmyjgmgmizeglrunjn.supabase.co
   SUPABASE_KEY=your_supabase_key

   SMTP_HOST=smtp.gmail.com
   SMTP_PORT=587
   SMTP_SECURE=tls
   SMTP_USER=taritech17@gmail.com
   SMTP_PASS=your_google_app_password
   ```

3. **Start the local PHP server**:
   ```bash
   php -S localhost:8000
   ```

4. **Open in browser**:
   Visit [http://localhost:8000](http://localhost:8000)

---

## 🔐 Administrative Management Portal

The website includes a dedicated, secure Admin Panel for school administrators to manage website information and view submissions in real time.

- **Admin URL**: `http://localhost:8000/admin/` (or `yourdomain.com/admin/`)
- **Default Username**: `admin`
- **Default Password**: `GatewayAdmin2026!` *(change in Security & Account Settings)*

### Admin Capabilities:
- **General & Contact Settings**: Update phone numbers, emails, school motto, campus address, operating hours, and social media links.
- **Top Announcement Bar**: Enable or disable an active alert banner on the homepage.
- **Hero Slider**: Manage slide headlines, subtitles, call-to-action buttons, and background images.
- **About Us & Story**: Update school history, vision, mission, and key achievement statistics.
- **Staff & Leadership**: Add, edit, or remove administrators (Headmaster, Deputy Headmaster, Director of Studies) with photo uploads.
- **Services & Facilities**: Update academic programs, library, transportation, sports, and cultural facilities.
- **Testimonials**: Add and curate parent and student quotes with star ratings.
- **Submissions Management**:
  - View and filter **Student Admissions** (with detail view, status workflow, and CSV export).
  - View and reply to **Contact Form Inquiries**.
  - Monitor and export **Newsletter Subscribers**.

---

## 🚢 Production Deployment & Containerization

The portal is fully containerized and configured for automated continuous deployment to [Render](https://render.com) with GitHub Actions CI:

- **Deployment Blueprint**: [`render.yaml`](file:///C:/Users/TALEMWA%20RICHARD/Desktop/mftp_zip_2025_07_16_16_36_20/Gateway/render.yaml)
- **Container Definition**: [`Dockerfile`](file:///C:/Users/TALEMWA%20RICHARD/Desktop/mftp_zip_2025_07_16_16_36_20/Gateway/Dockerfile) (PHP 8.2 + Apache, dynamic port binding `${PORT:-80}`, mod_rewrite)
- **Continuous Integration**: [`.github/workflows/ci.yml`](file:///C:/Users/TALEMWA%20RICHARD/Desktop/mftp_zip_2025_07_16_16_36_20/Gateway/.github/workflows/ci.yml)
- **Health Check Probe**: [`health.php`](file:///C:/Users/TALEMWA%20RICHARD/Desktop/mftp_zip_2025_07_16_16_36_20/Gateway/health.php)
- **Complete Operations Guide**: [`DEPLOYMENT.md`](file:///C:/Users/TALEMWA%20RICHARD/Desktop/mftp_zip_2025_07_16_16_36_20/Gateway/DEPLOYMENT.md) (Custom domain setup, DNS records, SSL/TLS certificates, and environment variable checklist)

```bash
# Run automated tests before deploying
php test_runner.php
```

---

## 📄 License & Attribution

Copyright &copy; 2026 Ernest Gateway Education Services. All rights reserved.
