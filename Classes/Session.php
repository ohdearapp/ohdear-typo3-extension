<?php

/**
 * @copyright   (C) 2026 Oh Dear
 * @license     GNU General Public License version 2 or later; see LICENSE
 */

namespace OhDear\Typo3;

use TYPO3\CMS\Core\Authentication\BackendUserAuthentication;

/**
 * Values kept in the backend user's session, such as the OAuth state while Oh Dear asks for consent.
 */
final class Session
{
    public function __construct(private ?BackendUserAuthentication $user) {}

    /**
     * @param  mixed  $default
     * @return mixed
     */
    public function get(string $key, $default = null)
    {
        return $this->user?->getSessionData('ohdear_'.$key) ?? $default;
    }

    /**
     * @param  mixed  $value
     */
    public function set(string $key, $value): void
    {
        $this->user?->setAndSaveSessionData('ohdear_'.$key, $value);
    }

    public function remove(string $key): void
    {
        $this->user?->setAndSaveSessionData('ohdear_'.$key, null);
    }
}
