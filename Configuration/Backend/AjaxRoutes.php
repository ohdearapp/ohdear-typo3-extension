<?php

/**
 * @copyright   (C) 2026 Oh Dear
 * @license     GNU General Public License version 2 or later; see LICENSE
 */

use OhDear\Typo3\Controller\DashboardController;

return [
    'ohdear_status' => [
        'path' => '/ohdear/status',
        'target' => DashboardController::class.'::status',
    ],
];
