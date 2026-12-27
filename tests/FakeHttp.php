<?php

use OhDear\Typo3\Http;

/**
 * Answers the module's HTTP calls from a callback, so no test reaches Oh Dear.
 */
class FakeHttp extends Http
{
    /** @var callable */
    private $answer;

    public function __construct(callable $answer)
    {
        $this->answer = $answer;
    }

    public function post(string $url, string $body, array $headers, int $timeout = 15): array
    {
        return ($this->answer)($url, $body, $headers, 'POST');
    }

    public function get(string $url, array $headers, int $timeout = 15): array
    {
        return ($this->answer)($url, '', $headers, 'GET');
    }
}
