<?php

namespace App\Imports;

use App\Models\ClassRoom;
use App\Models\Student;
use Illuminate\Validation\Rule;
use Maatwebsite\Excel\Concerns\SkipsEmptyRows;
use Maatwebsite\Excel\Concerns\ToModel;
use Maatwebsite\Excel\Concerns\WithBatchInserts;
use Maatwebsite\Excel\Concerns\WithHeadingRow;
use Maatwebsite\Excel\Concerns\WithValidation;

class StudentsSheetImport implements ToModel, WithHeadingRow, WithValidation, SkipsEmptyRows, WithBatchInserts
{
    /** @var array<string, int> */
    private array $classesByName = [];

    /** @var array<int, bool> */
    private array $classesById = [];

    /** @var array<string, int> */
    private array $seenNisRows = [];

    /** @var array<string, bool> */
    private array $duplicateNisSet = [];

    public function __construct()
    {
        foreach (ClassRoom::all(['id', 'name']) as $class) {
            $this->classesById[(int) $class->id] = true;
            $this->classesByName[strtolower(trim($class->name))] = (int) $class->id;
        }
    }

    public function isEmptyWhen(array $row): bool
    {
        $nis = isset($row['nis']) ? strtoupper(trim((string) $row['nis'])) : '';
        return $nis === 'CONTOH001';
    }

    public function prepareForValidation(array $data, int $index): array
    {
        $rawNis = isset($data['nis']) ? trim((string) $data['nis']) : '';
        if (strtoupper($rawNis) === 'CONTOH001') {
            return [];
        }

        $rawClass = $data['nama_kelas']
            ?? $data['kelas']
            ?? $data['id_kelas']
            ?? $data['class_id']
            ?? $data['class_room_id']
            ?? null;

        $resolvedClassId = null;

        if ($rawClass !== null && trim((string) $rawClass) !== '') {
            $rawClassStr = trim((string) $rawClass);
            $normalized = strtolower($rawClassStr);

            if (isset($this->classesByName[$normalized])) {
                $resolvedClassId = $this->classesByName[$normalized];
            } elseif (is_numeric($rawClassStr) && isset($this->classesById[(int) $rawClassStr])) {
                $resolvedClassId = (int) $rawClassStr;
            }
        }

        $rawName = $data['nama'] ?? $data['name'] ?? $data['nama_lengkap'] ?? null;
        $rawGender = $data['gender'] ?? $data['jenis_kelamin'] ?? $data['jk'] ?? null;
        $rawParentPhone = $data['no_hp_ortu'] ?? $data['parent_phone'] ?? $data['no_wa_ortu'] ?? $data['hp_ortu'] ?? null;

        if ($rawNis !== '') {
            $nisKey = strtolower($rawNis);
            if (isset($this->seenNisRows[$nisKey]) && $this->seenNisRows[$nisKey] !== $index) {
                $this->duplicateNisSet[$nisKey] = true;
            } else {
                $this->seenNisRows[$nisKey] = $index;
            }
        }

        $data['nis'] = $rawNis !== '' ? $rawNis : null;
        $data['nama'] = $rawName !== null && trim((string) $rawName) !== '' ? trim((string) $rawName) : null;
        $data['gender'] = $rawGender !== null && trim((string) $rawGender) !== '' ? strtoupper(trim((string) $rawGender)) : null;
        $data['parent_phone'] = $rawParentPhone !== null && trim((string) $rawParentPhone) !== '' ? trim((string) $rawParentPhone) : null;
        $data['resolved_class_id'] = $resolvedClassId;

        return $data;
    }

    public function rules(): array
    {
        return [
            'nis' => [
                'required',
                'string',
                'max:20',
                Rule::unique('students', 'nis'),
                function (string $attribute, mixed $value, \Closure $fail) {
                    $nisKey = strtolower(trim((string) $value));
                    if ($nisKey !== '' && isset($this->duplicateNisSet[$nisKey])) {
                        $fail("NIS {$value} tercatat ganda di dalam file Excel yang sama.");
                    }
                },
            ],
            'nama' => ['required', 'string', 'max:255'],
            'gender' => ['required', Rule::in(['L', 'P'])],
            'parent_phone' => ['nullable', 'string', 'max:25'],
            'resolved_class_id' => ['required', 'integer', Rule::exists('classes', 'id')],
        ];
    }

    public function customValidationMessages(): array
    {
        return [
            'nis.required' => 'Kolom NIS wajib diisi.',
            'nis.max' => 'Kolom NIS maksimal 20 karakter.',
            'nis.unique' => 'NIS :input sudah terdaftar di database.',
            'nama.required' => 'Kolom Nama wajib diisi.',
            'gender.required' => 'Kolom Gender wajib diisi (L atau P).',
            'gender.in' => 'Kolom Gender harus bernilai L atau P.',
            'resolved_class_id.required' => 'Nama Kelas / ID Kelas tidak ditemukan di master kelas.',
        ];
    }

    public function model(array $row)
    {
        return new Student([
            'nis' => $row['nis'],
            'name' => $row['nama'],
            'class_id' => $row['resolved_class_id'],
            'gender' => $row['gender'],
            'parent_phone' => $row['parent_phone'] ?? null,
            'is_alumni' => false,
        ]);
    }

    public function batchSize(): int
    {
        return 100;
    }
}
