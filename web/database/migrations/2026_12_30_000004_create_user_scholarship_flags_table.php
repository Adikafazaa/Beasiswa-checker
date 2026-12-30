<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('user_scholarship_flags', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('scholarship_id')->constrained()->cascadeOnDelete();
            $table->boolean('is_bookmarked')->default(false);
            $table->string('priority_level', 20)->default('MEDIUM');
            $table->string('application_status', 20)->default('UNMARKED');
            $table->text('personal_notes')->nullable();
            $table->timestamps();

            $table->unique(['user_id', 'scholarship_id']);
            $table->index(['user_id', 'is_bookmarked']);
            $table->index(['user_id', 'application_status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('user_scholarship_flags');
    }
};
