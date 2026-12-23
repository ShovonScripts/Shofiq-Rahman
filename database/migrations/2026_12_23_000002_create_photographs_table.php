<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('photographs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('title');
            $table->text('caption')->nullable();
            $table->string('image');
            $table->string('location', 160)->nullable();
            $table->date('taken_at')->nullable();
            $table->boolean('is_featured')->default(false);
            $table->string('status', 20)->default('published'); // draft | published
            $table->timestamps();

            $table->index(['status', 'is_featured', 'id'], 'photographs_gallery_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('photographs');
    }
};
