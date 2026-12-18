<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // 1. Tambahkan kolom Nomor WA Orang Tua/Wali pada tabel students
        Schema::table('students', function (Blueprint $table) {
            if (!Schema::hasColumn('students', 'parent_phone')) {
                $table->string('parent_phone', 25)->nullable()->after('gender');
            }
        });

        // 2. Tambahkan konfigurasi Tahun Ajaran Aktif & Sakelar Poin/Ambang Sanksi pada tabel settings
        Schema::table('settings', function (Blueprint $table) {
            if (!Schema::hasColumn('settings', 'current_academic_year')) {
                $table->string('current_academic_year', 20)->default('2026/2027')->after('app_name');
            }
            if (!Schema::hasColumn('settings', 'show_violation_points')) {
                $table->boolean('show_violation_points')->default(false)->after('max_radius');
            }
            if (!Schema::hasColumn('settings', 'sp1_threshold')) {
                $table->unsignedInteger('sp1_threshold')->default(25)->after('show_violation_points');
            }
            if (!Schema::hasColumn('settings', 'sp2_threshold')) {
                $table->unsignedInteger('sp2_threshold')->default(50)->after('sp1_threshold');
            }
            if (!Schema::hasColumn('settings', 'sp3_threshold')) {
                $table->unsignedInteger('sp3_threshold')->default(75)->after('sp2_threshold');
            }
            if (!Schema::hasColumn('settings', 'bk_threshold')) {
                $table->unsignedInteger('bk_threshold')->default(100)->after('sp3_threshold');
            }
        });

        // 3. Buat tabel Master Jenis Pelanggaran Tata Tertib (violation_categories)
        if (!Schema::hasTable('violation_categories')) {
            Schema::create('violation_categories', function (Blueprint $table) {
                $table->id();
                $table->string('name', 150);
                $table->string('level', 20)->default('Ringan'); // Ringan, Sedang, Berat
                $table->unsignedInteger('points')->default(0);
                $table->string('default_action', 255)->nullable();
                $table->boolean('is_active')->default(true);
                $table->timestamps();
            });

            $now = now();
            DB::table('violation_categories')->insert([
                [
                    'name' => 'Atribut Seragam Tidak Lengkap',
                    'level' => 'Ringan',
                    'points' => 5,
                    'default_action' => 'Teguran lisan dan perapihan atribut seragam.',
                    'is_active' => true,
                    'created_at' => $now,
                    'updated_at' => $now,
                ],
                [
                    'name' => 'Terlambat Masuk Kelas Setelah Jam Istirahat',
                    'level' => 'Ringan',
                    'points' => 5,
                    'default_action' => 'Peringatan lisan dan pembinaan oleh guru piket.',
                    'is_active' => true,
                    'created_at' => $now,
                    'updated_at' => $now,
                ],
                [
                    'name' => 'Membolos Saat Jam Pelajaran Berlangsung',
                    'level' => 'Sedang',
                    'points' => 25,
                    'default_action' => 'Pemanggilan siswa, pembinaan Wali Kelas/BK, dan pemberitahuan orang tua.',
                    'is_active' => true,
                    'created_at' => $now,
                    'updated_at' => $now,
                ],
                [
                    'name' => 'Merokok / Membawa Rokok atau Vape di Lingkungan Sekolah',
                    'level' => 'Berat',
                    'points' => 50,
                    'default_action' => 'Penyitaan barang bukti, pemanggilan orang tua, dan pembinaan BK.',
                    'is_active' => true,
                    'created_at' => $now,
                    'updated_at' => $now,
                ],
                [
                    'name' => 'Berkelahi / Perundungan (Bullying) Antar Siswa',
                    'level' => 'Berat',
                    'points' => 75,
                    'default_action' => 'Penanganan Kesiswaan & BK serta pemanggilan orang tua/wali.',
                    'is_active' => true,
                    'created_at' => $now,
                    'updated_at' => $now,
                ],
            ]);
        }

        // 4. Tambahkan kolom academic_year pada 4 tabel transaksi & relasi kategori pada violations
        $activeYear = DB::table('settings')->value('current_academic_year') ?: '2026/2027';

        foreach (['absences', 'latenesses', 'violations', 'student_permits'] as $tableName) {
            Schema::table($tableName, function (Blueprint $table) use ($tableName) {
                if (!Schema::hasColumn($tableName, 'academic_year')) {
                    $table->string('academic_year', 20)->nullable()->index("{$tableName}_academic_year_index");
                }
            });

            DB::table($tableName)->whereNull('academic_year')->update([
                'academic_year' => $activeYear,
            ]);
        }

        Schema::table('violations', function (Blueprint $table) {
            if (!Schema::hasColumn('violations', 'violation_category_id')) {
                $table->unsignedBigInteger('violation_category_id')->nullable()->after('student_id');
                $table->foreign('violation_category_id', 'violations_category_id_foreign')
                    ->references('id')
                    ->on('violation_categories')
                    ->nullOnDelete();
            }
        });
    }

    public function down(): void
    {
        if (Schema::hasColumn('violations', 'violation_category_id')) {
            Schema::table('violations', function (Blueprint $table) {
                $table->dropForeign('violations_category_id_foreign');
                $table->dropColumn('violation_category_id');
            });
        }

        Schema::dropIfExists('violation_categories');

        foreach (['absences', 'latenesses', 'violations', 'student_permits'] as $tableName) {
            if (Schema::hasColumn($tableName, 'academic_year')) {
                Schema::table($tableName, function (Blueprint $table) use ($tableName) {
                    $table->dropIndex("{$tableName}_academic_year_index");
                    $table->dropColumn('academic_year');
                });
            }
        }

        Schema::table('settings', function (Blueprint $table) {
            $cols = array_filter(
                ['current_academic_year', 'show_violation_points', 'sp1_threshold', 'sp2_threshold', 'sp3_threshold', 'bk_threshold'],
                fn ($c) => Schema::hasColumn('settings', $c)
            );
            if (!empty($cols)) {
                $table->dropColumn($cols);
            }
        });

        if (Schema::hasColumn('students', 'parent_phone')) {
            Schema::table('students', function (Blueprint $table) {
                $table->dropColumn('parent_phone');
            });
        }
    }
};
