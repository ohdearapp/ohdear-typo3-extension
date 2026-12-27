<?php

/**
 * @copyright   (C) 2026 Oh Dear
 * @license     GNU General Public License version 2 or later; see LICENSE
 */

use OhDear\Typo3\Controller\DashboardController;

// Reached from OAuthReturnMiddleware, which can't know the session-bound route token. "public" only drops that
// token: TYPO3 still requires a backend login here, and the OAuth state, kept in the backend session, is what ties
// the callback to the admin who started it.
return [
    'ohdear_oauth_callback' => [
        'path' => '/ohdear/oauth-callback',
        'target' => DashboardController::class.'::oauthCallback',
        'access' => 'public',
    ],
];
