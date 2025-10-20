<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('results', function (Blueprint $table) {
            $table->id();
            $table->foreignId('passage_id')->constrained('passage')->onDelete('cascade');
            $table->decimal('wpm', 6, 2);
            $table->decimal('accuracy', 5, 2);
            $table->unsignedInteger('duration_ms');
            $table->json('keystrokes')->nullable();
            $table->string('source_ip', 45)->nullable();
            $table->string('user_agent', 255)->nullable();
            $table->timestamps();

            $table->index(['wpm', 'accuracy']);
            $table->index('duration_ms');
            $table->index('created_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('results');
    }
};
