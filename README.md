# WERP Online Journals Platform (OJS)

Technical documentation, environment inventory, customisation notes, and proposed production architecture for the **WERP Limited** online academic publishing platform powered by **Open Journal Systems (OJS)**, prepared for the WERP Limited Web Development Internship Technical Assessment.

---

## Project Overview & Purpose

WERP Limited requires a web-based scholarly publishing platform capable of hosting peer-reviewed academic journals, managing end-to-end editorial workflows, supporting reviewer evaluations, and publishing open-access research articles.

This repository documents the **local OJS development instance** verified on the workstation, records the exact software stack and configuration currently in place, and provides architectural and operational plans for deploying and maintaining `online.werplimited.com` in production.

> [!IMPORTANT]
> **Implementation Status Distinction**
> - **Implemented (Local Development):** OJS `3.5.0.6` installed locally under Laragon (Windows), hosting two configured journals (`werp-jsdai` and `werp-jedai`), local SMTP capture via Mailpit, and UI-configured Default Theme styling on Journal 1.
> - **Proposed / Documented Recommendations:** Production & staging server architecture for `online.werplimited.com`, HTTPS/Let's Encrypt, automated off-site backups, RPO/RTO targets, and security upgrade procedures.
> - **Pending Work:** Custom child theme / CSS branding, journal logos and header images, styling for Journal 2 (`werp-jedai`), published issues, public SMTP relay, CAPTCHA activation, and live server deployment.

---

## Verified Software Versions & Environment

All versions below were verified directly against the installed application files, database metadata, and local runtime binaries:

| Component | Verified Version / Details | Verification Method |
| --- | --- | --- |
| **OJS (Open Journal Systems)** | `3.5.0.6` (tag `3_5_0-6`, release date `2026-10-31`) | `dbscripts/xml/version.xml` & `versions` DB table (`core / ojs2`) |
| **PHP** | `8.3.37` (`cli`, ZTS Visual C++ 2019 x64, Zend Engine `v4.3.37`) | `php.exe -v` |
| **Database** | MySQL Community Server `8.4.3` (`Win64` on `x86_64`) | `mysql.exe --version` (`mysqld` active) |
| **Web Server (Active)** | Apache HTTP Server `2.4.71` (`Win64`, Apache Lounge VS18) | `httpd.exe -v` (`httpd` processes active) |
| **Web Server (Bundled, Inactive)** | Nginx `1.30.7` (present in Laragon, not running/configured) | `nginx.exe -v` |
| **Operating System** | Microsoft Windows (`Version 10.0.26200.9974` / `Win32NT 10.0.26200.0`) | `cmd /c ver` & `[System.Environment]::OSVersion` |
| **Local Stack** | Laragon (`C:\laragon`) | Directory & `laragon.ini` inspection |
| **Local Email Catcher (Active)** | Mailpit (`127.0.0.1:1025`) | Active `mailpit` process & `[email]` in `config.inc.php` |
| **Git** | `2.50.1.windows.1` | `git --version` |
| **MariaDB** | Not installed | Verified MySQL 8.4.3 is used instead |
| **Production / Staging Servers** | Not implemented (local workstation only) | No remote/production deployment verified |

---

## Technology Stack

- **Application:** PKP Open Journal Systems (`ojs2` `3.5.0.6`), PHP-based MVC/Smarty/Vue web application
- **Backend Runtime:** PHP `8.3.37`
- **Database:** MySQL `8.4.3` (`mysqli` driver, `utf8` connection charset)
- **Web Server:** Apache `2.4.71` with `AllowOverride All` (virtual host `ojs.test` configured by Laragon; `base_url` configured as `http://localhost/ojs`)
- **Email Testing:** Mailpit local SMTP server on `127.0.0.1:1025`
- **Task & Queue Processing:** Database-backed OJS job runner (`default_connection = "database"`) and built-in `task_runner` enabled in `config.inc.php`

---

## Repository Structure

