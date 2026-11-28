<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('secret_messages', function (Blueprint $table) {
            $table->id();
            $table->foreignId('family_id')->constrained('families')->cascadeOnDelete();
            $table->foreignId('event_id')->constrained('events')->cascadeOnDelete();
            $table->foreignId('draw_assignment_id')->nullable()->constrained('draw_assignments')->cascadeOnDelete();
            $table->foreignId('sender_member_id')->constrained('family_members')->cascadeOnDelete();
            $table->foreignId('recipient_member_id')->constrained('family_members')->cascadeOnDelete();
            $table->string('direction')->default('giver_to_receiver');
            $table->string('sender_alias')->default('Tu Amigo Secreto');
            $table->text('message');
            $table->boolean('is_read')->default(false);
            $table->dateTime('read_at')->nullable();
            $table->boolean('is_flagged')->default(false);
            $table->string('moderation_status')->default('approved');
            $table->timestamps();

            $table->index(['event_id', 'recipient_member_id', 'is_read']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('secret_messages');
    }
};
