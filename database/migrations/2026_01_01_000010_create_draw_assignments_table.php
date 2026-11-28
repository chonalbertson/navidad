<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('draw_assignments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('family_id')->constrained('families')->cascadeOnDelete();
            $table->foreignId('event_id')->constrained('events')->cascadeOnDelete();
            $table->foreignId('draw_id')->constrained('draws')->cascadeOnDelete();
            $table->foreignId('giver_participant_id')->constrained('event_participants')->cascadeOnDelete();
            $table->foreignId('receiver_participant_id')->constrained('event_participants')->cascadeOnDelete();
            $table->foreignId('giver_member_id')->constrained('family_members')->cascadeOnDelete();
            $table->foreignId('receiver_member_id')->constrained('family_members')->cascadeOnDelete();
            $table->boolean('is_revealed')->default(false);
            $table->dateTime('revealed_at')->nullable();
            $table->string('revealed_ip')->nullable();
            $table->timestamps();

            $table->unique(['draw_id', 'giver_member_id'], 'draw_unique_giver');
            $table->unique(['draw_id', 'receiver_member_id'], 'draw_unique_receiver');
            $table->unique(['draw_id', 'giver_participant_id'], 'draw_unique_giver_part');
            $table->unique(['draw_id', 'receiver_participant_id'], 'draw_unique_receiver_part');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('draw_assignments');
    }
};
