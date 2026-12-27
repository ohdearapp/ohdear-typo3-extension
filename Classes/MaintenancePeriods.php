<?php

/**
 * @copyright   (C) 2026 Oh Dear
 * @license     GNU General Public License version 2 or later; see LICENSE
 */

namespace OhDear\Typo3;

/**
 * The rows `drush ohdear:maintenance` prints: the most recent maintenance periods first.
 */
final class MaintenancePeriods
{
    /**
     * @param  array<array-key, mixed>  $periods  as the API or the MCP tool gives them
     * @return list<array{id: string, name: string, starts_at: string, ends_at: string, active: string}>
     */
    public static function latest(array $periods, int $count, int $now): array
    {
        $periods = array_values(array_filter($periods, 'is_array'));
        usort($periods, static fn(array $a, array $b) => strcmp((string) ($b['starts_at'] ?? ''), (string) ($a['starts_at'] ?? '')));

        return array_map(static function (array $period) use ($now) {
            $endsAt = (string) ($period['ends_at'] ?? '');
            $endsAtTime = $endsAt !== '' ? strtotime($endsAt) : false;

            return [
                'id' => (string) ($period['id'] ?? ''),
                'name' => (string) ($period['name'] ?? ''),
                'starts_at' => (string) ($period['starts_at'] ?? ''),
                'ends_at' => $endsAt,
                'active' => $endsAtTime !== false && $endsAtTime > $now ? 'Yes' : 'No',
            ];
        }, array_slice($periods, 0, $count));
    }
}
