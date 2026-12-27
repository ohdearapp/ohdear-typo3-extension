<?php

/**
 * @copyright   (C) 2026 Oh Dear
 * @license     GNU General Public License version 2 or later; see LICENSE
 */

namespace OhDear\Typo3;

use Throwable;
use TYPO3\CMS\Core\Log\LogManager;
use TYPO3\CMS\Core\Utility\GeneralUtility;

/**
 * Errors talking to Oh Dear, written to TYPO3's log (var/log) only while debug mode is on, so a site that cannot
 * reach Oh Dear does not fill its log. Logging never breaks the page that logs.
 */
final class Log
{
    public static function error(string $message): void
    {
        if (! self::enabled()) {
            return;
        }

        try {
            GeneralUtility::makeInstance(LogManager::class)->getLogger(self::class)->error('[Oh Dear] '.$message);
        } catch (Throwable $e) {
            error_log('[Oh Dear] '.$message);
        }
    }

    private static function enabled(): bool
    {
        try {
            return (bool) Store::get('ohdear_debug_mode', false);
        } catch (Throwable $e) {
            return false;
        }
    }
}
