<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('plants', function (Blueprint $table) {
            $table->unsignedSmallInteger('suggested_duration')->nullable()->after('provinces');
            $table->string('suggested_frequency')->nullable()->after('suggested_duration');
            $table->text('usage_notes')->nullable()->after('suggested_frequency');
        });
    }

    public function down(): void
    {
        Schema::table('plants', function (Blueprint $table) {
            $table->dropColumn(['suggested_duration', 'suggested_frequency', 'usage_notes']);
        });
    }
};
