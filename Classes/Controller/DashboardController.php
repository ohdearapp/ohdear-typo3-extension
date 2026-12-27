<?php

/**
 * @copyright   (C) 2026 Oh Dear
 * @license     GNU General Public License version 2 or later; see LICENSE
 */

namespace OhDear\Typo3\Controller;

use OhDear\Typo3\AccessDeniedException;
use OhDear\Typo3\Dashboard;
use OhDear\Typo3\OAuthHandler;
use OhDear\Typo3\RedirectException;
use OhDear\Typo3\Request;
use OhDear\Typo3\Settings;
use OhDear\Typo3\View;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Throwable;
use TYPO3\CMS\Backend\Template\ModuleTemplateFactory;
use TYPO3\CMS\Core\Http\HtmlResponse;
use TYPO3\CMS\Core\Http\JsonResponse;
use TYPO3\CMS\Core\Http\RedirectResponse;
use TYPO3\CMS\Core\Page\PageRenderer;
use TYPO3\CMS\Core\Utility\ExtensionManagementUtility;

/**
 * The Oh Dear backend module. The dashboard renders plain PHP templates, shared with the WordPress and Joomla
 * integrations; this puts their output inside the backend's module frame.
 */
final class DashboardController
{
    public function __construct(
        private readonly ModuleTemplateFactory $moduleTemplateFactory,
        private readonly PageRenderer $pageRenderer,
    ) {}

    public function handleRequest(ServerRequestInterface $request): ResponseInterface
    {
        Request::setCurrent($request);
        $dashboard = $this->dashboard();
        $bufferLevel = ob_get_level();

        try {
            $dashboard->handleRequest();

            ob_start();
            $dashboard->render();
            $html = (string) ob_get_clean();
        } catch (RedirectException $redirect) {
            self::discardOutput($bufferLevel);

            return new RedirectResponse($redirect->url, 303);
        } catch (AccessDeniedException $denied) {
            self::discardOutput($bufferLevel);

            return new HtmlResponse($denied->getMessage(), 403);
        } catch (Throwable $e) {
            self::discardOutput($bufferLevel);

            throw $e;
        }

        $this->pageRenderer->addCssFile('EXT:ohdear/Resources/Public/Css/fonts.css');
        $this->pageRenderer->addCssFile('EXT:ohdear/Resources/Public/Css/admin.css');
        $this->pageRenderer->addJsFooterFile('EXT:ohdear/Resources/Public/JavaScript/admin.js');

        $view = $this->moduleTemplateFactory->create($request);
        $view->setTitle('Oh Dear');
        $view->assign('content', $html);

        return $view->renderResponse('Module');
    }

    /**
     * Where Oh Dear sends people back after they approve the connection.
     */
    public function oauthCallback(ServerRequestInterface $request): ResponseInterface
    {
        Request::setCurrent($request);

        if (! Request::can(Request::ADMINISTER)) {
            return new HtmlResponse('Only an admin can connect Oh Dear.', 403);
        }

        try {
            (new OAuthHandler(new Settings()))->handleCallback();
            Request::redirect();
        } catch (RedirectException $redirect) {
            return new RedirectResponse($redirect->url, 303);
        }

        return new RedirectResponse('/', 303);
    }

    /**
     * Polled by a check page while a requested run is going, to reload once it finished.
     */
    public function status(ServerRequestInterface $request): ResponseInterface
    {
        Request::setCurrent($request);
        $query = $request->getQueryParams();

        $result = $this->dashboard()->checkStatus(
            abs((int) ($query['check_id'] ?? 0)),
            is_string($query['ended_at'] ?? null) ? $query['ended_at'] : '',
        );

        return new JsonResponse($result['body'], $result['status'], ['Cache-Control' => 'no-store']);
    }

    private function dashboard(): Dashboard
    {
        return new Dashboard(new View(ExtensionManagementUtility::extPath('ohdear').'Resources/Private/Templates/Php'), new Settings());
    }

    private static function discardOutput(int $level): void
    {
        while (ob_get_level() > $level) {
            ob_end_clean();
        }
    }
}
