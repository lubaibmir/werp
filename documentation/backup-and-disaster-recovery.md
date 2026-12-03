# Backup and Disaster Recovery Plan

> [!IMPORTANT]
> **Status: Proposed Operational Plan (Not Yet Implemented)**
> No automated backup jobs or off-site replication currently run on the local Laragon workstation. This document defines the recommended backup architecture and restoration runbook supporting the proposed targets in [system-architecture.md](./system-architecture.md).

---

## 1. Proposed Recovery Objectives

| Metric | Proposed Target | Scope & Assumptions |
| --- | --- | --- |
| **RPO (Recovery Point Objective)** | **15 minutes** | Supported by 15-minute MySQL binary-log shipping and incremental encrypted file sync to off-site storage. *(Proposed target, not a measured guarantee.)* |
| **RTO (Recovery Time Objective)** | **4 hours** | Assumes pre-documented server build steps, accessible off-site credentials vault, and low DNS TTL. *(Proposed target, not a measured guarantee.)* |

---

## 2. What Must Be Backed Up

A complete OJS recovery requires **five** distinct components:

1. **MySQL Database (`ojs`):** Users, roles, journals, submissions, review records, editorial decisions, metadata, and `plugin_settings`.
2. **Private Submission Files (`files_dir`, e.g., `/var/ojs-files`):** Uploaded manuscripts, revision files, reviewer attachments, and production galleys.
3. **Public Assets (`public/`):** Journal logos, uploaded custom CSS, site/journal images, and favicon assets.
4. **Configuration & Secrets (`config.inc.php`):** Stored in an encrypted secrets manager / offline vault separately from Git.
5. **Application & Customisations:** Official OJS release version (`3.5.0.6`) plus WERP Git repository (`customisations/`).

---

## 3. Proposed Backup Schedule & Retention

| Component | Method | Frequency | Retention | Storage Location |
| --- | --- | --- | --- | --- |
| **Database (Full)** | `mysqldump --single-transaction --routines --triggers` + gzip + encryption | Daily (02:00 UTC) | 30 daily, 12 monthly | Off-site encrypted object storage |
| **Database (Incremental)** | MySQL binary log (`binlog`) flush & encrypted upload | Every 15 minutes | 7 days | Off-site encrypted object storage |
| **`files_dir` & `public/`** | Encrypted incremental snapshot (`restic` / `borg`) | Every 15 minutes | 7 days (hourly/15m), 30 daily, 6 monthly | Off-site encrypted object storage |
| **`config.inc.php` & TLS Config** | Encrypted vault snapshot | On every change | Versioned history | Encrypted secrets vault (not Git) |

---

## 4. Verification & Restore Drills

Backups are unverified until restored:

- **Automated Integrity Checks:** Daily checksum verification and `restic check` repository health check with failure alerts.
- **Quarterly Staging Restore Drill:** Restore the latest encrypted database dump, binlogs, and `files_dir` snapshot onto `staging.werplimited.com`, then validate login, manuscript downloads, and theme rendering. Measure actual elapsed time against the 4-hour RTO target.

---

## 5. High-Level Restoration Procedure

1. **Provision & Secure Host:** Provision clean Linux server, harden firewall/SSH, and install Apache/Nginx, PHP `8.3.x`, and MySQL `8.4.x`.
2. **Deploy Code:** Install matching OJS release and pull customisations from Git.
3. **Restore Database:** Import latest daily `.sql.gz` dump into a clean UTF-8 schema, then apply MySQL binary logs up to the latest pre-incident timestamp.
4. **Restore Files & Config:** Restore `/var/ojs-files` and `public/` from the off-site snapshot, restore `config.inc.php` from the secrets vault, and verify web-user ownership (`chown`/`chmod`).
5. **Cut Over DNS & TLS:** Point `online.werplimited.com` DNS to the new host and enable Let's Encrypt HTTPS.
6. **Verify Before Reopening:** Test authentication, both journals (`werp-jsdai`, `werp-jedai`), manuscript downloads, review workflow, and SMTP email delivery, then re-enable scheduled backup jobs on the new host.
