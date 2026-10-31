<?php

namespace Tests\Support;

use Illuminate\Foundation\Testing\RefreshDatabaseState;
use Illuminate\Support\Facades\DB;

/**
 * Committed fixtures for tests that need independent PostgreSQL connections.
 * The schema is migrated once per run and every table is emptied afterwards,
 * leaving the database clean for the transaction-wrapped tests that follow.
 */
trait CommittedDatabase
{
    protected function setUpCommittedDatabase(): void
    {
        if (! RefreshDatabaseState::$migrated) {
            $this->artisan('migrate:fresh');
            RefreshDatabaseState::$migrated = true;
        }
    }

    protected function tearDownCommittedDatabase(): void
    {
        $this->assertStringStartsWith('tabletop_supply_test', DB::connection()->getDatabaseName());
        $quote = fn (string $table): string => '"'.str_replace('"', '""', $table).'"';
        $pending = DB::table('pg_tables')->whereRaw('schemaname = current_schema()')->where('tablename', '!=', 'migrations')->pluck('tablename');
        // Immutable tables reject DELETE, so only those holding rows are truncated.
        $immutable = DB::table('pg_trigger')->join('pg_class', 'pg_class.oid', '=', 'pg_trigger.tgrelid')->where('tgisinternal', false)->whereRaw('tgtype & 8 = 8')->pluck('relname');
        $statements = $immutable->filter(fn (string $table) => DB::table($table)->exists())->map(fn (string $table) => 'TRUNCATE '.$quote($table).' CASCADE');
        // DELETE avoids TRUNCATE's per-relation file swap. Referencing tables go
        // first so no foreign-key action rewrites an immutable row.
        $references = collect(DB::select("SELECT child.relname AS child, parent.relname AS parent FROM pg_constraint JOIN pg_class child ON child.oid = conrelid JOIN pg_class parent ON parent.oid = confrelid WHERE contype = 'f' AND conrelid <> confrelid"));
        $pending = $pending->diff($immutable)->values();
        while ($pending->isNotEmpty()) {
            $next = $pending->first(fn (string $table) => ! $references->contains(fn ($reference) => $reference->parent === $table && $pending->contains($reference->child))) ?? $pending->first();
            $statements->push('DELETE FROM '.$quote($next));
            $pending = $pending->reject(fn (string $table) => $table === $next)->values();
        }
        DB::unprepared($statements->implode('; '));
    }
}
