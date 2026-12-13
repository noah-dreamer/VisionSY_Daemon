<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * 校园图库单角水印设置：
 * - watermark_position：四角之一，默认右下角；旧记录由默认值补齐。
 * - watermark_text：可空，空值回退站点默认文字（VisionSY）。
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('media_resources', function (Blueprint $table) {
            $table->string('watermark_position', 20)
                ->default('bottom-right')
                ->after('is_system_managed');
            $table->string('watermark_text', 80)
                ->nullable()
                ->after('watermark_position');
        });
    }

    public function down(): void
    {
        Schema::table('media_resources', function (Blueprint $table) {
            $table->dropColumn(['watermark_position', 'watermark_text']);
        });
    }
};
