<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('plants', function (Blueprint $table) {
            $table->id();
            $table->string('common_name')->nullable();
            $table->string('scientific_name');
            $table->string('family')->nullable();
            $table->string('local_name')->nullable();
            $table->string('habit')->nullable();
            $table->text('regions')->nullable();
            $table->text('provinces')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('plants');
    }
};
