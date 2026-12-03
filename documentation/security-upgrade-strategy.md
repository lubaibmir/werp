# Security Upgrade Strategy (Task 5)

To apply a critical OJS security update six months after launch without losing data, uploaded files, or customisations, I would follow a controlled staging-first workflow:

1. **Review Release Notes & Compatibility:** Read PKP's official OJS upgrade instructions and verify compatibility with the production PHP version, MySQL/MariaDB version, installed plugins, and themes.
2. **Verify Customisation Isolation:** Confirm all visual and functional changes reside in Git-tracked child themes, custom plugins, or `config.inc.php` settings—never in modified OJS core files.
3. **Clone & Test on Staging:** Create a full snapshot of the production database, `files_dir`, `public/`, and sanitised configuration on a staging environment. Apply the OJS upgrade package and run `php tools/upgrade.php upgrade` there first.
4. **Test Core Journeys on Staging:** Validate login/authentication, new submissions, editorial decisions, reviewer assignments and file access, article PDF/HTML downloads, SMTP email delivery, and journal appearance across devices.
5. **Schedule Production Maintenance Window:** Announce downtime, enable maintenance mode to block writes, and take a **final production backup** (full database dump, `files_dir`, `public/`, previous OJS codebase, and `config.inc.php`), verifying backup integrity before proceeding.
6. **Upgrade Production:** Deploy the new OJS release alongside Git-managed customisations, preserve `config.inc.php` and `files_dir`, run database migrations (`php tools/upgrade.php upgrade`), and clear caches.
7. **Post-Upgrade Verification:** Test authentication, submissions, workflow stages, downloads, emails, and styling, then reopen public access and monitor error logs.
8. **Rollback Plan:** If critical regressions occur, keep maintenance mode active and immediately restore the pre-upgrade OJS application directory, pre-upgrade database dump, `files_dir`/`public/` snapshot, and `config.inc.php`, then re-verify service stability before investigating on staging.
