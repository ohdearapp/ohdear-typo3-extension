<?php

/**
 * @copyright   (C) 2026 Oh Dear
 * @license     GNU General Public License version 2 or later; see LICENSE
 */

namespace OhDear\Typo3\HealthChecks;

use OhDear\Typo3\Html;
use Throwable;
use TYPO3\CMS\Core\Core\Environment;

class DiskSpaceCheck implements HealthCheckInterface
{
    use HealthCheckResult;

    public function name(): string
    {
        return 'DiskSpace';
    }

    public function label(): string
    {
        return 'Free Disk Space';
    }

    public function run(): array
    {
        try {
            if (! function_exists('disk_free_space')) {
                return $this->buildResult('warning', 'disk_free_space() is not available.', 'Error');
            }

            $freeSpace = @disk_free_space(Environment::getProjectPath());

            if ($freeSpace === false) {
                return $this->buildResult('warning', 'Unable to determine free disk space.', 'Error');
            }

            $ok = $freeSpace > 100 * 1024 * 1024;

            return $this->buildResult(
                $ok ? 'ok' : 'warning',
                'Free space: '.Html::sizeFormat($freeSpace),
                Html::sizeFormat($freeSpace).' free'
            );
        } catch (Throwable $e) {
            return $this->buildResult('warning', 'Error checking disk space: '.$e->getMessage(), 'Error');
        }
    }
}
