<?php

/**
 * @copyright   (C) 2026 Oh Dear
 * @license     GNU General Public License version 2 or later; see LICENSE
 */

namespace OhDear\Typo3\HealthChecks;

use OhDear\Typo3\Store;
use Throwable;
use TYPO3\CMS\Core\Utility\ExtensionManagementUtility;

/**
 * Warns when Scheduler tasks fall behind, which usually means the cron job that runs `typo3 scheduler:run` stopped,
 * or when a task failed on its last run.
 */
class SchedulerCheck implements HealthCheckInterface
{
    use HealthCheckResult;

    private const TABLE = 'tx_scheduler_task';

    private const OVERDUE_AFTER_SECONDS = 600;

    public function name(): string
    {
        return 'Scheduler';
    }

    public function label(): string
    {
        return 'Scheduler';
    }

    public function run(): array
    {
        try {
            if (! ExtensionManagementUtility::isLoaded('scheduler')) {
                return $this->buildResult('skipped', 'The Scheduler extension is not installed.', 'Not installed');
            }

            $tasks = Store::connection(self::TABLE)
                ->select(['nextexecution', 'lastexecution_failure'], self::TABLE, ['disable' => 0, 'deleted' => 0])
                ->fetchAllAssociative();

            if ($tasks === []) {
                return $this->buildResult('ok', 'No Scheduler tasks are enabled.', 'No tasks');
            }

            $overdueBefore = time() - self::OVERDUE_AFTER_SECONDS;
            $overdue = count(array_filter($tasks, static fn(array $task) => (int) $task['nextexecution'] > 0 && (int) $task['nextexecution'] < $overdueBefore));
            $failing = count(array_filter($tasks, static fn(array $task) => trim((string) $task['lastexecution_failure']) !== ''));

            if ($overdue > 0) {
                return $this->buildResult(
                    'warning',
                    $overdue.' of '.count($tasks).' Scheduler tasks are overdue. Check that a cron job runs "typo3 scheduler:run" every few minutes.',
                    'Delayed'
                );
            }

            if ($failing > 0) {
                return $this->buildResult(
                    'warning',
                    $failing.' of '.count($tasks).' Scheduler tasks failed on their last run. See System → Scheduler for the error.',
                    'Failing'
                );
            }

            return $this->buildResult('ok', 'Scheduler tasks are running normally.', 'Running');
        } catch (Throwable $e) {
            return $this->buildResult('warning', 'Error checking the Scheduler: '.$e->getMessage(), 'Error');
        }
    }
}
