<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('observations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('student_id')->constrained()->cascadeOnDelete();
            $table->string('category', 60);
            $table->text('description');
            $table->string('teacher_name')->nullable();
            $table->date('observation_date');
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->index(['student_id', 'observation_date']);
            $table->index('category');
            $table->index('observation_date');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('observations');
    }
};