```text
werp-online-ojs/
│
├── README.md                                  # Project overview, verified inventory, and setup guide
├── .gitignore                                 # Excludes secrets, DB dumps, uploads, logs, cache, and IDE files
├── config.example.inc.php                     # Safe sanitised example OJS configuration with dummy values
│
├── screenshots/
│   └── README.md                              # Checklist of screenshots to capture and add manually
│
├── documentation/
│   ├── system-architecture.md                 # Task 4: Proposed architecture for online.werplimited.com + DR scenario
│   ├── backup-and-disaster-recovery.md        # Proposed backup policy, retention, and restoration runbook
│   ├── security-upgrade-strategy.md           # Task 5: Concise (<300 words) critical security upgrade strategy
│   └── customisation-notes.md                 # Task 3: Verified vs pending OJS UI/theme customisations
│
└── customisations/
    └── README.md                              # Guide for safe theme/CSS customisation storage (currently none on disk)
```

> [!NOTE]
> Core OJS application files (`C:\laragon\www\ojs`), uploaded manuscript files (`C:\laragon\ojs-files`), database dumps, and `config.inc.php` are intentionally excluded from this repository.

---

## OJS Setup & Installation Requirements

To run OJS `3.5.0.6` cleanly (matching official PKP OJS 3.5 requirements and the verified local stack):

- **PHP:** PHP 8.2+ (verified working locally on PHP `8.3.37`) with extensions including `mysqli`, `mbstring`, `xml`, `intl`, `curl`, `zip`, `gd`, `fileinfo`, and `openssl`.
- **Database:** MySQL 8.0+ (verified on MySQL `8.4.3`) or MariaDB 10.4+ / PostgreSQL.
- **Web Server:** Apache 2.4+ (`mod_rewrite` enabled) or Nginx + PHP-FPM.
- **Filesystem Layout:**
  - Web application root (e.g., `C:\laragon\www\ojs` locally or `/var/www/ojs` on Linux).
  - Private submission storage (`files_dir`, e.g., `C:/laragon/ojs-files` locally or `/var/ojs-files` on Linux) located **outside** the web root so unpublished manuscripts cannot be downloaded directly via URL.
  - Public assets directory (`public_files_dir = public`).

---

## Environment Configuration (Safe Example)

A sanitised configuration template is provided in [config.example.inc.php](./config.example.inc.php) using dummy values. Key configuration practices verified locally and recommended for production:

1. **Private `files_dir`:** Locally set to `C:/laragon/ojs-files` outside `C:\laragon\www\ojs`. In production, keep `/var/ojs-files` outside `/var/www/`.
2. **Host Restriction:** `allowed_hosts` is configured (`["localhost"]` locally; must be `["online.werplimited.com"]` in production) to mitigate Host header injection.
3. **Database Credentials:** Locally uses Laragon default `root` on `localhost` (`name = ojs`). Production **must** use a dedicated least-privilege database user with a strong password stored only in `config.inc.php` (never committed to Git).
4. **HTTPS Enforcement:** Currently `force_ssl = Off` and `force_login_ssl = Off` on local HTTP (`http://localhost/ojs`). Production **must** set both to `On` with `base_url = "https://online.werplimited.com"`.
5. **SMTP Email:** Currently routes to local Mailpit (`127.0.0.1:1025`) with `require_validation = Off`. Production **must** use an authenticated TLS SMTP relay (`smtp_port = 587`, `smtp_auth = tls`) and `require_validation = On`.
6. **Debug Settings:** `show_stacktrace`, `display_errors`, `deprecation_warnings`, and `log_web_service_info` are all `Off`.

---

## Journal Configuration & User Roles

### Verified Journals Configured

Inspection of the `journals` and `journal_settings` tables confirmed **two active journals** hosted within this single OJS multi-journal installation:

| Journal ID | Verified Name | Acronym | URL Path | Status | Section(s) | Submissions / Issues |
| --- | --- | --- | --- | --- | --- | --- |
| `1` | **WERP Journal of Statistics, Data Science and AI** | `WERP-JSDAI` | `werp-jsdai` | Enabled (`en`, `IN`) | `Articles` | `1` submission (Stage 5: Production, Queued); `0` published issues |
| `2` | **WERP Journal of Education, Digital Learning and Artificial Intelligence** | `WERP-JEDAI` | `werp-jedai` | Enabled (`en`, `IN`) | `Articles` | `0` submissions; `0` published issues |

