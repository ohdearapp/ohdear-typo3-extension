# Oh Dear for TYPO3

Integrates TYPO3 with [Oh Dear](https://ohdear.app) monitoring. It's the TYPO3 counterpart of the [WordPress plugin](https://github.com/ohdearapp/ohdear-wordpress-plugin), the [Joomla extension](https://github.com/ohdearapp/ohdear-joomla-plugin) and the [Drupal module](https://github.com/ohdearapp/ohdear-drupal-module).

- **Your checks in TYPO3.** **Site Management → Oh Dear** shows every Oh Dear check on your site's monitor, whether it passes and when it last ran. Each check has its own page. With write access you can request a new run, and turn checks on or off.
- **Fix broken links where they live.** For each broken link, the extension finds the content element that holds it. You can **Edit** the URL, **Unlink** it (the text stays), or **Ignore** it in Oh Dear. Changes go through TYPO3's DataHandler, like a save in the backend, so the element's History shows them and you can undo them.
- **Health endpoint.** Oh Dear's Application Health check can read your database, free disk space, Scheduler tasks, and PHP and TYPO3 versions, including whether a TYPO3 security update is out.

## Requirements

- TYPO3 13.4 LTS or 14, PHP 8.2 or newer
- The Scheduler extension, if you want the Scheduler check

## Install

With Composer:

```bash
composer require ohdearapp/typo3-ohdear
vendor/bin/typo3 extension:setup
```

Without Composer, install **Oh Dear** (extension key `ohdear`) from the TYPO3 Extension Repository under **Admin Tools → Extensions**.

## Connect

1. Open **Site Management → Oh Dear**. Admins see it straight away. To let other backend users see the dashboard, give their group access to the module under **Access Rights → Modules**. Changing settings, connecting and disconnecting need an admin.
2. Click **Yes, I have an account**, then **Continue with Oh Dear**.
3. In Oh Dear, pick the team that monitors this site. Tick **Write access** to request runs, turn checks on or off, and ignore broken links from TYPO3.

The extension picks the monitor whose URL matches the site. If the team has only one monitor, it uses that one.

## Health endpoint

Every site of the installation answers at:

```
https://your-site.com/oh-dear-health-check-results
```

Enter that URL as the **Health report URL** in your monitor's Application Health settings. Then copy the **Health report secret** from Oh Dear into **Oh Dear → Settings**. Until a secret is saved, the endpoint answers every request with a `401`. Oh Dear sends the secret in the `oh-dear-health-check-secret` header.

Under **Settings → Enabled application health checks** you choose which checks the endpoint reports:

| Check | Warns when | Fails when |
|-------|------------|------------|
| Database Connectivity | | TYPO3 can't query its database |
| Free Disk Space | less than 100 MB is free | |
| Scheduler | a task is more than 10 minutes overdue, or failed on its last run | |
| PHP Version | PHP is older than 8.2 | |
| TYPO3 Version | a newer patch release is out | a security update is out, or the version no longer gets community updates |

The TYPO3 Version check reads the same release information as the backend's update check, from get.typo3.org, and keeps the answer for 12 hours.

### Coming from typo3_ohdear_health_check

If [devskio's extension](https://packagist.org/packages/devskio/typo3_ohdear_health_check) is configured on the site, this extension takes over its health check secret the first time it's needed. In Oh Dear, change the Health report URL from `?type=1689678601` to `/oh-dear-health-check-results`, then uninstall the old extension. Its custom checks don't carry over.

## How it differs from the other integrations

| | WordPress | Joomla | Drupal | TYPO3 |
|-|-----------|--------|--------|-------|
| Dashboard | Tools → Oh Dear | Components → Oh Dear | Reports → Oh Dear | Site Management → Oh Dear |
| Health checks | built in | built in | the Monitoring module's sensors | built in |
| Broken links are fixed in | posts, templates, patterns | articles, Custom modules | nodes, custom blocks | content elements (bodytext) |
| Undo | revisions | article versions | revisions | the element's History |

When the page Oh Dear names holds a content element with the link, the extension edits that element. Otherwise it searches every content element, and only offers Edit and Unlink when exactly one of them holds the link. Links in menus, page properties, typolink fields such as the header link, and templates only get **Ignore**.

The dashboard connects one Oh Dear monitor per installation: the one matching the address the backend runs on. On an installation with several sites, the health endpoint answers on all of them.

## Development

The demo runs a TYPO3 site in Docker at `https://ohdear-typo3.test`, behind the Traefik container in the ohdear.app repo, talking to your local Oh Dear at `https://ohdear.app.test`.

One-time setup:

1. In ohdear.app: `docker/nginx/certs/ohdear-typo3.test.pem` (mkcert), its entry in `docker/traefik/dynamic/tls.yml`, the `ohdear-typo3-shared` network on Traefik, and the host in the `php` container's `extra_hosts`. Then `docker network create ohdear-typo3-shared`.
2. Copy `mkcert-rootCA.pem` into `certs/` here, so TYPO3 trusts `ohdear.app.test`.
3. Add the host to `/etc/hosts`: `127.0.0.1 ohdear-typo3.test`.

Then:

```bash
docker compose up -d --build
./dev/install.sh
```

Log in at `https://ohdear-typo3.test/typo3` with `admin` / `Admin-password-123!`. The health check secret is `typo3-demo-secret`. `TYPO3=14 docker compose up -d` and `TYPO3=14 ./dev/install.sh` run the site on TYPO3 14 instead, with its own database and files.

The demo page `/partners` holds a broken link to `/this-page-does-not-exist`, and the home page one to `/old-contact-page`.

The tests and Pint live in `tests/`, with their own `composer.json`, so running them doesn't install TYPO3:

```bash
composer --working-dir=tests install
tests/vendor/bin/pest
tests/vendor/bin/pint --config pint.json Classes Configuration Resources/Private tests/Unit
```

## Releasing

A version tag publishes the extension on the TYPO3 Extension Repository, with [Tailor](https://github.com/TYPO3/tailor), and attaches the same zip to a GitHub release. The repository needs a TER API token for the `ohdear` key in the `TYPO3_API_TOKEN` secret; tokens expire, so renew it on extensions.typo3.org when a release fails to log in.

1. Set the version in `composer.json` and `ext_emconf.php`: `tailor set-version 1.2.3 --no-docs`. The release stops if the tag doesn't match both.
2. Move the changelog's **Unreleased** entries under the new version, and commit.
3. Tag and push: `git tag 1.2.3 && git push origin 1.2.3`. TER only takes versions like `1.2.3`, so pre-release tags fail.

`.tailor/ExcludeFromPackaging.php` keeps the demo, the tests and `certs/` out of the zip. To see what a release would upload, run `TYPO3_EXCLUDE_FROM_PACKAGING=.tailor/ExcludeFromPackaging.php tailor create-artefact 1.2.3 ohdear` and look in `tailor-version-artefact/`.

## License

GPL-2.0-or-later, like TYPO3 itself.
