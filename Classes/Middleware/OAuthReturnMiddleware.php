<?php

/**
 * @copyright   (C) 2026 Oh Dear
 * @license     GNU General Public License version 2 or later; see LICENSE
 */

namespace OhDear\Typo3\Middleware;

use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Server\MiddlewareInterface;
use Psr\Http\Server\RequestHandlerInterface;
use TYPO3\CMS\Backend\Routing\UriBuilder;
use TYPO3\CMS\Core\Http\HtmlResponse;
use TYPO3\CMS\Core\Utility\GeneralUtility;

/**
 * The OAuth redirect URI. TYPO3's backend session cookie is SameSite=Strict, so the browser leaves it out when Oh Dear
 * sends it back, and the backend would treat the admin as logged out and drop the authorization code. This page, on
 * the site itself, passes the code on to the backend callback; that second request starts on this site, so the
 * browser sends the cookie.
 */
final class OAuthReturnMiddleware implements MiddlewareInterface
{
    public const PATH = '/oh-dear-oauth-callback';

    private const PASSED_ON = ['code', 'state', 'error', 'error_description'];

    public function process(ServerRequestInterface $request, RequestHandlerInterface $handler): ResponseInterface
    {
        if (! str_ends_with(rtrim($request->getUri()->getPath(), '/'), self::PATH)) {
            return $handler->handle($request);
        }

        $parameters = [];
        foreach (self::PASSED_ON as $name) {
            $value = $request->getQueryParams()[$name] ?? null;
            if (is_string($value)) {
                $parameters[$name] = $value;
            }
        }

        $target = htmlspecialchars(
            (string) GeneralUtility::makeInstance(UriBuilder::class)->buildUriFromRoute('ohdear_oauth_callback', $parameters),
            ENT_QUOTES,
        );

        $html = '<!DOCTYPE html><html lang="en"><head><meta charset="utf-8"><meta name="robots" content="noindex">'
            .'<meta http-equiv="refresh" content="0;url='.$target.'"><title>Oh Dear</title></head>'
            .'<body><p>Taking you back to TYPO3. <a href="'.$target.'">Continue</a></p></body></html>';

        return new HtmlResponse($html, 200, [
            'Cache-Control' => 'no-store',
            'Referrer-Policy' => 'no-referrer',
        ]);
    }
}
