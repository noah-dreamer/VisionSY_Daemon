<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('media_resources', fn (Blueprint $table) => $table->dropColumn('venue'));
    }

    public function down(): void
    {
        Schema::table('media_resources', fn (Blueprint $table) => $table->string('venue', 80)->nullable()->after('credit'));
    }
};
