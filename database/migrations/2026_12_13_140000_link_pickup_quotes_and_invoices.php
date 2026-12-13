<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('pickup_requests', function (Blueprint $table) {
            $table->unsignedInteger('quoted_amount')->nullable();
            $table->text('quote_note')->nullable();
            $table->unsignedInteger('quote_version')->default(0);
            $table->foreignId('quoted_by')->nullable()->constrained('users')->restrictOnDelete();
            $table->timestamp('quoted_at')->nullable();
            $table->timestamp('accepted_at')->nullable();
            $table->timestamp('cancelled_at')->nullable();
        });
        Schema::table('tagihans', function (Blueprint $table) {
            $table->foreignId('pickup_request_id')->nullable()->unique()->constrained()->restrictOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('tagihans', fn (Blueprint $table) => $table->dropConstrainedForeignId('pickup_request_id'));
        Schema::table('pickup_requests', function (Blueprint $table) {
            $table->dropConstrainedForeignId('quoted_by');
            $table->dropColumn(['quoted_amount', 'quote_note', 'quote_version', 'quoted_at', 'accepted_at', 'cancelled_at']);
        });
    }
};
