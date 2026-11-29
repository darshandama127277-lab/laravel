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
        Schema::create('trainers', function (Blueprint $table) {
            $table->id();
            $table->string('full_name', 100);
            $table->string('phone', 30);
            $table->string('email', 150)->unique();
            $table->string('specialisation', 80);
            $table->decimal('experience_years', 4, 1)->default(0);
            $table->string('shift_start', 5);
            $table->string('shift_end', 5);
            $table->string('working_days', 64);
            $table->enum('compensation_type', ['salary', 'fee']);
            $table->decimal('monthly_amount', 10, 2);
            $table->enum('status', ['active', 'on_leave', 'inactive'])->default('active');
            $table->string('certifications', 255)->default('');
            $table->text('notes')->default('');
            $table->timestamps();

            $table->index('full_name');
            $table->index('specialisation');
            $table->index('experience_years');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('trainers');
    }
};
