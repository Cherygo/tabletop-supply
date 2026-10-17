<?php

namespace App\Services;

use Illuminate\Database\Migrations\Migrator;
use Illuminate\Encryption\Encrypter;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Throwable;

class ReleaseReadiness
{
    /** @return array<string, bool> */
    public function checks(): array
    {
        $database = $this->succeeds(fn () => DB::select('SELECT 1'));
        $schema = $database && $this->succeeds(function (): void {
            $migrator = app(Migrator::class);
            $files = array_keys($migrator->getMigrationFiles(database_path('migrations')));
            if (array_diff($files, $migrator->getRepository()->getRan())) {
                throw new \RuntimeException('Pending migrations.');
            }
            // Include the database-backed runtime dependencies, even before any jobs exist.
            foreach (['jobs', 'failed_jobs', 'sessions', 'cache', 'cache_locks'] as $table) {
                DB::table($table)->limit(1)->get();
            }
        });

        return [
            'database' => $database,
            'schema' => $schema,
            'public_storage' => $this->storage('public'),
            'private_storage' => $this->storage('local'),
            'assets' => $this->assets(),
            'application_key' => $this->applicationKey(),
            'debug_disabled' => ! app()->isProduction() || ! config('app.debug'),
        ];
    }

    private function applicationKey(): bool
    {
        $key = (string) config('app.key');
        if (str_starts_with($key, 'base64:')) {
            $key = base64_decode(substr($key, 7), true);
        }

        return is_string($key) && Encrypter::supported($key, config('app.cipher'));
    }

    private function storage(string $disk): bool
    {
        return $this->succeeds(function () use ($disk): void {
            $storage = Storage::disk($disk);
            $path = '.readiness-'.bin2hex(random_bytes(8));
            try {
                if (! $storage->put($path, 'ready') || $storage->get($path) !== 'ready') {
                    throw new \RuntimeException('Storage probe failed.');
                }
            } finally {
                $storage->delete($path);
            }
        });
    }

    private function assets(): bool
    {
        return $this->succeeds(function (): void {
            $path = config('release.manifest_path');
            $manifest = json_decode(file_get_contents($path), true, flags: JSON_THROW_ON_ERROR);
            if (! isset($manifest['resources/js/app.js'], $manifest['resources/css/app.css'])) {
                throw new \RuntimeException('Missing application assets.');
            }
            foreach ($manifest as $asset) {
                if (! is_file(dirname($path).'/'.$asset['file'])) {
                    throw new \RuntimeException('Missing compiled file.');
                }
            }
        });
    }

    private function succeeds(callable $check): bool
    {
        try {
            $check();

            return true;
        } catch (Throwable) {
            return false;
        }
    }
}
