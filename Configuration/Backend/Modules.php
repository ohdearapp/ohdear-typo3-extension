<?php

/**
 * @copyright   (C) 2026 Oh Dear
 * @license     GNU General Public License version 2 or later; see LICENSE
 */

use OhDear\Typo3\Controller\DashboardController;

return [
    'site_ohdear' => [
        'parent' => 'site',
        'position' => ['bottom'],
        'access' => 'user',
        'path' => '/module/site/ohdear',
        'iconIdentifier' => 'module-ohdear',
        'labels' => 'LLL:EXT:ohdear/Resources/Private/Language/locallang_mod.xlf',
        'routes' => [
            '_default' => [
                'target' => DashboardController::class.'::handleRequest',
            ],
        ],
    ],
];
