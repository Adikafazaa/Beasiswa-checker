<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('user_match_history', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('scholarship_id')->constrained()->cascadeOnDelete();
            $table->decimal('overall_fit_score', 5, 2);
            $table->string('quadrant', 20);
            $table->decimal('academic_score', 5, 2)->default(0);
            $table->decimal('language_score', 5, 2)->default(0);
            $table->decimal('experience_score', 5, 2)->default(0);
            $table->decimal('portfolio_score', 5, 2)->default(0);
            $table->boolean('is_eligible')->default(true);
            $table->timestamp('calculated_at')->useCurrent();

            $table->index(['user_id', 'calculated_at']);
            $table->index(['user_id', 'quadrant']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('user_match_history');
    }
};
