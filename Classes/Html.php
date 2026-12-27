<?php

/**
 * @copyright   (C) 2026 Oh Dear
 * @license     GNU General Public License version 2 or later; see LICENSE
 */

namespace OhDear\Typo3;

use OhDear\Typo3\Middleware\OAuthReturnMiddleware;
use Throwable;
use TYPO3\CMS\Backend\Routing\UriBuilder;
use TYPO3\CMS\Core\Http\NormalizedParams;
use TYPO3\CMS\Core\Site\SiteFinder;
use TYPO3\CMS\Core\Utility\GeneralUtility;
use TYPO3\CMS\Core\Utility\PathUtility;

/**
 * What the templates need from the CMS: escaping, URLs into the component, the form token and readable
 * durations and sizes. The WordPress plugin's templates called WordPress for these.
 */
final class Html
{
    /**
     * @param  mixed  $value
     */
    public static function e($value): string
    {
        return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    }

    /**
     * An escaped URL for an href or src. Anything that is not http(s), mailto or a relative URL becomes '',
     * so a javascript: URL from a report never reaches the page.
     */
    public static function url(string $url): string
    {
        $url = trim($url);
        if ($url === '') {
            return '';
        }

        $scheme = parse_url($url, PHP_URL_SCHEME);
        if (is_string($scheme) && ! in_array(strtolower($scheme), ['http', 'https', 'mailto'], true)) {
            return '';
        }

        return self::e($url);
    }

    /**
     * The module's URL in the backend. TYPO3 adds the route token itself.
     *
     * @param  array<string, string|int>  $query
     */
    public static function adminUrl(array $query = [], bool $absolute = false): string
    {
        return (string) GeneralUtility::makeInstance(UriBuilder::class)->buildUriFromRoute(
            'site_ohdear',
            $query,
            $absolute ? UriBuilder::ABSOLUTE_URL : UriBuilder::ABSOLUTE_PATH,
        );
    }

    /**
     * The URL Oh Dear sends people back to after they approve the connection. It is registered with Oh Dear, so it
     * has to stay the same for every visit. It is a frontend page that passes the code on to the backend; see
     * OAuthReturnMiddleware for why.
     */
    public static function oauthCallbackUrl(): string
    {
        return rtrim(self::siteRoot(), '/').OAuthReturnMiddleware::PATH;
    }

    /**
     * The endpoint the check pages poll for a finished run. TYPO3 checks its token.
     */
    public static function statusUrl(): string
    {
        return (string) GeneralUtility::makeInstance(UriBuilder::class)->buildUriFromRoute('ajax_ohdear_status');
    }

    public static function healthUrl(): string
    {
        return self::siteRoot().'oh-dear-health-check-results';
    }

    /**
     * This site's address with a trailing slash. In the backend that is the address the backend runs on;
     * without a request it is the first site's base.
     */
    public static function siteRoot(): string
    {
        if (Request::hasCurrent()) {
            $params = Request::current()->getAttribute('normalizedParams');
            if ($params instanceof NormalizedParams) {
                return rtrim($params->getSiteUrl(), '/').'/';
            }
        }

        try {
            foreach (GeneralUtility::makeInstance(SiteFinder::class)->getAllSites() as $site) {
                return rtrim((string) $site->getBase(), '/').'/';
            }
        } catch (Throwable $e) {
        }

        return '/';
    }

    public static function media(string $path): string
    {
        return PathUtility::getPublicResourceWebPath('EXT:ohdear/Resources/Public/'.ltrim($path, '/'));
    }

    public static function token(): string
    {
        return Request::tokenField();
    }

    public static function absint($value): int
    {
        return abs((int) $value);
    }

    /**
     * "5 mins", "2 hours", "3 weeks": the difference between two times, worded like WordPress's
     * human_time_diff() so both integrations read the same.
     */
    public static function timeDiff(int $from, int $to = 0): string
    {
        $to = $to === 0 ? time() : $to;
        $diff = abs($to - $from);

        $minute = 60;
        $hour = 60 * $minute;
        $day = 24 * $hour;
        $week = 7 * $day;
        $month = 30 * $day;
        $year = 365 * $day;

        if ($diff < $minute) {
            return self::plural(max(1, $diff), 'second');
        }
        if ($diff < $hour) {
            return self::plural(max(1, (int) round($diff / $minute)), 'min');
        }
        if ($diff < $day) {
            return self::plural(max(1, (int) round($diff / $hour)), 'hour');
        }
        if ($diff < $week) {
            return self::plural(max(1, (int) round($diff / $day)), 'day');
        }
        if ($diff < $month) {
            return self::plural(max(1, (int) round($diff / $week)), 'week');
        }
        if ($diff < $year) {
            return self::plural(max(1, (int) round($diff / $month)), 'month');
        }

        return self::plural(max(1, (int) round($diff / $year)), 'year');
    }

    /**
     * "3 GB": bytes in the largest unit they fill, like WordPress's size_format().
     *
     * @param  int|float  $bytes
     */
    public static function sizeFormat($bytes): string
    {
        $units = ['TB' => 1024 ** 4, 'GB' => 1024 ** 3, 'MB' => 1024 ** 2, 'KB' => 1024, 'B' => 1];
        foreach ($units as $unit => $magnitude) {
            if ((float) $bytes >= $magnitude) {
                return number_format((float) $bytes / $magnitude, 0).' '.$unit;
            }
        }

        return '0 B';
    }

    private static function plural(int $count, string $noun): string
    {
        return $count.' '.$noun.($count === 1 ? '' : 's');
    }
}
