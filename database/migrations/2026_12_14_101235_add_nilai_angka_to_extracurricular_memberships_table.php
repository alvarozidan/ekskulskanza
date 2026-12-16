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
        Schema::table('extracurricular_memberships', function (Blueprint $table) {
            $table->decimal('nilai_angka', 5, 2)->nullable()->after('student_id');
        });
    }

    public function down(): void
    {
        Schema::table('extracurricular_memberships', function (Blueprint $table) {
            $table->dropColumn('nilai_angka');
        });
    }
};
