<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('family_relationships', function (Blueprint $table) {
            $table->id();
            $table->foreignId('family_id')->constrained('families')->cascadeOnDelete();
            $table->foreignId('member_id')->constrained('family_members')->cascadeOnDelete();
            $table->foreignId('related_member_id')->constrained('family_members')->cascadeOnDelete();
            $table->string('relationship_type');
            $table->boolean('is_direct')->default(true);
            $table->boolean('is_verified')->default(true);
            $table->string('notes')->nullable();
            $table->timestamps();

            $table->unique(['family_id', 'member_id', 'related_member_id', 'relationship_type'], 'fam_rel_unique');
            $table->index(['family_id', 'member_id']);
            $table->index(['family_id', 'related_member_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('family_relationships');
    }
};
