<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('schedules')) {
            Schema::table('schedules', function (Blueprint $table) {
                if (! Schema::hasColumn('schedules', 'attachment_path')) {
                    $table->string('attachment_path')->nullable()->after('location');
                }
                if (! Schema::hasColumn('schedules', 'attachment_name')) {
                    $table->string('attachment_name')->nullable()->after('attachment_path');
                }
                if (! Schema::hasColumn('schedules', 'attachment_mime')) {
                    $table->string('attachment_mime')->nullable()->after('attachment_name');
                }
            });
        }

        if (Schema::hasTable('schedule_messages')) {
            Schema::table('schedule_messages', function (Blueprint $table) {
                if (! Schema::hasColumn('schedule_messages', 'attachment_path')) {
                    $table->string('attachment_path')->nullable()->after('content');
                }
                if (! Schema::hasColumn('schedule_messages', 'attachment_name')) {
                    $table->string('attachment_name')->nullable()->after('attachment_path');
                }
                if (! Schema::hasColumn('schedule_messages', 'attachment_mime')) {
                    $table->string('attachment_mime')->nullable()->after('attachment_name');
                }
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('schedules')) {
            Schema::table('schedules', function (Blueprint $table) {
                $columns = array_filter(
                    ['attachment_path', 'attachment_name', 'attachment_mime'],
                    fn (string $col) => Schema::hasColumn('schedules', $col)
                );
                if ($columns !== []) {
                    $table->dropColumn($columns);
                }
            });
        }

        if (Schema::hasTable('schedule_messages')) {
            Schema::table('schedule_messages', function (Blueprint $table) {
                $columns = array_filter(
                    ['attachment_path', 'attachment_name', 'attachment_mime'],
                    fn (string $col) => Schema::hasColumn('schedule_messages', $col)
                );
                if ($columns !== []) {
                    $table->dropColumn($columns);
                }
            });
        }
    }
};