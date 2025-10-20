<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    
    public function up(): void
    {
        Schema::create('passage', function (Blueprint $table) {
            $table->id();
            $table->string('title');
            $table->text('content');
            $table->unsignedSmallInteger('word_count');
            $table->unsignedMediumInteger('char_count');
            $table->timestamps();

            $table->index('word_count');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('passage');
    }
};
