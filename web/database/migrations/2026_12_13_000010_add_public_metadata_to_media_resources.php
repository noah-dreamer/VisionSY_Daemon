<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * 校园宣传选片用的可选公开元数据。
 * 这些字段只能由上传者/管理员手工填写，绝不从上传账号、系统路径或
 * EXIF/GPS 推断；shot_date 是独立的人工校正值，不覆盖 taken_at。
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('media_resources', function (Blueprint $table) {
            $table->string('credit', 60)->nullable()->after('description');
            $table->string('venue', 80)->nullable()->after('credit');
            $table->date('shot_date')->nullable()->after('venue');
        });
    }

    public function down(): void
    {
        Schema::table('media_resources', function (Blueprint $table) {
            $table->dropColumn(['credit', 'venue', 'shot_date']);
        });
    }
};
