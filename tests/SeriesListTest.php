<?php

use PHPUnit\Framework\TestCase;

class SeriesListTest extends TestCase
{
    // Statuses are the whitelist for the REST endpoint, so they must not change by accident.
    public function test_statuses_contain_exactly_four_allowed_values(): void
    {
        $statuses = sl_statuses();

        $this->assertSame(['watching', 'watched', 'planned', 'dropped'], array_keys($statuses));
        $this->assertSame('Watching', $statuses['watching']);
        $this->assertArrayNotHasKey('favorite', $statuses); // favorite is a separate flag
    }
}
