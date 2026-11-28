<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('event_participants', function (Blueprint $table) {
            $table->id();
            $table->foreignId('family_id')->constrained('families')->cascadeOnDelete();
            $table->foreignId('event_id')->constrained('events')->cascadeOnDelete();
            $table->foreignId('family_member_id')->constrained('family_members')->cascadeOnDelete();
            $table->string('status')->default('confirmed')->index();
            $table->dateTime('confirmed_at')->nullable();
            $table->boolean('has_revealed')->default(false);
            $table->dateTime('first_revealed_at')->nullable();
            $table->integer('reveal_count')->default(0);
            $table->text('notes')->nullable();
            $table->timestamps();

            $table->unique(['event_id', 'family_member_id']);
            $table->index(['family_id', 'event_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('event_participants');
    }
};
