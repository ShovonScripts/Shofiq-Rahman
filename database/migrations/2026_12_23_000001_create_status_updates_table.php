<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('status_updates', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->text('content')->nullable();
            $table->string('image')->nullable();
            $table->string('mood', 60)->nullable();
            $table->boolean('is_pinned')->default(false);
            $table->string('status', 20)->default('published'); // draft | published
            $table->timestamp('published_at')->nullable();
            $table->timestamps();

            $table->index(['status', 'is_pinned', 'published_at'], 'status_updates_feed_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('status_updates');
    }
};
