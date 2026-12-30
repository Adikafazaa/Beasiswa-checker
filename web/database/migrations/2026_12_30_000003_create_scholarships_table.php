<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('scholarships', function (Blueprint $table) {
            $table->id();
            $table->string('slug', 120)->unique();
            $table->string('source_url', 500)->nullable()->unique();
            $table->string('name', 200);
            $table->string('provider', 200);
            $table->string('funding_type', 30)->default('FULLY_FUNDED')->index();
            $table->json('target_degrees');
            $table->json('eligible_countries');
            $table->unsignedTinyInteger('max_age')->nullable();
            $table->decimal('min_gpa', 3, 2)->default(0)->index();
            $table->decimal('min_ielts', 3, 1)->nullable();
            $table->unsignedSmallInteger('min_toefl_ibt')->nullable();
            $table->unsignedSmallInteger('min_toefl_itp')->nullable();
            $table->unsignedSmallInteger('min_duolingo')->nullable();
            $table->unsignedSmallInteger('min_toeic')->nullable();
            $table->decimal('min_work_exp_years', 4, 1)->default(0);
            $table->boolean('requires_leadership')->default(false);
            $table->boolean('requires_publications')->default(false);
            $table->json('priority_fields')->nullable();
            $table->date('deadline_date')->nullable()->index();
            $table->text('description')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('scholarships');
    }
};
