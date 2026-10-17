<?php

namespace App\Console\Commands;

use App\Services\ReleaseReadiness;
use Illuminate\Console\Command;

class CheckReleaseReadiness extends Command
{
    protected $signature = 'release:check';

    protected $description = 'Check database, migrations, storage, built assets and runtime configuration';

    public function handle(ReleaseReadiness $readiness): int
    {
        $checks = $readiness->checks();
        $this->line(json_encode($checks, JSON_THROW_ON_ERROR));

        return in_array(false, $checks, true) ? self::FAILURE : self::SUCCESS;
    }
}
