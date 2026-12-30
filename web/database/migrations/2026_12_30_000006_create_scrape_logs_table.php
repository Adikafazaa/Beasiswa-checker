<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('scrape_logs', function (Blueprint $table) {
            $table->id();
            $table->string('source_name', 200);
            $table->string('source_url', 500)->nullable();
            $table->unsignedInteger('items_found')->default(0);
            $table->unsignedInteger('items_inserted')->default(0);
            $table->unsignedInteger('items_updated')->default(0);
            $table->unsignedInteger('items_failed')->default(0);
            $table->string('status', 30)->default('SUCCESS');
            $table->text('error_message')->nullable();
            $table->timestamp('scraped_at')->useCurrent();

            $table->index(['source_name', 'scraped_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('scrape_logs');
    }
};
