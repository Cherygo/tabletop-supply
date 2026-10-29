<?php

namespace Tests\Support;

use Illuminate\Support\Facades\DB;

/**
 * Runs tests/Support/writer.php in separate PHP processes, each with its own
 * PostgreSQL connection. A locking writer holds its row lock until PostgreSQL
 * reports that the competing writer is waiting for it, so every race really
 * contends instead of relying on a fixed sleep outlasting process start-up.
 */
trait RunsConcurrentWriters
{
    /** @param  array{0: string, 1: int}  $lock  model alias and key, e.g. ['variant', 5] */
    private function lockingWriter(array $packet, array $lock): array
    {
        // The competitor boots while this writer acquires its lock; it waits for its packet.
        $competitor = $this->startWriter();
        $writer = $this->send($this->startWriter(), [...$packet, 'lock' => $lock]);
        $line = trim((string) fgets($writer['pipes'][1]));
        if (! preg_match('/^locked (\d+)$/', $line, $match)) {
            $this->fail('The locking writer did not acquire its lock: '.$line.stream_get_contents($writer['pipes'][2]));
        }
        $writer['backend_pid'] = (int) $match[1];
        $writer['competitor'] = $competitor;

        return $writer;
    }

    private function competingWriter(array $packet, array $holder): array
    {
        $writer = $this->send($holder['competitor'], $packet);
        fclose($writer['pipes'][0]);
        $deadline = microtime(true) + 15;
        while (! DB::selectOne('SELECT EXISTS (SELECT 1 FROM pg_stat_activity WHERE ? = ANY(pg_blocking_pids(pid))) AS waiting', [$holder['backend_pid']])->waiting) {
            if (! proc_get_status($writer['process'])['running'] || microtime(true) > $deadline) {
                $this->fail('The competing writer never waited for the held lock: '.stream_get_contents($writer['pipes'][1]).stream_get_contents($writer['pipes'][2]));
            }
            usleep(2000);
        }
        fwrite($holder['pipes'][0], "release\n");
        fclose($holder['pipes'][0]);

        return $writer;
    }

    private function writerResult(array $writer): array
    {
        $output = stream_get_contents($writer['pipes'][1]);
        $errors = stream_get_contents($writer['pipes'][2]);
        fclose($writer['pipes'][1]);
        fclose($writer['pipes'][2]);
        $this->assertSame(0, proc_close($writer['process']), $errors.$output);

        return json_decode(trim($output), true, flags: JSON_THROW_ON_ERROR);
    }

    private function startWriter(): array
    {
        $process = proc_open([PHP_BINARY, base_path('tests/Support/writer.php')], [['pipe', 'r'], ['pipe', 'w'], ['pipe', 'w']], $pipes, base_path());
        $this->assertIsResource($process);
        stream_set_timeout($pipes[1], 15);

        return ['process' => $process, 'pipes' => $pipes];
    }

    private function send(array $writer, array $packet): array
    {
        fwrite($writer['pipes'][0], json_encode(['connection' => config('database.connections.pgsql'), 'store' => config('store'), 'lock' => null, ...$packet], JSON_THROW_ON_ERROR)."\n");

        return $writer;
    }
}
