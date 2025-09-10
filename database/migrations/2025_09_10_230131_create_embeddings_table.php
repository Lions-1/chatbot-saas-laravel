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
        Schema::create('embeddings', function (Blueprint $table) {
            $table->id();
            $table->foreignId('chunk_id')->constrained('kb_chunks')->onDelete('cascade');
            $table->json('vector_json');
            $table->integer('dim');
            $table->string('provider', 50)->default('openai');
            $table->timestamps();
            
            $table->index(['chunk_id']);
            $table->index(['provider']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('embeddings');
    }
};
