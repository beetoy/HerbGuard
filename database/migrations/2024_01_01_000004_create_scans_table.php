<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('scans', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->onDelete('cascade');
            $table->foreignId('plant_id')->nullable()->constrained()->onDelete('set null');
            $table->string('scanned_name');
            $table->string('scientific_name')->nullable();
            $table->float('confidence')->default(0);
            $table->string('image_path');
            $table->text('medicinal_use')->nullable();
            $table->boolean('found_in_database')->default(false);
            $table->json('scan_data')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('scans');
    }
};
