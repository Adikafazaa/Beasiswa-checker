<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('user_profiles', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->unique()->constrained()->cascadeOnDelete();
            $table->unsignedTinyInteger('age');
            $table->string('target_degree', 20);
            $table->decimal('gpa', 3, 2);
            $table->string('major_field', 100);
            $table->decimal('ielts_score', 3, 1)->nullable();
            $table->unsignedSmallInteger('toefl_ibt_score')->nullable();
            $table->unsignedSmallInteger('toefl_itp_score')->nullable();
            $table->unsignedSmallInteger('duolingo_score')->nullable();
            $table->unsignedSmallInteger('toeic_score')->nullable();
            $table->decimal('work_exp_years', 4, 1)->default(0);
            $table->unsignedSmallInteger('publications_count')->default(0);
            $table->unsignedSmallInteger('leadership_roles_count')->default(0);
            $table->boolean('has_community_service')->default(false);
            $table->json('target_countries')->nullable();
            $table->longText('last_ai_analysis')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('user_profiles');
    }
};
