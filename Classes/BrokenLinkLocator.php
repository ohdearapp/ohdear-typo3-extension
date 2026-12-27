<?php

/**
 * @copyright   (C) 2026 Oh Dear
 * @license     GNU General Public License version 2 or later; see LICENSE
 */

namespace OhDear\Typo3;

use Throwable;
use TYPO3\CMS\Backend\Utility\BackendUtility;
use TYPO3\CMS\Core\Database\Query\Restriction\DeletedRestriction;
use TYPO3\CMS\Core\Http\ServerRequest;
use TYPO3\CMS\Core\Routing\SiteMatcher;
use TYPO3\CMS\Core\Routing\SiteRouteResult;
use TYPO3\CMS\Core\Site\Entity\Site;
use TYPO3\CMS\Core\Type\Bitmask\Permission;
use TYPO3\CMS\Core\Utility\GeneralUtility;

/**
 * Finds the content element that holds a broken link, so the broken links page can offer to edit or unlink it.
 *
 * TYPO3 keeps rich text in the bodytext field of content elements. The element on the page Oh Dear found the link
 * on wins. Otherwise a link is only offered when exactly one element in the whole site holds it, so a change never
 * lands in the wrong place. Links in menus, page properties, typolink fields and templates get only Ignore.
 * An element the user may not edit is still offered. Its Edit URL and Unlink show locked.
 */
final class BrokenLinkLocator
{
    public const TABLE = 'tt_content';

    public const FIELD = 'bodytext';

    private const SEARCH_LIMIT = 20;

    private LinkRewriter $links;

    private array $cache = [];

    public function __construct(?LinkRewriter $links = null)
    {
        $this->links = $links ?? new LinkRewriter();
    }

    /**
     * @return array{type: string, id: int, label: string, shared: bool, isButton: bool, elsewhere: bool, editable: bool}|null
     */
    public function locate(string $foundOnUrl, string $brokenUrl): ?array
    {
        if ($brokenUrl === '') {
            return null;
        }

        $key = $foundOnUrl."\n".$brokenUrl;
        if (array_key_exists($key, $this->cache)) {
            return $this->cache[$key];
        }

        return $this->cache[$key] = self::pickTarget($this->findElements($brokenUrl), $this->pageIdForUrl($foundOnUrl));
    }

    /**
     * Picks the element to offer, first among those the user may edit.
     * When none of those fits, it picks among all elements.
     * That target is marked as not editable.
     * The page then shows Edit URL and Unlink locked, so users see they exist.
     *
     * @param  list<array{pid: int, editable: bool, target: array}>  $matches
     * @return array{type: string, id: int, label: string, shared: bool, isButton: bool, elsewhere: bool, editable: bool}|null
     */
    public static function pickTarget(array $matches, int $foundOnPage): ?array
    {
        $editable = array_values(array_filter($matches, static fn(array $match): bool => $match['editable']));
        $target = self::pickFrom($editable, $foundOnPage);
        if ($target !== null) {
            return $target + ['editable' => true];
        }

        $target = self::pickFrom($matches, $foundOnPage);
        if ($target === null) {
            return null;
        }

        return ['editable' => false] + $target;
    }

    /**
     * @param  list<array{pid: int, editable: bool, target: array}>  $matches
     */
    private static function pickFrom(array $matches, int $foundOnPage): ?array
    {
        foreach ($foundOnPage > 0 ? $matches : [] as $match) {
            if ($match['pid'] === $foundOnPage) {
                return ['elsewhere' => false] + $match['target'];
            }
        }

        return count($matches) === 1 ? $matches[0]['target'] : null;
    }

    /**
     * @return list<array{pid: int, editable: bool, target: array}>
     */
    private function findElements(string $brokenUrl): array
    {
        try {
            $queryBuilder = Store::connection(self::TABLE)->createQueryBuilder();
            $queryBuilder->getRestrictions()->removeAll()->add(GeneralUtility::makeInstance(DeletedRestriction::class));

            $conditions = [];
            foreach ($this->links->searchNeedles($brokenUrl) as $needle) {
                $conditions[] = $queryBuilder->expr()->like(
                    self::FIELD,
                    $queryBuilder->createNamedParameter('%'.$queryBuilder->escapeLikeWildcards($needle).'%'),
                );
            }

            $rows = $queryBuilder
                ->select('uid', 'pid', 'header', self::FIELD)
                ->from(self::TABLE)
                ->where($queryBuilder->expr()->or(...$conditions))
                ->setMaxResults(self::SEARCH_LIMIT)
                ->executeQuery()
                ->fetchAllAssociative();
        } catch (Throwable $e) {
            Log::error('Broken link search failed: '.$e->getMessage());

            return [];
        }

        $matches = [];
        foreach ($rows as $row) {
            if (! $this->links->contains((string) $row[self::FIELD], $brokenUrl)) {
                continue;
            }

            $matches[] = ['pid' => (int) $row['pid'], 'editable' => self::canEdit($row), 'target' => self::target($row)];
        }

        return $matches;
    }

    /**
     * Whether the backend user may change this element: content editing on its page, and the element itself.
     */
    public static function canEdit(array $row): bool
    {
        $user = Request::user();
        if ($user === null) {
            return false;
        }

        if ($user->isAdmin()) {
            return true;
        }

        if (! $user->check('tables_modify', self::TABLE)) {
            return false;
        }

        $page = BackendUtility::getRecord('pages', (int) $row['pid']);
        if (! is_array($page) || ! $user->doesUserHaveAccess($page, Permission::CONTENT_EDIT)) {
            return false;
        }

        $record = BackendUtility::getRecord(self::TABLE, (int) $row['uid']);

        return is_array($record) && $user->recordEditAccessInternals(self::TABLE, $record);
    }

    private static function target(array $row): array
    {
        $header = trim((string) $row['header']);
        $page = BackendUtility::getRecord('pages', (int) $row['pid'], 'title');
        $pageTitle = trim((string) ($page['title'] ?? ''));

        return [
            'type' => self::TABLE,
            'id' => (int) $row['uid'],
            'label' => 'the '.($header !== '' ? '“'.$header.'” ' : '').'content element'.($pageTitle !== '' ? ' on the “'.$pageTitle.'” page' : ''),
            'shared' => false,
            'isButton' => false,
            'elsewhere' => true,
        ];
    }

    /**
     * The page a URL of this installation renders, through TYPO3's own routing, so slugs, languages and route
     * enhancers resolve the way the frontend resolves them.
     */
    private function pageIdForUrl(string $url): int
    {
        if ($url === '') {
            return 0;
        }

        try {
            $request = new ServerRequest($url, 'GET');
            $routeResult = GeneralUtility::makeInstance(SiteMatcher::class)->matchRequest($request);
            if (! $routeResult instanceof SiteRouteResult) {
                return 0;
            }

            $site = $routeResult->getSite();
            if (! $site instanceof Site) {
                return 0;
            }

            return $site->getRouter()->matchRequest($request, $routeResult)->getPageId();
        } catch (Throwable $e) {
            return 0;
        }
    }
}
