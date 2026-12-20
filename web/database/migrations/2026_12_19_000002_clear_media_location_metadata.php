<?php

use App\Support\MediaLocationFilter;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::table('media_resources')->select('id', 'metadata')->whereNotNull('metadata')
            ->chunkById(100, function ($rows) {
                foreach ($rows as $row) {
                    $tags = json_decode($row->metadata, true, 512, JSON_THROW_ON_ERROR);
                    if (! is_array($tags)) {
                        continue;
                    }
                    $clean = MediaLocationFilter::strip($tags);
                    if ($clean !== $tags) {
                        DB::table('media_resources')->where('id', $row->id)
                            ->update(['metadata' => json_encode($clean, JSON_THROW_ON_ERROR)]);
                    }
                }
            });
    }

    public function down(): void
    {
        // Removed location tags cannot be reconstructed from the database.
    }
};
