# System Architecture Proposal — `online.werplimited.com`

> [!IMPORTANT]
> **Status: Proposed Architecture Plan (Not Yet Implemented)**
> This document describes a recommended production and staging architecture for `online.werplimited.com`. Currently, only a local Windows/Laragon OJS `3.5.0.6` development instance exists; no staging server, production server, automated off-site backups, or live SSL deployment are implemented.

---

## 1. Architecture Overview

The proposed architecture hosts WERP Limited's multi-journal OJS `3.5.0.6` platform (`werp-jsdai` and `werp-jedai`) on a hardened Linux server stack with clear separation between public web assets, private manuscript storage, database state, staging validation, and off-site disaster recovery backups.

```mermaid
flowchart TB
    Users["Authors, Editors, Reviewers & Readers"] -->|"HTTPS (443)"| DNS["DNS (online.werplimited.com)"]
    DNS -->|"TLS 1.2/1.3 (Let's Encrypt)"| WebServer["Web Server (Nginx / Apache + Certbot)"]
    WebServer -->|"PHP-FPM (PHP 8.3)"| OJS["OJS 3.5.0.6 Application & Child Theme"]
    OJS -->|"MySQLi (TLS / Local Socket)"| DB[("MySQL 8.4 / MariaDB Database")]
    OJS -->|"Read/Write Outside Web Root"| Files["Private File Storage (/var/ojs-files) & Public Assets"]
    OJS -->|"STARTTLS (Port 587)"| SMTP["Authenticated SMTP Relay"]
    SMTP -->|"Editorial & Review Emails"| Users

    Git["Git Repository (Code & Customisations)"] -->|"Tested Release Deploy"| Staging["Staging Environment (staging.werplimited.com)"]
    Staging -->|"Verified Promotion"| OJS

    DB -->|"Encrypted Dumps + Binlogs (15m RPO Target)"| Offsite["Off-Site Object Storage Backups"]
    Files -->|"Incremental Encrypted Sync (15m RPO Target)"| Offsite
    OJS -->|"Logs & Health Checks"| Monitor["Monitoring, Alerting & Log Aggregation"]
    DB -->|"DB Health & Slow Query Metrics"| Monitor
```

---

## 2. Core Infrastructure Components

### 1. Production Environment (`online.werplimited.com`)
- **OS:** Long-Term Support Linux (e.g., Ubuntu 24.04 LTS) on a dedicated cloud VM with separate OS/application and data volumes.
- **Directory Isolation:**
  - OJS application root: `/var/www/online.werplimited.com/ojs`
  - Private manuscript & review storage (`files_dir`): `/var/ojs-files` (strictly outside web root, owned by web/PHP service user with `0750` permissions).
  - Public assets (`public/`): served read-only by the web server with PHP execution disabled inside `public/`.

### 2. Staging Environment (`staging.werplimited.com`)
- **Purpose:** Mirrors production OS, PHP `8.3.x`, database engine (MySQL `8.4.x`), web server rules, and OJS version.
- **Isolation:** Separate subdomain restricted by HTTP basic authentication, IP allowlist, or VPN; `noindex` headers enabled; email redirected to a sandbox trap (e.g., Mailpit) so test workflows never email real authors or reviewers.
- **Data Refresh:** Periodically seeded with sanitised production database snapshots and file copies to validate theme customisations, plugins, and OJS upgrades before touching production.

### 3. Web Server & PHP Application Layer
- **Web Server:** Apache `2.4` (with `mod_rewrite`, `mod_headers`, `mod_ssl`) or Nginx `1.24+` with `PHP-FPM 8.3`.
- **PHP Configuration:** `PHP 8.3.x` matching the verified local runtime (`8.3.37`), with required OJS extensions (`mysqli`, `mbstring`, `xml`, `intl`, `curl`, `zip`, `gd`, `fileinfo`, `openssl`), `expose_php = Off`, `display_errors = Off`, and OPcache enabled for performance.
- **Background Jobs & Scheduler:** Dedicated Linux `cron` or `systemd` timer executing `php lib/pkp/tools/jobs.php work` and OJS scheduled tasks (`php tools/runScheduledTasks.php`) rather than relying solely on web-request triggers.

### 4. MySQL / MariaDB Database
- **Engine:** MySQL `8.4.x` (matching verified local MySQL `8.4.3`) or compatible MariaDB LTS.
- **Least Privilege:** Dedicated `ojs_prod` user granted privileges solely on the `ojs_prod` schema (replacing local `root` usage).
- **Durability & Consistency:** `utf8mb4` / `utf8` charset aligned with OJS settings, InnoDB transactional engine, and binary logging (`binlog`) enabled to support point-in-time recovery.

### 5. HTTPS / SSL (Let's Encrypt)
- **TLS Termination:** Free, automated TLS certificates issued via Let's Encrypt (`certbot`) with automatic renewal timer and HTTP-to-HTTPS `301` redirect.
- **Hardening:** TLS 1.2/1.3 only, HSTS header (`Strict-Transport-Security`), and OJS `config.inc.php` configured with `force_ssl = On`, `force_login_ssl = On`, and `base_url = "https://online.werplimited.com"`.

### 6. Email Delivery Using SMTP
- **Production Relay:** Dedicated transactional SMTP provider (e.g., Amazon SES, Postmark, or WERP corporate SMTP) over port `587` (`STARTTLS`) with SPF, DKIM, and DMARC DNS records configured for `werplimited.com`.
- **OJS Settings:** `default = smtp`, `smtp_auth = tls`, `require_validation = On`, and credentials stored exclusively in production `config.inc.php` (never in Git).

