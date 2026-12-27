<?php

/**
 * @copyright   (C) 2026 Oh Dear
 * @license     GNU General Public License version 2 or later; see LICENSE
 */

namespace OhDear\Typo3;

use TYPO3\CMS\Core\Database\Connection;
use TYPO3\CMS\Core\Database\ConnectionPool;
use TYPO3\CMS\Core\Utility\GeneralUtility;

/**
 * The extension's own values, in the tx_ohdear_option table: settings, the OAuth connection, and API answers
 * cached for a while. Values are stored as JSON; one with expires_at in the past counts as gone.
 */
final class Store
{
    public const TABLE = 'tx_ohdear_option';

    private static ?array $loaded = null;

    /**
     * @param  mixed  $default
     * @return mixed
     */
    public static function get(string $name, $default = null)
    {
        $rows = self::load();
        if (! array_key_exists($name, $rows)) {
            return $default;
        }

        $expiresAt = $rows[$name]['expires_at'];
        if ($expiresAt !== null && $expiresAt <= time()) {
            self::delete($name);

            return $default;
        }

        return $rows[$name]['value'];
    }

    /**
     * @param  mixed  $value
     */
    public static function set(string $name, $value, int $ttl = 0): void
    {
        $expiresAt = $ttl > 0 ? time() + $ttl : null;

        self::delete($name);
        self::connection()->insert(
            self::TABLE,
            ['name' => $name, 'value' => (string) json_encode($value), 'expires_at' => $expiresAt],
            ['name' => Connection::PARAM_STR, 'value' => Connection::PARAM_STR, 'expires_at' => $expiresAt === null ? Connection::PARAM_NULL : Connection::PARAM_INT],
        );

        self::$loaded[$name] = ['value' => $value, 'expires_at' => $expiresAt];
    }

    public static function delete(string $name): void
    {
        self::connection()->delete(self::TABLE, ['name' => $name]);

        if (self::$loaded !== null) {
            unset(self::$loaded[$name]);
        }
    }

    public static function deleteAll(): void
    {
        self::connection()->truncate(self::TABLE);
        self::$loaded = [];
    }

    public static function connection(string $table = self::TABLE): Connection
    {
        return GeneralUtility::makeInstance(ConnectionPool::class)->getConnectionForTable($table);
    }

    private static function load(): array
    {
        if (self::$loaded !== null) {
            return self::$loaded;
        }

        $rows = self::connection()->select(['name', 'value', 'expires_at'], self::TABLE)->fetchAllAssociative();

        self::$loaded = [];
        foreach ($rows as $row) {
            self::$loaded[(string) $row['name']] = [
                'value' => json_decode((string) $row['value'], true),
                'expires_at' => $row['expires_at'] === null ? null : (int) $row['expires_at'],
            ];
        }

        return self::$loaded;
    }
}
