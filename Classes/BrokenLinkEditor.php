<?php

/**
 * @copyright   (C) 2026 Oh Dear
 * @license     GNU General Public License version 2 or later; see LICENSE
 */

namespace OhDear\Typo3;

use Throwable;
use TYPO3\CMS\Backend\Utility\BackendUtility;
use TYPO3\CMS\Core\DataHandling\DataHandler;
use TYPO3\CMS\Core\Utility\GeneralUtility;

/**
 * Edits or unlinks a broken link in the content element that holds it, and ignores a broken link in Oh Dear.
 *
 * Changes go through TYPO3's DataHandler, as a save in the backend does: permissions and workspaces apply, and the
 * element's History shows the change, so it can be undone from there.
 */
final class BrokenLinkEditor
{
    private LinkRewriter $links;

    public function __construct(
        private Settings $settings,
        ?LinkRewriter $links = null,
    ) {
        $this->links = $links ?? new LinkRewriter();
    }

    public function handleUnlinkLink(): void
    {
        [$id, $crawledUrl, $linkText] = $this->target();

        if ($id <= 0 || $crawledUrl === '') {
            $this->redirectBrokenLinks('unlink_invalid');

            return;
        }

        $ok = $this->rewrite($id, function (string $html) use ($crawledUrl, $linkText) {
            return $this->links->unlink($html, $crawledUrl, $linkText);
        });

        $this->redirectBrokenLinks($ok ? 'unlink_ok' : 'unlink_fail');
    }

    public function handleEditLink(): void
    {
        [$id, $crawledUrl, $linkText] = $this->target();
        $newUrl = self::cleanUrl(Request::post('replacement_url', 'raw'));

        if ($id <= 0 || $crawledUrl === '' || $newUrl === '') {
            $this->redirectBrokenLinks('edit_invalid');

            return;
        }

        $ok = $this->rewrite($id, function (string $html) use ($crawledUrl, $linkText, $newUrl) {
            return $this->links->replaceUrl($html, $crawledUrl, $linkText, $newUrl);
        });

        $this->redirectBrokenLinks($ok ? 'edit_ok' : 'edit_fail');
    }

    public function handleIgnoreUrl(): void
    {
        if (! Request::can(Request::ADMINISTER)) {
            Request::deny();
        }

        $ignoreUrl = self::cleanUrl(Request::post('ignore_url', 'raw'));
        if ($ignoreUrl === '') {
            $this->redirectBrokenLinks('ignore_invalid');

            return;
        }

        $client = $this->settings->createApiClient();
        $monitorId = $this->settings->getMonitorId();

        if (! $client || ! $monitorId) {
            $this->redirectBrokenLinks('ignore_conf');

            return;
        }

        $result = $client->post(
            'monitors/'.$monitorId.'/add-to-broken-links-whitelist',
            ['whitelistUrl' => $ignoreUrl],
        );

        if ($result['error'] !== null) {
            $this->redirectBrokenLinks(match ($result['error']['type'] ?? '') {
                'missing_scope' => 'ignore_readonly',
                'no_permission' => 'ignore_no_permission',
                default => 'ignore_fail',
            });

            return;
        }

        $this->redirectBrokenLinks('ignore_ok');
    }

    /**
     * @return array{0: int, 1: string, 2: string}
     */
    private function target(): array
    {
        if (Request::post('target_type', 'cmd') !== BrokenLinkLocator::TABLE) {
            return [0, '', ''];
        }

        return [
            Request::postInt('target_id'),
            self::cleanUrl(Request::post('crawled_url', 'raw')),
            Request::post('link_text'),
        ];
    }

    private function rewrite(int $id, callable $rewrite): bool
    {
        try {
            $row = BackendUtility::getRecord(BrokenLinkLocator::TABLE, $id);
            if (! is_array($row) || ! BrokenLinkLocator::canEdit($row)) {
                return false;
            }

            [$html, $matches] = $rewrite((string) $row[BrokenLinkLocator::FIELD]);
            if ($matches === 0) {
                return false;
            }

            $dataHandler = GeneralUtility::makeInstance(DataHandler::class);
            $dataHandler->start([BrokenLinkLocator::TABLE => [$id => [BrokenLinkLocator::FIELD => $html]]], []);
            $dataHandler->process_datamap();

            if ($dataHandler->errorLog !== []) {
                Log::error('Broken link change failed: '.implode(' ', $dataHandler->errorLog));

                return false;
            }

            return true;
        } catch (Throwable $e) {
            Log::error('Broken link change failed: '.$e->getMessage());
        }

        return false;
    }

    private static function cleanUrl(string $url): string
    {
        $url = trim($url);
        $scheme = parse_url($url, PHP_URL_SCHEME);
        if ($url === '' || (is_string($scheme) && ! in_array(strtolower($scheme), ['http', 'https', 'mailto'], true))) {
            return '';
        }

        return $url;
    }

    private function redirectBrokenLinks(string $status): void
    {
        Request::redirect(['tab' => 'broken-links', 'act' => $status]);
    }
}
