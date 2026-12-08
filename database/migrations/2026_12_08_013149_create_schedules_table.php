<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('schedules', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('title');
            $table->text('notes')->nullable();
            $table->dateTime('starts_at');
            $table->dateTime('ends_at')->nullable();
            $table->dateTime('remind_at')->nullable();
            $table->string('location')->nullable();
            $table->string('category')->default('general');
            $table->unsignedTinyInteger('urgency')->default(3); // 1-5
            $table->unsignedTinyInteger('importance')->default(3); // 1-5
            $table->unsignedInteger('priority_score')->default(50);
            $table->string('priority_level')->default('medium'); // high, medium, low
            $table->string('status')->default('pending'); // pending, completed, snoozed, cancelled
            $table->timestamp('reminded_at')->nullable();
            $table->timestamps();

            $table->index(['user_id', 'starts_at']);
            $table->index(['user_id', 'priority_score']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('schedules');
    }
};