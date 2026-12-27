<?php

/**
 * @copyright   (C) 2026 Oh Dear
 * @license     GNU General Public License version 2 or later; see LICENSE
 */

namespace OhDear\Typo3;

use GuzzleHttp\Exception\GuzzleException;
use TYPO3\CMS\Core\Http\RequestFactory;
use TYPO3\CMS\Core\Utility\GeneralUtility;

/**
 * HTTP calls to Oh Dear, through TYPO3's request factory, so the site's proxy and TLS settings apply.
 * A failed request comes back with status 0 and the error, never as an exception.
 */
class Http
{
    /**
     * @param  array<string, string>  $headers
     * @return array{status: int, body: string, error: ?string}
     */
    public function post(string $url, string $body, array $headers, int $timeout = 15): array
    {
        return $this->send('POST', $url, ['body' => $body, 'headers' => $headers, 'timeout' => $timeout]);
    }

    /**
     * @param  array<string, string>  $headers
     * @return array{status: int, body: string, error: ?string}
     */
    public function get(string $url, array $headers, int $timeout = 15): array
    {
        return $this->send('GET', $url, ['headers' => $headers, 'timeout' => $timeout]);
    }

    /**
     * @return array{status: int, body: string, error: ?string}
     */
    private function send(string $method, string $url, array $options): array
    {
        try {
            $response = GeneralUtility::makeInstance(RequestFactory::class)->request($url, $method, $options + ['http_errors' => false]);
        } catch (GuzzleException $e) {
            return ['status' => 0, 'body' => '', 'error' => $e->getMessage()];
        }

        return [
            'status' => $response->getStatusCode(),
            'body' => (string) $response->getBody(),
            'error' => null,
        ];
    }
}