### 7. Git & Version Control
- **Tracked in Git:** Custom child themes, CSS assets, custom plugins, `config.example.inc.php`, deployment scripts, and documentation.
- **Excluded via `.gitignore`:** `config.inc.php`, secrets/keys, database dumps, `files_dir` manuscripts, `public/journals/`, `cache/`, and logs.
- **Workflow:** Feature/fix branch → Pull Request → Staging deploy & verification → Tagged release deployment to production.

### 8. Automated Database & Uploaded-File Backups
- **Database:** Nightly full logical dumps (`mysqldump --single-transaction --routines --triggers`) plus continuous/15-minute incremental binary log shipping.
- **Files:** Incremental encrypted synchronisation (`restic` or `borg` / `rclone` with client-side encryption) of `/var/ojs-files`, `public/`, custom themes, and encrypted vault copy of `config.inc.php` every 15 minutes.
- **Off-Site Storage:** Replicated to an immutable/versioned object storage bucket in a separate geographic region or cloud account.

### 9. Monitoring & Logging
- **Availability:** External uptime probes checking `https://online.werplimited.com` (HTTP 200, TLS expiry alerts at 30/14/7 days).
- **System & App Metrics:** CPU, RAM, disk usage (critical alert at 80%), PHP-FPM status, MySQL health, and OJS queue failure monitoring.
- **Centralised Logs:** Web access/error logs, PHP-FPM logs, MySQL error/slow-query logs, and OJS `scheduledTaskLogs` rotated and shipped off-host for incident forensics.

### 10. Security Measures
- **Network Firewall:** Host firewall (`ufw` / cloud security group) allowing only `80/tcp` (redirected to HTTPS), `443/tcp`, and restricted SSH. Database port `3306` bound to `127.0.0.1` only.
- **Restricted SSH Access:** Key-based authentication only (`PasswordAuthentication no`, `PermitRootLogin no`), fail2ban brute-force protection, and source IP restriction where possible.
- **Patching & Credentials:** Unattended security updates for OS packages, scheduled OJS security review, `allowed_hosts = ["online.werplimited.com"]`, `altcha` or `recaptcha` enabled on login/registration, and unique random secrets (`app_key`, `salt`, `api_key_secret`) per environment.

---

## 3. Disaster Recovery Scenario (Server Destroyed at 10:00 AM)

> [!NOTE]
> **Proposed Recovery Targets (Not Measured Guarantees):**
> - **Target RPO (Recovery Point Objective):** **15 minutes** (maximum data loss window: transactions/uploads between `09:45 AM` and `10:00 AM`).
> - **Target RTO (Recovery Time Objective):** **4 hours** (target time to restore full public service by `2:00 PM`).
> These values are **proposed operational targets** for the future production architecture, not verified SLAs.

If the production server is completely destroyed at **10:00 AM**, recovery proceeds through the following sequence:

| Target Time Window | Phase | Recovery Actions |
| --- | --- | --- |
| `10:00 – 10:20` | **Incident Declaration & Provisioning** | Confirm failure, declare DR event, provision a clean replacement Ubuntu LTS VM from Infrastructure-as-Code / standard image, configure firewall (`80`, `443`, restricted SSH), and mount persistent storage. |
| `10:20 – 10:50` | **Install Compatible Dependencies** | Install matching web server (Apache/Nginx), PHP `8.3.x` with required OJS extensions, MySQL `8.4.x`, Certbot, and backup client (`restic`/CLI tools). Create least-privilege `ojs_prod` DB user. |
| `10:50 – 11:30` | **Restore OJS App & Customisations** | Deploy the exact tagged OJS `3.5.0.6` release package and pull WERP customisations/child theme from Git into `/var/www/online.werplimited.com/ojs`. Verify file ownership and directory permissions. |
| `11:30 – 12:15` | **Restore Database** | Pull the latest full MySQL backup plus binary logs up to the last off-site sync (`~09:45 AM`) from off-site storage. Verify checksums, restore schema, and replay binlogs to achieve the 15-minute RPO target. |
| `12:15 – 12:55` | **Restore Uploaded Files & Config** | Restore `/var/ojs-files` (manuscripts, reviews, galleys) and `public/` assets from the `~09:45 AM` off-site snapshot. Restore production `config.inc.php` from encrypted secrets vault (never from Git), ensuring `files_dir` points to `/var/ojs-files` and `installed = On`. |
| `12:55 – 13:20` | **Reconnect Domain & SSL** | Update DNS `A`/`AAAA` records for `online.werplimited.com` to the replacement server IP (using low TTL prepared in advance). Run Certbot to issue/restore Let's Encrypt TLS certificates and confirm HTTPS redirect. |
| `13:20 – 13:50` | **Functional & Workflow Verification** | Temporarily restrict public traffic (or test via hosts/maintenance bypass) and verify: user login, journal homepages (`werp-jsdai` and `werp-jedai`), new submission upload, reviewer assignment & review file access, article PDF/HTML galley download, and SMTP email delivery. |
| `13:50 – 14:00` | **Return to Service** | Remove maintenance gate, confirm monitoring/backup cron jobs are active on the new host, notify editorial teams, and log post-incident review. |
