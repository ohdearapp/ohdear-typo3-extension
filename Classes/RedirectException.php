<?php

/**
 * @copyright   (C) 2026 Oh Dear
 * @license     GNU General Public License version 2 or later; see LICENSE
 */

namespace OhDear\Typo3;

use RuntimeException;

/**
 * Ends a request handler with a redirect. The module controller turns it into the response.
 */
final class RedirectException extends RuntimeException
{
    public function __construct(public readonly string $url)
    {
        parent::__construct('Redirect to '.$url);
    }
}
