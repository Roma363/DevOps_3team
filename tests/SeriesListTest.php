<?php

use PHPUnit\Framework\TestCase;

class SeriesListTest extends TestCase
{
    // Statuses are the whitelist for the REST endpoint, so they must not change by accident.
    public function test_statuses_contain_exactly_four_allowed_values(): void
    {
        // exact match: order, labels, and no 'favorite' (it is a separate flag)
        $this->assertSame([
            'watching' => 'Watching',
            'watched'  => 'Watched',
            'planned'  => 'Planned',
            'dropped'  => 'Dropped',
        ], sl_statuses());
    }
}
