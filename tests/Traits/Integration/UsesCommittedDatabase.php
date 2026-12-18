<?php

namespace Tests\Traits\Integration;

use Illuminate\Foundation\Testing\DatabaseTruncation;

trait UsesCommittedDatabase
{
    use DatabaseTruncation;

    // Tests that commit, change the schema or open other connections cannot run inside a transaction.
    public function refreshDatabase(): void
    {
        $this->beforeApplicationDestroyed(fn () => $this->truncateTablesForAllConnections());
    }
}
