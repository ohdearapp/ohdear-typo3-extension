# Changelog

## 1.0.0 - 2026-12-27

First release, for TYPO3 13.4 LTS and 14 on PHP 8.2 or newer.

- Connect to Oh Dear with OAuth. The extension picks the monitor for this site.
- See every check on the monitor under **Site Management → Oh Dear**, each with its own page.
- With write access: request a new run, turn checks on or off, and ignore broken links.
- Edit or unlink a broken link in the content element that holds it, through the DataHandler, so the element's History can undo it.
- A health endpoint at `/oh-dear-health-check-results` with database, disk space, Scheduler, PHP version and TYPO3 version checks.
- Takes over the health check secret of devskio's typo3_ohdear_health_check extension.
- Installs with Composer, or without it from the TYPO3 Extension Repository.
