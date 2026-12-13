<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('collection_staff', function (Blueprint $table) {
            $table->id();
            $table->string('name', 100);
            $table->boolean('active')->default(true);
            $table->timestamps();
        });
        Schema::table('pickup_requests', function (Blueprint $table) {
            $table->foreignId('staff_id')->nullable()->constrained('collection_staff')->restrictOnDelete();
            $table->string('staff_name', 100)->nullable();
            $table->timestamp('scheduled_at')->nullable();
            $table->text('schedule_note')->nullable();
            $table->unsignedInteger('schedule_version')->default(0);
            $table->timestamp('collected_at')->nullable();
            $table->timestamp('completed_at')->nullable();
            $table->text('completion_note')->nullable();
            $table->index(['staff_id', 'scheduled_at']);
        });
        Schema::create('pickup_events', function (Blueprint $table) {
            $table->id();
            $table->foreignId('pickup_request_id')->constrained()->cascadeOnDelete();
            $table->foreignId('actor_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('kind', 40);
            $table->json('details')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('pickup_events');
        Schema::table('pickup_requests', function (Blueprint $table) {
            $table->dropConstrainedForeignId('staff_id');
            $table->dropColumn(['staff_name','scheduled_at','schedule_note','schedule_version','collected_at','completed_at','completion_note']);
        });
        Schema::dropIfExists('collection_staff');
    }
};
