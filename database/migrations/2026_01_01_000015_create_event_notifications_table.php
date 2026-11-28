<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('event_notifications', function (Blueprint $table) {
            $table->id();
            $table->foreignId('family_id')->constrained('families')->cascadeOnDelete();
            $table->foreignId('event_id')->nullable()->constrained('events')->cascadeOnDelete();
            $table->foreignId('family_member_id')->nullable()->constrained('family_members')->cascadeOnDelete();
            $table->string('channel')->default('whatsapp');
            $table->string('notification_type');
            $table->string('recipient_phone')->nullable();
            $table->string('template_name')->nullable();
            $table->json('payload')->nullable();
            $table->string('status')->default('pending');
            $table->string('external_message_id')->nullable();
            $table->text('error_message')->nullable();
            $table->dateTime('sent_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('event_notifications');
    }
};
