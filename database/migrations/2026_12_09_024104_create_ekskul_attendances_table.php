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
        Schema::create('ekskul_attendances', function (Blueprint $table) {
            $table->id();
            $table->foreignId('session_id')->constrained('ekskul_sessions')->cascadeOnDelete();
            $table->foreignId('membership_id')->constrained('extracurricular_memberships')->restrictOnDelete();
            $table->char('status', 1);                  // H | S | I | A
            $table->string('catatan')->nullable();
            $table->timestamps();

            $table->unique(['session_id', 'membership_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('ekskul_attendances');
    }
};
