<?php

/**
 * @copyright   (C) 2026 Oh Dear
 * @license     GNU General Public License version 2 or later; see LICENSE
 */

use Composer\InstalledVersions;

// Tailor uses this list instead of its own, so it starts from Tailor's defaults. Tailor packs the folder, not the
// git tree, so the local files git ignores have to be listed here too.
$defaults = require InstalledVersions::getInstallPath('typo3/tailor').'/conf/ExcludeFromPackaging.php';

return [
    'directories' => [...$defaults['directories'], '.phpunit.cache', '.tailor', 'certs', 'dev'],
    'files' => [...$defaults['files'], 'compose.yml', 'pint.json'],
];
