<?php

use GuzzleHttp\Psr7\ServerRequest;
use OhDear\Typo3\Controller\DashboardController;
use OhDear\Typo3\OverviewRows;
use OhDear\Typo3\Request;
use OhDear\Typo3\View;
use OhDear\Typo3\ViewHelpers;
use TYPO3\CMS\Backend\Template\ModuleTemplateFactory;
use TYPO3\CMS\Core\Authentication\BackendUserAuthentication;
use TYPO3\CMS\Core\FormProtection\AbstractFormProtection;
use TYPO3\CMS\Core\Page\PageRenderer;

function renderPageAs(bool $admin, string $template, array $data = []): DOMXPath
{
    $GLOBALS['BE_USER'] = new BackendUserAuthentication($admin);
    Request::setCurrent(new ServerRequest('GET', '/typo3/module/site/ohdear'));

    ob_start();
    (new View(dirname(__DIR__, 2).'/Resources/Private/Templates/Php'))
        ->render($template, $data + ['canAdminister' => Request::can(Request::ADMINISTER)]);
    $html = (string) ob_get_clean();

    $document = new DOMDocument();
    @$document->loadHTML('<?xml encoding="UTF-8"><body>'.$html.'</body>');

    return new DOMXPath($document);
}

/**
 * @return list<string>
 */
function lockedLabels(DOMXPath $page): array
{
    $labels = [];
    foreach ($page->query('//*[contains(@class, "ohdear-locked ") or @class="ohdear-locked"]') as $locked) {
        $labels[] = $locked->getAttribute('aria-label');
    }

    return $labels;
}

/**
 * @return list<string>
 */
function postedActions(DOMXPath $page): array
{
    $actions = [];
    foreach ($page->query('//form//input[starts-with(@name, "ohdear_")] | //form//button[starts-with(@name, "ohdear_")]') as $field) {
        $actions[] = $field->getAttribute('name');
    }

    return array_values(array_unique(array_diff($actions, ['ohdear_token', 'ohdear_health_check_secret', 'ohdear_clear_health_check_secret', 'ohdear_health_checks[]', 'ohdear_debug_mode'])));
}

function lockedTooltip(DOMXPath $page, string $label): string
{
    $locked = $page->query('//*[@aria-label="'.$label.'"][@aria-disabled="true"]')->item(0);
    $tooltip = $page->query('//*[@id="'.$locked->getAttribute('aria-describedby').'"][@role="tooltip"]')->item(0);

    return trim(preg_replace('/\s+/', ' ', $tooltip->textContent));
}

function overviewData(): array
{
    return [
        'canWrite' => true,
        'rows' => [[
            'type' => 'uptime',
            'title' => 'Uptime',
            'tab' => 'uptime',
            'status' => 'ok',
            'headline' => 'Up',
            'details' => null,
            'message' => null,
            'checkId' => 11,
            'checkedAt' => '2026-12-27 10:00:00',
            'checkedAgo' => '5 mins ago',
            'reportUrl' => 'https://ohdear.app/monitors/1/check/uptime/report',
            'docsUrl' => OverviewRows::CHECKS['uptime']['docs'],
        ]],
        'disabledRows' => [[
            'type' => 'sitemap',
            'title' => 'Sitemap',
            'description' => OverviewRows::CHECKS['sitemap']['description'],
            'docsUrl' => OverviewRows::CHECKS['sitemap']['docs'],
            'checkId' => 12,
        ]],
    ];
}

function brokenLinksData(): array
{
    return [
        'canWrite' => true,
        'availableChecks' => ['broken_links'],
        'checks' => ['broken_links' => ['id' => 7, 'result' => 'failed', 'endedAt' => '2026-12-27 10:00:00']],
        'statusClass' => 'ohdear-status--err',
        'statusMessage' => '2 broken links',
        'monitorAppBase' => 'https://ohdear.app/monitors/1',
        'brokenLinksRaw' => [],
        'brokenLinks' => [
            [
                'crawled_url' => 'https://example.com/missing',
                'status_code' => 404,
                'link_text' => 'Missing page',
                'found_on_url' => 'https://example.com/',
                'edit_target' => ['id' => 3, 'type' => 'tt_content', 'label' => 'Text', 'shared' => false, 'isButton' => false],
            ],
            [
                'crawled_url' => 'https://example.com/gone',
                'status_code' => 410,
                'link_text' => 'Gone',
                'found_on_url' => 'https://example.com/about',
            ],
        ],
    ];
}

test('only a TYPO3 admin may administer the module', function () {
    $GLOBALS['BE_USER'] = new BackendUserAuthentication(false);
    expect(Request::can(Request::ADMINISTER))->toBeFalse();

    $GLOBALS['BE_USER'] = new BackendUserAuthentication(true);
    expect(Request::can(Request::ADMINISTER))->toBeTrue();
});

test('a non-admin sees the overview actions locked, with nothing to submit', function () {
    $page = renderPageAs(false, 'pages/overview', overviewData());

    expect(lockedLabels($page))->toBe(['Check again', 'Disable check', 'Enable'])
        ->and(postedActions($page))->toBe([])
        ->and(lockedTooltip($page, 'Disable check'))->toBe('Not available '.ViewHelpers::ADMIN_ONLY);
});

test('an admin gets working overview actions', function () {
    $page = renderPageAs(true, 'pages/overview', overviewData());

    expect(lockedLabels($page))->toBe([])
        ->and(postedActions($page))->toBe(['ohdear_request_run', 'ohdear_disable_check', 'ohdear_enable_check']);
});

