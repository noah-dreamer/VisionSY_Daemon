<?php

namespace App\Console\Commands;

use App\Models\DatabaseBackup;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Symfony\Component\Process\Process;

class ReconcileRestoredBackupsCommand extends Command
{
    protected $signature = 'visionsy:reconcile-restored-backups
                            {--restored : Required acknowledgement; run only with restored application workers stopped}';

    protected $description = 'Reconcile database backups interrupted by a restore';

    public function handle(): int
    {
        if (! $this->option('restored')) {
            $this->error('Refusing to run without --restored; stop restored application workers first.');

            return self::FAILURE;
        }

        $completed = $failed = 0;

        foreach (DatabaseBackup::whereIn('status', ['pending', 'running'])->get() as $backup) {
            $path = $backup->path();
            $size = is_file($path) ? filesize($path) : 0;
            $valid = false;

            if ($size > 0) {
                try {
                    $process = new Process(['gzip', '-t', '--', $path]);
                    $process->setTimeout(120);
                    $process->run();
                    $valid = $process->isSuccessful();
                } catch (\Throwable) {
                    $valid = false;
                }
            }

            if ($valid) {
                $backup->update([
                    'status' => 'completed',
                    'size_bytes' => $size,
                    'finished_at' => now(),
                    'error' => null,
                ]);
                $completed++;
            } else {
                $backup->update([
                    'status' => 'failed',
                    'error' => '恢复过程被中断，备份文件缺失或损坏，请重新创建备份。',
                    'finished_at' => now(),
                ]);
                $failed++;
            }
        }

        $jobIds = DB::table('jobs')
            ->get(['id', 'payload'])
            ->filter(function ($job) {
                $payload = json_decode($job->payload, true);

                return is_array($payload)
                    && ($payload['displayName'] ?? null) === 'App\\Jobs\\Management\\CreateDatabaseBackup';
            })
            ->pluck('id');
        $removed = $jobIds->isEmpty() ? 0 : DB::table('jobs')->whereIn('id', $jobIds)->delete();

        $this->line("completed={$completed} failed={$failed} jobs_removed={$removed}");

        return self::SUCCESS;
    }
}
