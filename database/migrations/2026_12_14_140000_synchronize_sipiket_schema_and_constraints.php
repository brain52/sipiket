<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    private function hasIndex(string $table, string $indexName): bool
    {
        foreach (Schema::getIndexes($table) as $idx) {
            if (strtolower($idx['name']) === strtolower($indexName)) {
                return true;
            }
        }
        return false;
    }

    private function hasColumnIndex(string $table, array $columns, ?bool $unique = null): bool
    {
        foreach (Schema::getIndexes($table) as $idx) {
            if ($idx['columns'] === $columns && ($unique === null || $idx['unique'] === $unique)) {
                return true;
            }
        }
        return false;
    }

    private function findForeignKey(string $table, string $column): ?array
    {
        foreach (Schema::getForeignKeys($table) as $fk) {
            if ($fk['columns'] === [$column]) {
                return $fk;
            }
        }
        return null;
    }

    public function up(): void
    {
        // 1. Sinkronisasi tabel users (kolom role dengan default aman 'guru')
        Schema::table('users', function (Blueprint $table) {
            if (!Schema::hasColumn('users', 'role')) {
                $table->string('role', 20)->default('guru')->after('name');
            } else {
                $table->string('role', 20)->default('guru')->change();
            }
        });

        // 2. Sinkronisasi tabel classes (kolom user_id Wali Kelas, FK SET NULL, unique user_id & name)
        if (Schema::hasColumn('classes', 'user_id')) {
            // Bersihkan user_id yatim yang tidak ada di tabel users
            $validUserIds = DB::table('users')->pluck('id')->all();
            if (empty($validUserIds)) {
                DB::table('classes')->whereNotNull('user_id')->update(['user_id' => null]);
            } else {
                DB::table('classes')->whereNotNull('user_id')->whereNotIn('user_id', $validUserIds)->update(['user_id' => null]);
            }

            // Pastikan 1 akun guru hanya memegang maksimal 1 kelas (pertahankan kelas pertama)
            $assigned = DB::table('classes')->whereNotNull('user_id')->orderBy('id')->get(['id', 'user_id']);
            $seenUsers = [];
            foreach ($assigned as $row) {
                if (isset($seenUsers[$row->user_id])) {
                    DB::table('classes')->where('id', $row->id)->update(['user_id' => null]);
                } else {
                    $seenUsers[$row->user_id] = true;
                }
            }

            Schema::table('classes', function (Blueprint $table) {
                $table->unsignedBigInteger('user_id')->nullable()->change();
            });
        } else {
            Schema::table('classes', function (Blueprint $table) {
                $table->unsignedBigInteger('user_id')->nullable()->after('level');
            });
        }

        $classesFk = $this->findForeignKey('classes', 'user_id');
        Schema::table('classes', function (Blueprint $table) use ($classesFk) {
            if (!$this->hasColumnIndex('classes', ['user_id'], true)) {
                $table->unique('user_id', 'classes_user_id_unique');
            }
            if (!$this->hasColumnIndex('classes', ['name'], true)) {
                $table->unique('name', 'classes_name_unique');
            }
            if ($classesFk === null) {
                $table->foreign('user_id', 'classes_user_id_foreign')
                    ->references('id')->on('users')->nullOnDelete();
            }
        });

        // 3. Sinkronisasi tabel students (perlebar name ke 255, tambah is_alumni & index)
        Schema::table('students', function (Blueprint $table) {
            $table->string('name', 255)->change();
            if (!Schema::hasColumn('students', 'is_alumni')) {
                $table->boolean('is_alumni')->default(false)->after('class_id');
            }
        });

        Schema::table('students', function (Blueprint $table) {
            if (!$this->hasIndex('students', 'students_is_alumni_class_id_index')) {
                $table->index(['is_alumni', 'class_id'], 'students_is_alumni_class_id_index');
            }
            if (!$this->hasIndex('students', 'students_name_index')) {
                $table->index('name', 'students_name_index');
            }
        });

        // 4. Perlebar violations.violation_type ke TEXT & guest_books.institution menjadi nullable
        Schema::table('violations', function (Blueprint $table) {
            $table->text('violation_type')->change();
        });

        Schema::table('guest_books', function (Blueprint $table) {
            $table->string('institution', 255)->nullable()->change();
        });

        // 5. Bersihkan data PJJ 'Hadir' dari tabel ketidakhadiran absences & sinkronkan FK + is_archived
        DB::table('absences')->whereRaw('LOWER(status) = ?', ['hadir'])->delete();

        $staffFkTables = [
            'absences' => 'user_id',
            'latenesses' => 'handled_by',
            'violations' => 'handled_by',
            'student_permits' => 'handler_id',
        ];

        foreach ($staffFkTables as $tableName => $colName) {
            $fk = $this->findForeignKey($tableName, $colName);
            if ($fk !== null) {
                Schema::table($tableName, function (Blueprint $table) use ($fk, $colName) {
                    if (!empty($fk['name'])) {
                        $table->dropForeign($fk['name']);
                    } else {
                        $table->dropForeign([$colName]);
                    }
                });
            }

            Schema::table($tableName, function (Blueprint $table) use ($tableName, $colName) {
                $table->unsignedBigInteger($colName)->nullable()->change();
                if (!Schema::hasColumn($tableName, 'is_archived')) {
                    $table->boolean('is_archived')->default(false);
                }
            });

            Schema::table($tableName, function (Blueprint $table) use ($tableName, $colName) {
                $table->foreign($colName, "{$tableName}_{$colName}_foreign")
                    ->references('id')->on('users')->nullOnDelete();
            });
        }

        // 6. Tambahkan unique & composite index untuk integritas dan performa query
        Schema::table('absences', function (Blueprint $table) {
            if (!$this->hasColumnIndex('absences', ['student_id', 'date'], true)) {
                $table->unique(['student_id', 'date'], 'absences_student_id_date_unique');
            }
            if (!$this->hasIndex('absences', 'absences_is_archived_date_index')) {
                $table->index(['is_archived', 'date'], 'absences_is_archived_date_index');
            }
        });

        Schema::table('latenesses', function (Blueprint $table) {
            if (!$this->hasIndex('latenesses', 'latenesses_is_archived_date_index')) {
                $table->index(['is_archived', 'date'], 'latenesses_is_archived_date_index');
            }
        });

        Schema::table('violations', function (Blueprint $table) {
            if (!$this->hasIndex('violations', 'violations_is_archived_date_index')) {
                $table->index(['is_archived', 'date'], 'violations_is_archived_date_index');
            }
        });

        Schema::table('student_permits', function (Blueprint $table) {
            if (!$this->hasIndex('student_permits', 'student_permits_is_archived_created_at_index')) {
                $table->index(['is_archived', 'created_at'], 'student_permits_is_archived_created_at_index');
            }
        });

        Schema::table('teacher_attendances', function (Blueprint $table) {
            if (!$this->hasColumnIndex('teacher_attendances', ['user_id', 'date'], true)) {
                $table->unique(['user_id', 'date'], 'teacher_attendances_user_id_date_unique');
            }
            if (!$this->hasIndex('teacher_attendances', 'teacher_attendances_date_status_index')) {
                $table->index(['date', 'status'], 'teacher_attendances_date_status_index');
            }
        });
    }

    public function down(): void
    {
        Schema::table('teacher_attendances', function (Blueprint $table) {
            if ($this->hasIndex('teacher_attendances', 'teacher_attendances_user_id_date_unique')) {
                $table->dropUnique('teacher_attendances_user_id_date_unique');
            }
            if ($this->hasIndex('teacher_attendances', 'teacher_attendances_date_status_index')) {
                $table->dropIndex('teacher_attendances_date_status_index');
            }
        });

        Schema::table('student_permits', function (Blueprint $table) {
            if ($this->hasIndex('student_permits', 'student_permits_is_archived_created_at_index')) {
                $table->dropIndex('student_permits_is_archived_created_at_index');
            }
        });

        Schema::table('violations', function (Blueprint $table) {
            if ($this->hasIndex('violations', 'violations_is_archived_date_index')) {
                $table->dropIndex('violations_is_archived_date_index');
            }
        });

        Schema::table('latenesses', function (Blueprint $table) {
            if ($this->hasIndex('latenesses', 'latenesses_is_archived_date_index')) {
                $table->dropIndex('latenesses_is_archived_date_index');
            }
        });

        Schema::table('absences', function (Blueprint $table) {
            if ($this->hasIndex('absences', 'absences_student_id_date_unique')) {
                $table->dropUnique('absences_student_id_date_unique');
            }
            if ($this->hasIndex('absences', 'absences_is_archived_date_index')) {
                $table->dropIndex('absences_is_archived_date_index');
            }
        });
    }
};
