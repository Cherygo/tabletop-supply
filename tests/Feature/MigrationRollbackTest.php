<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\DB;
use Tests\Support\CommittedDatabase;
use Tests\TestCase;

class MigrationRollbackTest extends TestCase
{
    use CommittedDatabase;

    public function test_every_migration_rolls_back_and_reapplies_on_an_empty_database(): void
    {
        // Other tests reuse one migrated schema per run, so the full down/up
        // path, including surviving PostgreSQL trigger functions, is checked here.
        $this->artisan('migrate:reset')->assertSuccessful();
        $this->assertSame(['migrations'], DB::table('pg_tables')->whereRaw('schemaname = current_schema()')->pluck('tablename')->all());
        $this->artisan('migrate')->assertSuccessful();
        $this->assertDatabaseCount('orders', 0);
    }
}
