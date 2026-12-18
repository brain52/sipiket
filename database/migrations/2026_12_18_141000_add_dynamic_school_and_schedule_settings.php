<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('settings', function (Blueprint $table) {
            if (!Schema::hasColumn('settings', 'school_address')) {
                $table->string('school_address', 255)
                    ->nullable()
                    ->default('Jl. Jemb. Besi II No.26, Kec. Tambora, DKI Jakarta 11320')
                    ->after('app_name');
            }
            if (!Schema::hasColumn('settings', 'school_city')) {
                $table->string('school_city', 100)
                    ->nullable()
                    ->default('Jakarta')
                    ->after('school_address');
            }
            if (!Schema::hasColumn('settings', 'principal_name')) {
                $table->string('principal_name', 150)
                    ->nullable()
                    ->after('school_city');
            }
            if (!Schema::hasColumn('settings', 'principal_nip')) {
                $table->string('principal_nip', 50)
                    ->nullable()
                    ->after('principal_name');
            }
            if (!Schema::hasColumn('settings', 'teacher_late_time')) {
                $table->string('teacher_late_time', 8)
                    ->default('07:00')
                    ->after('max_radius');
            }
        });
    }

    public function down(): void
    {
        Schema::table('settings', function (Blueprint $table) {
            $cols = array_filter(
                ['school_address', 'school_city', 'principal_name', 'principal_nip', 'teacher_late_time'],
                fn ($c) => Schema::hasColumn('settings', $c)
            );
            if (!empty($cols)) {
                $table->dropColumn($cols);
            }
        });
    }
};
