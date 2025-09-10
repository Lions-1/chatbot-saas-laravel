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
        Schema::create('kb_chunks', function (Blueprint $table) {
            $table->id();
            $table->foreignId('doc_id')->constrained('kb_documents')->onDelete('cascade');
            $table->integer('ordinal');
            $table->text('text_md');
            $table->integer('tokens')->nullable();
            $table->string('lang', 10)->default('en');
            $table->timestamps();
            
            $table->index(['doc_id', 'ordinal']);
            $table->index(['lang']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('kb_chunks');
    }
};
