<?php

/**
 * @copyright   (C) 2026 Oh Dear
 * @license     GNU General Public License version 2 or later; see LICENSE
 */

namespace OhDear\Typo3;

use RuntimeException;

final class AccessDeniedException extends RuntimeException
{
    public function __construct()
    {
        parent::__construct('You do not have permission to perform this action.', 403);
    }
}
