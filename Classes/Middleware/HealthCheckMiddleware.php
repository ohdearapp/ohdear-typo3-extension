<?php

/**
 * @copyright   (C) 2026 Oh Dear
 * @license     GNU General Public License version 2 or later; see LICENSE
 */

namespace OhDear\Typo3\Middleware;

use OhDear\Typo3\HealthCheck;
use OhDear\Typo3\Settings;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Server\MiddlewareInterface;
use Psr\Http\Server\RequestHandlerInterface;
use TYPO3\CMS\Core\Http\JsonResponse;

/**
 * Answers Oh Dear's application health check at /oh-dear-health-check-results on every site of the installation,
 * before TYPO3 resolves a page, so the endpoint works without a page or TypoScript for it.
 */
final class HealthCheckMiddleware implements MiddlewareInterface
{
    public const PATH = '/oh-dear-health-check-results';

    public const SECRET_HEADER = 'oh-dear-health-check-secret';

    public function process(ServerRequestInterface $request, RequestHandlerInterface $handler): ResponseInterface
    {
        if (! str_ends_with(rtrim($request->getUri()->getPath(), '/'), self::PATH)) {
            return $handler->handle($request);
        }

        $givenSecret = $request->getHeaderLine(self::SECRET_HEADER);
        $result = HealthCheck::withDefaultChecks(new Settings())->handleRequest($givenSecret !== '' ? $givenSecret : null);

        return new JsonResponse($result['body'], $result['status'], ['Cache-Control' => 'no-store']);
    }
}
