<?php

/**
 * @copyright   (C) 2026 Oh Dear
 * @license     GNU General Public License version 2 or later; see LICENSE
 */

use OhDear\Typo3\Middleware\HealthCheckMiddleware;
use OhDear\Typo3\Middleware\OAuthReturnMiddleware;

return [
    'frontend' => [
        'ohdear/health-check' => [
            'target' => HealthCheckMiddleware::class,
            'before' => ['typo3/cms-frontend/site'],
        ],
        'ohdear/oauth-return' => [
            'target' => OAuthReturnMiddleware::class,
            'before' => ['typo3/cms-frontend/site'],
        ],
    ],
];
