<?php

/**
 * @copyright   (C) 2026 Oh Dear
 * @license     GNU General Public License version 2 or later; see LICENSE
 */

use Composer\InstalledVersions;

// Tailor uses this list instead of its own, so it starts from Tailor's defaults. The demo site's files and the
// local root certificate in certs/ are not part of the extension, and Tailor packs the folder, not the git tree.
$defaults = require InstalledVersions::getInstallPath('typo3/tailor').'/conf/ExcludeFromPackaging.php';

return [
    'directories' => [...$defaults['directories'], '.phpunit.cache', '.tailor', 'certs', 'dev'],
    'files' => [...$defaults['files'], 'compose.yml', 'pint.json'],
];
