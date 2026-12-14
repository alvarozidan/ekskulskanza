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
        Schema::create('ekskul_sessions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('academic_year_id')->constrained('academic_years')->restrictOnDelete();
            $table->foreignId('extracurricular_id')->constrained('extracurriculars')->restrictOnDelete();
            $table->date('tanggal');
            $table->unsignedSmallInteger('sesi_ke')->default(1);
            $table->text('materi_kegiatan')->nullable();
            $table->foreignId('created_by')->constrained('users')->restrictOnDelete();
            $table->timestamps();

            $table->unique(
                ['academic_year_id', 'extracurricular_id', 'tanggal', 'sesi_ke'],
                'uniq_session_period_ekskul_date_no'
            );
            $table->index(['extracurricular_id', 'tanggal']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('ekskul_sessions');
    }
};
