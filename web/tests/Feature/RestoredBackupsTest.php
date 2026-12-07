<?php
namespace Tests\Feature;

use App\Jobs\Management\CreateDatabaseBackup;
use App\Models\DatabaseBackup;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class RestoredBackupsTest extends TestCase
{
    use RefreshDatabase;
    public function test_offline_reconciliation_requires_acknowledgement_and_only_reconciles_interrupted_backups(): void
    {
        $valid = DatabaseBackup::create(['status'=>'running']);
        $missing = DatabaseBackup::create(['status'=>'pending']);
        $complete = DatabaseBackup::create(['status'=>'completed']);
        $dir = dirname($valid->path());if (! is_dir($dir)) {mkdir($dir, 0700, true);}
        file_put_contents($valid->path(), gzencode('CREATE TABLE fixture (id int);'));
        $row = ['queue'=>'default','attempts'=>1,'reserved_at'=>time(),'available_at'=>time(),'created_at'=>time()];
        $backupJob = DB::table('jobs')->insertGetId($row + ['payload'=>json_encode(['displayName'=>CreateDatabaseBackup::class])]);
        $otherJob = DB::table('jobs')->insertGetId($row + ['payload'=>json_encode(['displayName'=>'OtherJob'])]);
        try {
            $this->artisan('visionsy:reconcile-restored-backups')->assertFailed();
            $this->assertSame('running', $valid->fresh()->status);
            $this->assertDatabaseHas('jobs', ['id'=>$backupJob]);
            $this->artisan('visionsy:reconcile-restored-backups', ['--restored'=>true])->assertSuccessful();
            $this->assertSame('completed', $valid->fresh()->status);
            $this->assertSame(filesize($valid->path()), $valid->fresh()->size_bytes);
            $this->assertSame('failed', $missing->fresh()->status);
            $this->assertSame('completed', $complete->fresh()->status);
            $this->assertDatabaseMissing('jobs', ['id'=>$backupJob]);
            $this->assertDatabaseHas('jobs', ['id'=>$otherJob]);
            $this->artisan('visionsy:reconcile-restored-backups', ['--restored'=>true])
                ->expectsOutput('completed=0 failed=0 jobs_removed=0')->assertSuccessful();
        } finally {@unlink($valid->path());}
    }
}
