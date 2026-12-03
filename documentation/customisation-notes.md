# OJS Customisation Notes (Task 3)

This document records the UI, theme, and presentation customisations verified in the local OJS `3.5.0.6` installation (`C:\laragon\www\ojs`), distinguishes them from pending improvements, and outlines safe extension practices.

> [!IMPORTANT]
> **Extension Principle:** All OJS customisations must use supported OJS mechanisms—the Website Appearance UI, uploaded journal stylesheets, OJS child themes, Smarty template overrides inside a child theme, or plugins. **Never edit OJS core files directly**, as core modifications are overwritten during security upgrades and complicate maintenance.

---

## Verification Summary

- **Installed Theme:** `default` (`DefaultThemePlugin` v1.0.0.0) only. No child themes or third-party themes exist in `plugins/themes/`.
- **Core Files:** Untouched (`01-11-2026` distribution timestamps; only `config.inc.php` was updated during setup).
- **Public Files (`public/`):** No logos, header banners, favicons, or uploaded custom CSS files exist in `public/site/`, `public/journals/1/`, or `public/journals/2/`.
- **Database Theme Settings (`plugin_settings`):** Active visual customisations exist for **Journal 1 (`werp-jsdai`)** only; **Journal 2 (`werp-jedai`)** currently uses unmodified Default Theme settings.

---

## Customisation Areas Breakdown

### 1. Header and Journal Branding
- **Implemented:** Journal names, acronyms (`WERP-JSDAI`, `WERP-JEDAI`), and `useHomepageImageAsHeader = false` (Journal 1) are configured in `journal_settings` and `plugin_settings`.
- **Recommended / Pending:** Upload official WERP journal logos, journal thumbnails, favicons, and optional header artwork via **Website Settings → Appearance → Setup** (stored in `public/journals/{id}/`) for both journals.

### 2. Navigation
- **Implemented:** Standard OJS `Primary Navigation Menu` and `User Navigation Menu` are configured for both journals (including *Current*, *Archives*, *Announcements*, *About*, *Submissions*, *Editorial Masthead*, *Privacy*, *Contact*, and *Search*).
- **Recommended / Pending:** Add custom navigation menu items (e.g., *Author Guidelines* direct link, *Indexing & Ethics*, or link back to `werplimited.com`) via **Website Settings → Setup → Navigation** once static pages are populated.

### 3. Typography and Colours
- **Implemented (Journal 1 — `werp-jsdai`):**
  - `baseColour`: `#168C8C` (teal/cyan primary accent applied to header and UI highlights).
  - `typography`: `notoSerif_notoSans` (Noto Serif headings paired with Noto Sans body text).
- **Pending (Journal 2 — `werp-jedai`):** No custom `baseColour` or `typography` overrides are configured yet; assign a distinct or unified WERP brand palette and font pairing via **Appearance → Theme**.
- **Recommended Future Work:** Create an OJS child theme in `customisations/themes/` if brand guidelines require custom CSS tokens beyond Default Theme options.

### 4. Journal Homepage
- **Implemented:**
  - `showDescriptionInJournalIndex = false` and `displayStats = none` configured on `werp-jsdai`.
  - `webFeed` plugin enabled (`displayPage = homepage`, `recentItems = 30`) on both journals.
  - `0` published issues exist yet (`issues` table is empty).
- **Recommended / Pending:** Upload a homepage image, write formatted journal aims & scope for the homepage/About sections, publish an inaugural issue so the *Current Issue* section populates, and enable/configure `customBlockManager` sidebar blocks if needed.

### 5. Footer
- **Implemented:** The `developedBy` sidebar block plugin is explicitly disabled (`enabled = 0`) at site level and for both journals. No custom `pageFooter` HTML is stored in `journal_settings`.
- **Recommended / Pending:** Add a clean WERP Limited copyright notice, ISSN placeholders (once assigned), Open Access/Creative Commons statement, and contact links via **Appearance → Setup → Page Footer** or a child theme `footer.tpl` override.

### 6. Article Landing Page
- **Implemented:** Core galley and scholarly indexing plugins are enabled on both journals:
  - `pdfJsViewer` (`1.0.1.0`) for inline PDF viewing
  - `htmlArticleGalley` (`1.0.0.0`) and `lensGalley` (`1.0.1.0`) + `jatsTemplate` (`1.0.8.0`) for HTML/XML article presentation
  - `dublinCoreMeta` (`1.0.0.0`) and `googleScholar` (`1.1.0.0`) for citation metadata tags
  - DOIs enabled (`enableDois = 1`, `doiCreationTime = copyEditCreationTime`), though `registrationAgency` is not yet configured.
- **Recommended / Pending:** Enable `citationStyleLanguage` (for "How to Cite" formatting), configure a DOI registration agency (e.g., Crossref) when production credentials are ready, and verify layout with a published test article.

### 7. Mobile / Responsive Presentation
- **Implemented:** Relies on the built-in responsive grid and breakpoints provided by OJS `3.5.0.6` `DefaultThemePlugin`. No custom responsive CSS rules have been added.
- **Recommended / Pending:** Perform cross-device responsive QA (mobile navigation drawer, long journal titles such as *WERP Journal of Education, Digital Learning and Artificial Intelligence*, PDF viewer usability on narrow viewports, and submission tables) once branding logos and custom CSS are added.