### Configured User Roles (`user_groups`)

Both journals are configured with the standard OJS editorial and publishing role hierarchy:

- **Management & Editorial:** `Journal manager`, `Journal editor`, `Production editor`, `Section editor`, `Guest editor`
- **Peer Review:** `Reviewer`
- **Production & Support:** `Copyeditor`, `Designer`, `Funding coordinator`, `Indexer`, `Layout Editor`, `Marketing and sales coordinator`, `Proofreader`, `Editorial Board Member`
- **Contributors & Audience:** `Author`, `Translator`, `Reader`, `Subscription Manager`

---

## Editorial Workflow

OJS enforces a structured, auditable publishing pipeline across four core stages:

```text
Author ──▶ Editor / Section Editor ──▶ Reviewer ──▶ Editorial Decision ──▶ Copyediting & Production ──▶ Publication
```

1. **Submission (Author):** An author uploads manuscript files, enters article metadata, confirms submission requirements, and receives an automated submission acknowledgement.
2. **Initial Screening & Assignment (Editor / Section Editor):** The Journal Editor or Section Editor reviews scope and completeness, then either desk-rejects or sends the submission to **Review** and assigns independent reviewers.
3. **Peer Review (Reviewer):** Assigned reviewers accept or decline the invitation, inspect anonymised manuscript files (default review mode `2` — anonymous reviewer/author configuration verified in `journal_settings`), submit review comments, and select a recommendation.
4. **Editorial Decision (Editor / Section Editor):** Based on reviewer feedback, the editor issues a decision: *Accept Submission*, *Revisions Required*, *Resubmit for Review*, or *Decline Submission*.
5. **Copyediting & Production (Pending Full Issue Publication):** Accepted manuscripts move to Copyediting and Production for galley generation (PDF/HTML/JATS) and issue scheduling. *(Note: Journal 1 currently contains 1 test/in-progress submission at Production stage `5`, and `0` published issues.)*

---

## Actual Customisations vs Pending Work

### Actually Implemented (Verified)

- **Multi-journal setup:** Two journals (`werp-jsdai` and `werp-jedai`) configured with names, acronyms, descriptions, policies, submission checklists, and DOI creation enabled (`enableDois = 1` at `copyEditCreationTime`).
- **Default Theme configuration on Journal 1 (`werp-jsdai`):**
  - Active theme: `default` (`DefaultThemePlugin`)
  - Accent colour (`baseColour`): `#168C8C`
  - Typography (`typography`): `notoSerif_notoSans`
  - `showDescriptionInJournalIndex`: `false`
  - `useHomepageImageAsHeader`: `false`
  - `displayStats`: `none`
- **Plugin enablement:** Selected metadata, galley viewer, and sidebar block plugins enabled across both journals (see below).
- **Local email testing:** OJS configured to send all workflow emails via Mailpit (`127.0.0.1:1025`).

### Pending / Not Yet Implemented

- **Journal 2 (`werp-jedai`) visual styling:** Uses `default` theme with no `baseColour` or `typography` overrides stored yet.
- **Branding assets & custom CSS:** No logos, header banners, homepage images, thumbnails, or custom CSS stylesheets exist in `public/` or `customisations/`.
- **Custom child theme:** No child theme has been built yet; future template/CSS overrides should use an OJS child theme rather than core edits.
- **Published issues & DOI registration:** `0` issues published; `registrationAgency` is not yet configured.
- **Public security & anti-spam:** HTTPS (`force_ssl`), CAPTCHA (`recaptcha`/`altcha`), dedicated least-privilege DB user, and `require_validation = On` remain pending for staging/production.

---

## Themes & Plugins Identified

### Themes (`plugins/themes/`)

- **`default` (`DefaultThemePlugin` v1.0.0.0):** Installed and enabled at site level and for both journals. No other themes are installed.

### Enabled Plugins (Verified in `plugin_settings` for Journals 1 & 2)