test('a read-only connection locks the overview actions for an admin with its own reason', function () {
    $page = renderPageAs(true, 'pages/overview', ['canWrite' => false] + overviewData());

    expect(lockedLabels($page))->toBe(['Check again', 'Disable check', 'Enable'])
        ->and(lockedTooltip($page, 'Enable'))->toBe('Not available This connection has read-only access. Reconnect to Oh Dear with write access to change checks.');
});

test('a locked control cannot be clicked or submitted, but can be focused to read why', function () {
    $page = renderPageAs(false, 'pages/overview', overviewData());
    $locked = $page->query('//*[@aria-label="Check again"]')->item(0);
    $button = $page->query('.//button', $locked)->item(0);

    expect($locked->getAttribute('role'))->toBe('button')
        ->and($locked->getAttribute('tabindex'))->toBe('0')
        ->and($page->query('ancestor::form', $locked)->length)->toBe(0)
        ->and($button->getAttribute('type'))->toBe('button')
        ->and($button->hasAttribute('disabled'))->toBeTrue()
        ->and($button->parentNode->hasAttribute('inert'))->toBeTrue();
});

test('a non-admin sees Check again and Ignore locked on broken links, and keeps Edit URL and Unlink', function () {
    $page = renderPageAs(false, 'pages/broken-links', brokenLinksData());

    expect(lockedLabels($page))->toBe(['Check again', 'Ignore in Oh Dear', 'Ignore'])
        ->and(postedActions($page))->toBe(['ohdear_edit_link', 'ohdear_unlink_link']);
});

test('an admin gets working Check again and Ignore buttons on broken links', function () {
    $page = renderPageAs(true, 'pages/broken-links', brokenLinksData());

    expect(lockedLabels($page))->toBe([])
        ->and(postedActions($page))->toBe(['ohdear_request_run', 'ohdear_edit_link', 'ohdear_ignore_url', 'ohdear_unlink_link']);
});

test('a non-admin sees every settings action locked and the fields disabled', function () {
    $page = renderPageAs(false, 'pages/settings', ['canWrite' => true, 'enabledChecks' => ['Database'], 'hasHealthCheckSecret' => true]);

    expect(lockedLabels($page))->toBe(['Disconnect', 'Save health endpoint', 'Save health checks', 'Save debug settings'])
        ->and(postedActions($page))->toBe([])
        ->and($page->query('//input[not(@type="hidden")][not(@disabled)]')->length)->toBe(0);
});

test('an admin can save settings and disconnect', function () {
    $page = renderPageAs(true, 'pages/settings', ['canWrite' => true, 'enabledChecks' => ['Database'], 'hasHealthCheckSecret' => true]);

    expect(lockedLabels($page))->toBe([])
        ->and(postedActions($page))->toBe(['ohdear_disconnect', 'ohdear_save_health_endpoint', 'ohdear_save_health_checks', 'ohdear_save_debug'])
        ->and($page->query('//input[@disabled]')->length)->toBe(0);
});

test('a non-admin cannot start connecting the site', function (string $template, string $label, array $data) {
    $page = renderPageAs(false, $template, $data);

    expect(lockedLabels($page))->toBe([$label])
        ->and($page->query('//a[@href="https://ohdear.app/oauth/authorize"]')->length)->toBe(0)
        ->and($page->query('//a[contains(@href, "step=connect")]')->length)->toBe(0);
})->with([
    'account check' => ['onboarding/account-check', 'Yes, I have an account', []],
    'connect' => ['onboarding/connect', 'Continue with Oh Dear', ['authorizeUrl' => 'https://ohdear.app/oauth/authorize']],
]);

test('the server still refuses an admin-only action from a non-admin with a 403', function (string $action) {
    $GLOBALS['BE_USER'] = new BackendUserAuthentication(false);
    $request = (new ServerRequest('POST', '/typo3/module/site/ohdear'))->withParsedBody([
        $action => '1',
        'ohdear_token' => AbstractFormProtection::TOKEN,
        'check_id' => '11',
        'check_type' => 'uptime',
        'tab' => 'uptime',
        'ignore_url' => 'https://example.com/missing',
    ]);

    $response = (new DashboardController(new ModuleTemplateFactory(), new PageRenderer()))->handleRequest($request);

    expect($response->getStatusCode())->toBe(403)
        ->and((string) $response->getBody())->toBe('You do not have permission to perform this action.');
})->with([
    'ohdear_request_run',
    'ohdear_disable_check',
    'ohdear_enable_check',
    'ohdear_ignore_url',
    'ohdear_disconnect',
    'ohdear_save_health_endpoint',
    'ohdear_save_health_checks',
    'ohdear_save_debug',
]);

test('an admin gets past the permission check', function () {
    $GLOBALS['BE_USER'] = new BackendUserAuthentication(true);
    $request = (new ServerRequest('POST', '/typo3/module/site/ohdear'))->withParsedBody([
        'ohdear_request_run' => '1',
        'ohdear_token' => AbstractFormProtection::TOKEN,
        'check_id' => '0',
        'tab' => 'uptime',
    ]);

    $response = (new DashboardController(new ModuleTemplateFactory(), new PageRenderer()))->handleRequest($request);

    expect($response->getStatusCode())->toBe(303)
        ->and($response->getHeaderLine('Location'))->toContain('recheck=invalid');
});

test('the server still refuses to connect Oh Dear for a non-admin', function () {
    $GLOBALS['BE_USER'] = new BackendUserAuthentication(false);

    $response = (new DashboardController(new ModuleTemplateFactory(), new PageRenderer()))
        ->oauthCallback(new ServerRequest('GET', '/typo3/ohdear/oauth?code=abc&state=def'));

    expect($response->getStatusCode())->toBe(403);
});
