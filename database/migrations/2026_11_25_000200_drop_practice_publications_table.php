<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::dropIfExists('practice_publications');
    }

    public function down(): void
    {
        Schema::create('practice_publications', function (Blueprint $table) {
            $table->id();
            $table->foreignId('problem_bank_id')->constrained('problem_bank')->cascadeOnDelete();
            $table->foreignId('problem_id')->nullable()->constrained('problems')->nullOnDelete();
            $table->string('version', 40);
            $table->timestamp('published_at');
            $table->timestamp('unpublished_at')->nullable();
            $table->unsignedInteger('published_by')->nullable();
            $table->foreign('published_by')->references('user_id')->on('users')->nullOnDelete();
            $table->string('source_snapshot_hash', 64);
            $table->timestamps();

            $table->index(['problem_bank_id', 'unpublished_at']);
            $table->index('unpublished_at');
        });
    }
};
