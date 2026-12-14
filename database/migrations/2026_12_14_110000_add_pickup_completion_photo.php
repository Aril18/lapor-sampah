<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('pickup_requests', fn (Blueprint $table) => $table->string('completion_photo_path')->nullable());
    }
    public function down(): void
    {
        Schema::table('pickup_requests', fn (Blueprint $table) => $table->dropColumn('completion_photo_path'));
    }
};
