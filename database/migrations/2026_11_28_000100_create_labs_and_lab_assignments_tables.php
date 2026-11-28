<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('labs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('site_id')->constrained('sites')->cascadeOnDelete();
            $table->unsignedTinyInteger('lab_number');
            $table->string('name', 100);
            $table->unsignedSmallInteger('pc_count')->default(20);
            $table->unsignedTinyInteger('grid_columns')->default(5);
            $table->unsignedInteger('staff_id')->nullable();
            $table->timestamps();

            $table->foreign('staff_id')->references('user_id')->on('users')->nullOnDelete();

            $table->unique(['site_id', 'lab_number']);
            $table->unique(['site_id', 'staff_id']);
        });

        Schema::create('lab_assignments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('site_id')->constrained('sites')->cascadeOnDelete();
            $table->foreignId('lab_id')->constrained('labs')->cascadeOnDelete();
            $table->unsignedInteger('user_id');
            $table->unsignedSmallInteger('pc_number')->nullable();
            $table->unsignedInteger('assigned_by')->nullable();
            $table->timestamps();

            $table->foreign('user_id')->references('user_id')->on('users')->cascadeOnDelete();
            $table->foreign('assigned_by')->references('user_id')->on('users')->nullOnDelete();

            $table->unique(['site_id', 'user_id']);
            $table->unique(['lab_id', 'pc_number']);
        });

        Schema::table('tasks', function (Blueprint $table) {
            $table->foreignId('lab_id')->nullable()->after('site_id')->constrained('labs')->nullOnDelete();
            $table->unsignedSmallInteger('pc_number')->nullable()->after('lab_id');
        });
    }

    public function down(): void
    {
        Schema::table('tasks', function (Blueprint $table) {
            $table->dropForeign(['lab_id']);
            $table->dropColumn(['lab_id', 'pc_number']);
        });

        Schema::dropIfExists('lab_assignments');
        Schema::dropIfExists('labs');
    }
};
