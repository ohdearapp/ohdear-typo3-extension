<?php

/**
 * @copyright   (C) 2026 Oh Dear
 * @license     GNU General Public License version 2 or later; see LICENSE
 */

namespace OhDear\Typo3;

use Psr\Http\Message\ServerRequestInterface;
use RuntimeException;
use TYPO3\CMS\Core\Authentication\BackendUserAuthentication;
use TYPO3\CMS\Core\FormProtection\AbstractFormProtection;
use TYPO3\CMS\Core\FormProtection\FormProtectionFactory;
use TYPO3\CMS\Core\Utility\GeneralUtility;

/**
 * The backend request the module is handling, and the logged-in backend user. The controller sets it before the
 * dashboard runs, so the rest of the code can read input the same way on every CMS.
 *
 * Seeing the module is a module permission an admin grants to backend user groups. Changing settings, connecting
 * and disconnecting need an admin.
 */
final class Request
{
    public const ADMINISTER = 'administer';

    private const TOKEN_FIELD = 'ohdear_token';

    private static ?ServerRequestInterface $current = null;

    public static function setCurrent(ServerRequestInterface $request): void
    {
        self::$current = $request;
    }

    public static function current(): ServerRequestInterface
    {
        return self::$current ?? throw new RuntimeException('The Oh Dear module has no request to handle.');
    }

    public static function hasCurrent(): bool
    {
        return self::$current !== null;
    }

    public static function user(): ?BackendUserAuthentication
    {
        $user = $GLOBALS['BE_USER'] ?? null;

        return $user instanceof BackendUserAuthentication ? $user : null;
    }

    public static function userId(): int
    {
        return (int) (self::user()?->user['uid'] ?? 0);
    }

    public static function can(string $action): bool
    {
        $user = self::user();
        if ($user === null) {
            return false;
        }

        if ($action === self::ADMINISTER) {
            return $user->isAdmin();
        }

        return $user->check('modules', 'site_ohdear');
    }

    public static function isPost(): bool
    {
        return strtoupper(self::current()->getMethod()) === 'POST';
    }

    /**
     * @param  string  $filter  'raw' keeps the value as sent, 'cmd' keeps letters, digits, - and _, anything else trims it
     */
    public static function post(string $name, string $filter = 'string'): string
    {
        $value = self::body()[$name] ?? '';
        if (! is_scalar($value)) {
            return '';
        }

        $value = (string) $value;
        if ($filter === 'cmd') {
            return (string) preg_replace('/[^A-Za-z0-9_\-]/', '', $value);
        }

        return $filter === 'raw' ? $value : trim(strip_tags($value));
    }

    public static function postInt(string $name): int
    {
        return abs((int) self::post($name, 'raw'));
    }

    /**
     * @return list<string>
     */
    public static function postList(string $name): array
    {
        $values = self::body()[$name] ?? [];

        return array_values(array_map('strval', is_array($values) ? array_filter($values, 'is_scalar') : []));
    }

    public static function has(string $name): bool
    {
        return array_key_exists($name, self::body());
    }

    public static function queryKey(string $name): string
    {
        $value = self::current()->getQueryParams()[$name] ?? '';
        if (! is_string($value)) {
            return '';
        }

        return (string) preg_replace('/[^a-z0-9_\-]/', '', strtolower($value));
    }

    public static function queryString(string $name): string
    {
        $value = self::current()->getQueryParams()[$name] ?? '';

        return is_string($value) ? trim($value) : '';
    }

    public static function tokenField(): string
    {
        return '<input type="hidden" name="'.self::TOKEN_FIELD.'" value="'.Html::e(self::formProtection()->generateToken('ohdear', 'dashboard')).'" />';
    }

    public static function checkToken(): bool
    {
        return self::formProtection()->validateToken(self::post(self::TOKEN_FIELD, 'raw'), 'ohdear', 'dashboard');
    }

    public static function session(): Session
    {
        return new Session(self::user());
    }

    /**
     * @param  array<string, string|int>  $query
     */
    public static function redirect(array $query = []): void
    {
        throw new RedirectException(Html::adminUrl($query));
    }

    public static function deny(): void
    {
        throw new AccessDeniedException();
    }

    private static function body(): array
    {
        $body = self::current()->getParsedBody();

        return is_array($body) ? $body : [];
    }

    private static function formProtection(): AbstractFormProtection
    {
        return GeneralUtility::makeInstance(FormProtectionFactory::class)->createFromRequest(self::current());
    }
}
