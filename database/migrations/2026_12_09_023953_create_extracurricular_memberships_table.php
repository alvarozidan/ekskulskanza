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
        Schema::create('extracurricular_memberships', function (Blueprint $table) {
            $table->id();
            $table->foreignId('academic_year_id')->constrained('academic_years')->restrictOnDelete();
            $table->foreignId('extracurricular_id')->constrained('extracurriculars')->restrictOnDelete();
            $table->foreignId('student_id')->constrained('students')->restrictOnDelete();
            $table->string('predikat', 5)->nullable();
            $table->text('deskripsi')->nullable();
            $table->string('status_keanggotaan', 15)->default('aktif'); // aktif | keluar
            $table->timestamps();

            $table->unique(
                ['academic_year_id', 'extracurricular_id', 'student_id'],
                'uniq_membership_period_ekskul_student'
            );
            $table->index(['extracurricular_id', 'academic_year_id'], 'idx_membership_ekskul_period');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('extracurricular_memberships');
    }
};
