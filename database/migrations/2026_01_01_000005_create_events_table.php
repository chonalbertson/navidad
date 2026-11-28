<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('events', function (Blueprint $table) {
            $table->id();
            $table->foreignId('family_id')->constrained('families')->cascadeOnDelete();
            $table->string('name');
            $table->string('slug');
            $table->string('event_type')->default('christmas');
            $table->text('description')->nullable();
            $table->string('cover_image_path')->nullable();
            $table->dateTime('celebration_date');
            $table->dateTime('opens_at')->nullable();
            $table->dateTime('registration_deadline')->nullable();
            $table->string('timezone')->default('America/Lima');
            $table->decimal('min_budget', 10, 2)->default(0);
            $table->decimal('max_budget', 10, 2)->default(100);
            $table->string('currency')->default('PEN');
            $table->integer('max_participants')->default(50);
            $table->string('status')->default('draft')->index();
            $table->json('restriction_settings')->nullable();
            $table->json('reveal_settings')->nullable();
            $table->boolean('is_locked')->default(false);
            $table->timestamps();
            $table->softDeletes();

            $table->unique(['family_id', 'slug']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('events');
    }
};
