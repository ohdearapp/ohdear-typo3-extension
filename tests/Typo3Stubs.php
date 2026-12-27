<?php

/**
 * Stand-ins for the few TYPO3 classes the module's controller and templates call.
 * The tests do not install TYPO3, so these let them render pages and handle requests.
 * Each one does only what the tests need.
 */

namespace TYPO3\CMS\Core\Authentication {
    class BackendUserAuthentication
    {
        public array $user = ['uid' => 1];

        public function __construct(private bool $admin = false) {}

        public function isAdmin(): bool
        {
            return $this->admin;
        }

        public function check(string $type, string $value): bool
        {
            return true;
        }
    }
}

namespace TYPO3\CMS\Core\Utility {
    class GeneralUtility
    {
        public static function makeInstance(string $className, mixed ...$arguments): object
        {
            return new $className(...$arguments);
        }
    }

    class ExtensionManagementUtility
    {
        public static function extPath(string $key): string
        {
            return dirname(__DIR__).'/';
        }
    }

    class PathUtility
    {
        public static function getPublicResourceWebPath(string $path): string
        {
            return '/_assets/'.basename($path);
        }
    }
}

namespace TYPO3\CMS\Core\FormProtection {
    abstract class AbstractFormProtection
    {
        public const TOKEN = 'test-token';

        public function generateToken(string $formName, string $action = ''): string
        {
            return self::TOKEN;
        }

        public function validateToken(string $token, string $formName, string $action = ''): bool
        {
            return $token === self::TOKEN;
        }
    }

    class FormProtectionFactory
    {
        public function createFromRequest(mixed $request): AbstractFormProtection
        {
            return new class() extends AbstractFormProtection {};
        }
    }
}

namespace TYPO3\CMS\Backend\Routing {
    class UriBuilder
    {
        public const ABSOLUTE_URL = 'url';

        public const ABSOLUTE_PATH = 'absolute';

        public function buildUriFromRoute(string $name, array $parameters = [], string $referenceType = self::ABSOLUTE_PATH): string
        {
            return '/typo3/'.$name.($parameters === [] ? '' : '?'.http_build_query($parameters));
        }
    }
}

namespace TYPO3\CMS\Backend\Template {
    class ModuleTemplateFactory {}
}

namespace TYPO3\CMS\Core\Page {
    class PageRenderer {}
}

namespace TYPO3\CMS\Core\Http {
    use GuzzleHttp\Psr7\Response;

    class HtmlResponse extends Response
    {
        public function __construct(string $content, int $status = 200, array $headers = [])
        {
            parent::__construct($status, $headers, $content);
        }
    }

    class RedirectResponse extends Response
    {
        public function __construct(string $uri, int $status = 302, array $headers = [])
        {
            parent::__construct($status, ['Location' => $uri] + $headers);
        }
    }
}
