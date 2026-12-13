<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('service_tariffs', function (Blueprint $table) {
            $table->id();
            $table->unsignedInteger('monthly_amount')->nullable();
            $table->unsignedInteger('organic_amount')->nullable();
            $table->unsignedInteger('recyclable_amount')->nullable();
            $table->unsignedInteger('mixed_amount')->nullable();
            $table->unsignedInteger('bulky_amount')->nullable();
            $table->text('note')->nullable();
            $table->unsignedInteger('version')->default(0);
            $table->foreignId('updated_by')->nullable()->constrained('users')->restrictOnDelete();
            $table->timestamps();
        });
    }
    public function down(): void { Schema::dropIfExists('service_tariffs'); }
};
