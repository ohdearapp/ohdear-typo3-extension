<?php

use OhDear\Typo3\MaintenancePeriods;

test('it lists the most recent maintenance periods first and marks the running one active', function () {
    $now = strtotime('2026-06-01 12:00:00');
    $periods = [
        ['id' => 1, 'name' => 'Old', 'starts_at' => '2026-01-01 10:00:00', 'ends_at' => '2026-01-01 11:00:00'],
        ['id' => 3, 'name' => 'Now', 'starts_at' => '2026-06-01 11:30:00', 'ends_at' => '2026-06-01 12:30:00'],
        ['id' => 2, 'name' => 'Spring', 'starts_at' => '2026-03-01 10:00:00', 'ends_at' => '2026-03-01 11:00:00'],
    ];

    expect(MaintenancePeriods::latest($periods, 2, $now))->toBe([
        ['id' => '3', 'name' => 'Now', 'starts_at' => '2026-06-01 11:30:00', 'ends_at' => '2026-06-01 12:30:00', 'active' => 'Yes'],
        ['id' => '2', 'name' => 'Spring', 'starts_at' => '2026-03-01 10:00:00', 'ends_at' => '2026-03-01 11:00:00', 'active' => 'No'],
    ]);
});

test('it ignores entries that are not periods', function () {
    expect(MaintenancePeriods::latest(['nope', null], 5, time()))->toBe([]);
});
