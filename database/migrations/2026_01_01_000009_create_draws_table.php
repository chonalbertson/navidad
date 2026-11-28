<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('draws', function (Blueprint $table) {
            $table->id();
            $table->foreignId('family_id')->constrained('families')->cascadeOnDelete();
            $table->foreignId('event_id')->constrained('events')->cascadeOnDelete();
            $table->integer('version_number')->default(1);
            $table->string('algorithm_version')->default('v1.0-csprng-backtrack-mrv');
            $table->string('status')->default('completed')->index();
            $table->integer('participants_count');
            $table->json('restrictions_snapshot')->nullable();
            $table->json('compatibility_stats')->nullable();
            $table->foreignId('executed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->dateTime('executed_at');
            $table->foreignId('annulled_by')->nullable()->constrained('users')->nullOnDelete();
            $table->dateTime('annulled_at')->nullable();
            $table->text('annulment_reason')->nullable();
            $table->string('verification_hash')->nullable();
            $table->timestamps();

            $table->index(['event_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('draws');
    }
};