- **Blocks:** `information` (`1.0.0.0`), `languageToggle` (`1.0.0.0`), `subscription` (`1.1.0.0`) *(Note: `developedBy` is explicitly disabled `enabled = 0`)*
- **Metadata & Indexing:** `dublinCoreMeta` (`1.0.0.0`), `googleScholar` (`1.1.0.0`)
- **Article Galleys & Feeds:** `htmlArticleGalley` (`1.0.0.0`), `jatsTemplate` (`1.0.8.0`), `lensGalley` (`1.0.1.0`), `pdfJsViewer` (`1.0.1.0`), `webFeed` (`1.0.0.0` — homepage, 30 recent items)
- **Authoring & Tracking:** `tinymce` (`1.0.0.0`), `usageEvent` (`1.0.0.0` site-wide)

### Installed Bundled Plugins (Present on Disk, Not Explicitly Enabled in `plugin_settings`)

- **Blocks:** `browse`, `makeSubmission`
- **Generic:** `announcementFeed`, `citationStyleLanguage`, `credit`, `crossref`, `customBlockManager`, `datacite`, `driver`, `googleAnalytics`, `pflPlugin`, `recommendByAuthor`, `recommendBySimilarity`, `staticPages`
- **Import/Export:** `doaj`, `native`, `pubmed`, `users`
- **OAI Metadata Formats:** `dc`, `marc`, `marcxml`, `oaiJats`, `rfc1807`
- **Payment / PubIDs / Reports:** `manual`, `paypal`, `urn`, `articles`, `counterReport`, `reviewReport`, `subscriptions`

---

## Technical Approach & Design Decisions

1. **Zero Core Modifications:** All OJS core files remain untouched (`01-11-2026` distribution timestamps), ensuring future security patches and minor upgrades apply cleanly.
2. **Separation of Files Directory:** Placing `files_dir` (`C:/laragon/ojs-files`) outside the Apache `DocumentRoot` prevents unauthenticated HTTP access to submitted manuscripts and review files.
3. **Single Multi-Journal Instance:** Hosting both `werp-jsdai` and `werp-jedai` under one OJS 3.5.0.6 installation reduces maintenance overhead, shares security patching, and centralises database and file backups.
4. **Configuration-Driven Styling First:** Built-in `DefaultThemePlugin` options (`baseColour`, `typography`) were used on `werp-jsdai` before introducing custom CSS or child themes, avoiding premature template maintenance.

---

## Known Limitations & Pending Work

- **Local-only environment:** Runs on Windows 11 / Laragon (`http://localhost/ojs`); no staging or production server exists yet.
- **Database user:** Local `config.inc.php` uses MySQL `root` user; production requires a dedicated `ojs` user with restricted privileges.
- **No automated backups:** Automated database dumps and off-site `files_dir` replication are documented as proposals only and are not yet active.
- **Unstyled second journal & missing media:** `werp-jedai` has no theme customisation yet, and neither journal has uploaded logos, favicons, or published issues.
- **Spam protection & email validation off:** `recaptcha`, `altcha`, and `require_validation` are currently `Off` for local testing.

---

## Backup & Restoration Approach

No automated backup system is currently running on the local development machine. The proposed production backup and disaster recovery architecture targets an **RPO of 15 minutes** and an **RTO of 4 hours** (proposed targets, not measured guarantees) using:

- Automated periodic MySQL dumps (`mysqldump --single-transaction`) plus binary log / frequent incremental snapshots.
- Encrypted off-site synchronisation of `files_dir`, `public/`, custom theme code, and securely vaulted `config.inc.php`.
- Regular restoration testing on a staging environment.

Full details are documented in:
- [System Architecture & DR Scenario (Task 4)](./documentation/system-architecture.md)
- [Backup & Disaster Recovery Plan](./documentation/backup-and-disaster-recovery.md)
- [Security Upgrade Strategy (Task 5)](./documentation/security-upgrade-strategy.md)
- [Customisation Notes (Task 3)](./documentation/customisation-notes.md)

---

## Screenshots

Screenshots are maintained separately by the assessment author in the [`screenshots/`](./screenshots/README.md) directory. See [screenshots/README.md](./screenshots/README.md) for the full capture checklist.
