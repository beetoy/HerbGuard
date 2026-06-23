<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('notifications', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->onDelete('cascade');
            $table->string('type'); // 'intake_created', 'daily_reminder', 'intake_ending', 'intake_ended'
            $table->string('title');
            $table->text('message');
            $table->string('herb_name')->nullable();
            $table->foreignId('intake_id')->nullable()->constrained('intakes')->onDelete('cascade');
            $table->timestamp('read_at')->nullable();
            $table->timestamp('scheduled_for')->nullable(); // For scheduled notifications
            $table->timestamps();

            $table->index('user_id');
            $table->index('read_at');
            $table->index('scheduled_for');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('notifications');
    }
};
