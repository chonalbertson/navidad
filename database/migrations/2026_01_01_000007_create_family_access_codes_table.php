<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('family_access_codes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('family_id')->constrained('families')->cascadeOnDelete();
            $table->foreignId('event_id')->constrained('events')->cascadeOnDelete();
            $table->foreignId('event_participant_id')->constrained('event_participants')->cascadeOnDelete();
            $table->foreignId('family_member_id')->constrained('family_members')->cascadeOnDelete();
            $table->string('code_prefix')->index();
            $table->string('code_hash')->unique();
            $table->text('plain_code_encrypted')->nullable();
            $table->string('status')->default('active')->index();
            $table->dateTime('expires_at')->nullable();
            $table->integer('failed_attempts')->default(0);
            $table->dateTime('locked_until')->nullable();
            $table->dateTime('last_used_at')->nullable();
            $table->string('last_ip')->nullable();
            $table->foreignId('generated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['event_id', 'family_member_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('family_access_codes');
    }
};
