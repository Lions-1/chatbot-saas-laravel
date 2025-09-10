<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('kb_documents', function (Blueprint $table) {
            $table->id();
            $table->foreignId('site_id')->constrained('sites')->onDelete('cascade');
            $table->enum('source_type', ['crawl', 'upload', 'api']);
            $table->text('url_or_path');
            $table->string('status')->default('pending');
            $table->string('lang', 10)->default('en');
            $table->string('hash', 64)->nullable();
            $table->timestamp('fetched_at')->nullable();
            $table->timestamps();
            
            $table->index(['site_id', 'source_type']);
            $table->index(['status']);
            $table->index(['hash']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('kb_documents');
    }
};
