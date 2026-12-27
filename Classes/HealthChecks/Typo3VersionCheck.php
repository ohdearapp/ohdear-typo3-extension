<?php

/**
 * @copyright   (C) 2026 Oh Dear
 * @license     GNU General Public License version 2 or later; see LICENSE
 */

namespace OhDear\Typo3\HealthChecks;

use OhDear\Typo3\Store;
use Throwable;
use TYPO3\CMS\Core\Information\Typo3Version;
use TYPO3\CMS\Core\Utility\GeneralUtility;
use TYPO3\CMS\Install\Service\CoreVersionService;

/**
 * Reports the TYPO3 version, and whether a newer community patch release or a security update is out, from the release
 * information TYPO3 itself reads from get.typo3.org. That answer is kept for 12 hours, so the health endpoint does
 * not call get.typo3.org on every check.
 */
class Typo3VersionCheck implements HealthCheckInterface
{
    use HealthCheckResult;

    private const CACHE_KEY = 'ohdear_typo3_release_status';

    private const CACHE_SECONDS = 43200;

    public function name(): string
    {
        return 'Typo3Version';
    }

    public function label(): string
    {
        return 'TYPO3 Version';
    }

    public function run(): array
    {
        $version = (new Typo3Version())->getVersion();
        $status = $this->releaseStatus($version);

        if ($status === null) {
            return $this->buildResult('ok', 'Running TYPO3 '.$version.'. TYPO3 could not tell whether a newer release is out.', $version);
        }

        if (! $status['supported'] && $status['elts']) {
            return $this->buildResult('warning', 'TYPO3 '.$version.' no longer gets community security updates, only paid ELTS updates. Plan the upgrade to a supported LTS version.', $version.', ELTS only');
        }

        if (! $status['supported']) {
            return $this->buildResult('failed', 'TYPO3 '.$version.' no longer gets security updates. Upgrade to a supported LTS version.', $version.', unsupported');
        }

        if ($status['latest'] !== '' && $status['security']) {
            return $this->buildResult('failed', 'TYPO3 '.$status['latest'].' is a security update for TYPO3 '.$version.'. Update as soon as you can.', $version.', security update');
        }

        if ($status['latest'] !== '') {
            return $this->buildResult('warning', 'TYPO3 '.$status['latest'].' is available. This site runs '.$version.'.', $version.', update available');
        }

        return $this->buildResult('ok', 'Running TYPO3 '.$version.', the latest release.', $version);
    }

    /**
     * @return array{version: string, supported: bool, elts: bool, latest: string, security: bool}|null
     */
    private function releaseStatus(string $version): ?array
    {
        $cached = Store::get(self::CACHE_KEY);
        if (is_array($cached) && ($cached['version'] ?? '') === $version) {
            return $cached;
        }

        try {
            if (! class_exists(CoreVersionService::class)) {
                return null;
            }

            $service = GeneralUtility::makeInstance(CoreVersionService::class);
            if (! $service->isInstalledVersionAReleasedVersion()) {
                return null;
            }

            $release = $service->getYoungestCommunityPatchRelease();
            $newer = $service->isPatchReleaseSuitableForUpdate($release);
            $window = $service->getMaintenanceWindow();

            $status = [
                'version' => $version,
                'supported' => $window->isSupportedByCommunity(),
                'elts' => $window->isSupportedByElts(),
                'latest' => $newer ? $release->getVersion() : '',
                'security' => $newer && $service->isUpdateSecurityRelevant($release),
            ];
        } catch (Throwable $e) {
            return null;
        }

        Store::set(self::CACHE_KEY, $status, self::CACHE_SECONDS);

        return $status;
    }
}
