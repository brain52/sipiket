<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Student;
use App\Models\Absence;
use App\Models\ClassRoom;

class ReportController extends Controller
{
    public function index(Request $request)
    {
        // 1. Tangkap semua inputan dari form filter
        $action = $request->input('action', 'filter'); // Cek tombol apa yang diklik
        $type = $request->input('type', 'keterlambatan'); // Cek jenis laporan
        $startDate = $request->input('start_date', now()->startOfMonth()->format('Y-m-d'));
        $endDate = $request->input('end_date', now()->format('Y-m-d'));
        $classId = $request->input('class_id', 'semua');

        // 2. Jika tombol yang diklik adalah PDF atau EXCEL, lempar ke fungsinya masing-masing
        if ($action == 'pdf') {
            return $this->print($request);
        } elseif ($action == 'excel') {
            return $this->excel($request);
        }

        // 3. Tarik semua data kelas untuk dropdown
        $classes = \App\Models\ClassRoom::orderBy('level', 'asc')->orderBy('name', 'asc')->get();

        // 4. Siapkan penampung data kosong
        $latenesses = collect();
        $violations = collect();
        $absences = collect();

        // 5. Cek Jenis Laporan dan Tarik Data Sesuai Filter
        if ($type == 'keterlambatan') {
            $query = \App\Models\Lateness::with(['student.classRoom', 'handler'])
                ->whereBetween('date', [$startDate, $endDate]);
            if ($classId != 'semua') {
                $query->whereHas('student', function ($q) use ($classId) {
                    $q->where('class_id', $classId);
                });
            }
            $latenesses = $query->orderBy('date', 'desc')->get();
        } elseif ($type == 'pelanggaran') {
            $query = \App\Models\Violation::with(['student.classRoom', 'handler'])
                ->whereBetween('date', [$startDate, $endDate]);
            if ($classId != 'semua') {
                $query->whereHas('student', function ($q) use ($classId) {
                    $q->where('class_id', $classId);
                });
            }
            $violations = $query->orderBy('date', 'desc')->get();
        } elseif ($type == 'absen') {
            $query = \App\Models\Absence::with(['student.classRoom', 'handler'])
                ->whereBetween('date', [$startDate, $endDate]);
            if ($classId != 'semua') {
                $query->whereHas('student', function ($q) use ($classId) {
                    $q->where('class_id', $classId);
                });
            }
            $absences = $query->orderBy('date', 'desc')->get();
        }

        // 6. Lempar data ke tampilan Web
        return view('reports.index', compact('classes', 'latenesses', 'violations', 'absences', 'startDate', 'endDate'));
    }

    public function print(Request $request)
    {
        $startDate = $request->start_date ?? now()->startOfMonth()->format('Y-m-d');
        $endDate = $request->end_date ?? now()->endOfMonth()->format('Y-m-d');

        // 1. Siapkan kerangka pencarian (Query) dengan hitungan spesifik
        $query = Student::withCount([
            'latenesses' => function ($q) use ($startDate, $endDate) {
                $q->whereBetween('date', [$startDate, $endDate]);
            },
            'violations' => function ($q) use ($startDate, $endDate) {
                $q->whereBetween('date', [$startDate, $endDate]);
            },
            'absences' => function ($q) use ($startDate, $endDate) {
                $q->whereBetween('date', [$startDate, $endDate]);
            },
            // Tambahan Rincian Absen: Sakit, Izin, Alpa
            'absences as sakit_count' => function ($q) use ($startDate, $endDate) {
                $q->whereBetween('date', [$startDate, $endDate])->where('status', 'sakit');
            },
            'absences as izin_count' => function ($q) use ($startDate, $endDate) {
                $q->whereBetween('date', [$startDate, $endDate])->where('status', 'izin');
            },
            'absences as alpa_count' => function ($q) use ($startDate, $endDate) {
                $q->whereBetween('date', [$startDate, $endDate])->where('status', 'alpa');
            }
        ]);

        // 2. FILTER KELAS: Cek apakah ada request class_id dan bukan "semua"
        if ($request->has('class_id') && $request->class_id != 'semua') {
            $query->where('class_id', $request->class_id);
        }

        // 3. Tarik datanya
        $students = $query->get();

        $students = $students->sortByDesc(function ($student) {
            return $student->latenesses_count + $student->violations_count + $student->absences_count;
        })->values();

        $pdf = \PDF::loadView('reports.pdf', compact('students', 'startDate', 'endDate'));
        return $pdf->stream('Laporan-Rekap-Kedisiplinan.pdf');
    }

    public function excel(Request $request)
    {
        $startDate = $request->start_date ?? now()->startOfMonth()->format('Y-m-d');
        $endDate = $request->end_date ?? now()->endOfMonth()->format('Y-m-d');

        // 1. Siapkan kerangka pencarian (Query) yang sama dengan PDF
        $query = Student::withCount([
            'latenesses' => function ($q) use ($startDate, $endDate) {
                $q->whereBetween('date', [$startDate, $endDate]);
            },
            'violations' => function ($q) use ($startDate, $endDate) {
                $q->whereBetween('date', [$startDate, $endDate]);
            },
            'absences' => function ($q) use ($startDate, $endDate) {
                $q->whereBetween('date', [$startDate, $endDate]);
            },
            'absences as sakit_count' => function ($q) use ($startDate, $endDate) {
                $q->whereBetween('date', [$startDate, $endDate])->where('status', 'sakit');
            },
            'absences as izin_count' => function ($q) use ($startDate, $endDate) {
                $q->whereBetween('date', [$startDate, $endDate])->where('status', 'izin');
            },
            'absences as alpa_count' => function ($q) use ($startDate, $endDate) {
                $q->whereBetween('date', [$startDate, $endDate])->where('status', 'alpa');
            }
        ]);

        // 2. FILTER KELAS
        if ($request->has('class_id') && $request->class_id != 'semua') {
            $query->where('class_id', $request->class_id);
        }

        // 3. Tarik datanya
        $students = $query->get();

        $students = $students->sortByDesc(function ($student) {
            return $student->latenesses_count + $student->violations_count + $student->absences_count;
        })->values();

        $fileName = 'Laporan_Rekap_' . $startDate . '_sd_' . $endDate . '.csv';

        $headers = array(
            "Content-type"        => "text/csv",
            "Content-Disposition" => "attachment; filename=$fileName",
            "Pragma"              => "no-cache",
            "Cache-Control"       => "must-revalidate, post-check=0, pre-check=0",
            "Expires"             => "0"
        );

        // Tambahkan Sakit, Izin, Alpa di Header Kolom CSV
        $columns = array('No', 'NIS', 'Nama Siswa', 'Kelas', 'Total Terlambat', 'Total Pelanggaran', 'Sakit', 'Izin', 'Alpa', 'Total Tidak Hadir');

        $callback = function () use ($students, $columns) {
            $file = fopen('php://output', 'w');
            fputcsv($file, $columns, ';');

            $no = 1;
            foreach ($students as $student) {
                if ($student->latenesses_count > 0 || $student->violations_count > 0 || $student->absences_count > 0) {
                    $row['No']  = $no++;
                    $row['NIS'] = $student->nis;
                    $row['Nama Siswa'] = $student->name;
                    $row['Kelas'] = $student->classRoom ? $student->classRoom->name : '-';
                    $row['Total Terlambat'] = $student->latenesses_count;
                    $row['Total Pelanggaran'] = $student->violations_count;
                    
                    // Masukkan data rincian ke dalam CSV
                    $row['Sakit'] = $student->sakit_count ?? 0;
                    $row['Izin'] = $student->izin_count ?? 0;
                    $row['Alpa'] = $student->alpa_count ?? 0;
                    
                    $row['Total Tidak Hadir'] = $student->absences_count;

                    fputcsv($file, array(
                        $row['No'], 
                        $row['NIS'], 
                        $row['Nama Siswa'], 
                        $row['Kelas'], 
                        $row['Total Terlambat'], 
                        $row['Total Pelanggaran'], 
                        $row['Sakit'], 
                        $row['Izin'], 
                        $row['Alpa'], 
                        $row['Total Tidak Hadir']
                    ), ';');
                }
            }
            fclose($file);
        };

        return response()->stream($callback, 200, $headers);
    }

    public function exportAbsencePdf(Request $request)
    {
        $start_date = $request->start_date ?? date('Y-m-01');
        $end_date = $request->end_date ?? date('Y-m-d');

        $absences = Absence::with(['student.classRoom', 'handler'])
            ->whereBetween('date', [$start_date, $end_date])
            ->get();

        $pdf = \PDF::loadView('reports.absence_pdf', compact('absences', 'start_date', 'end_date'));
        return $pdf->download('Laporan_Absensi_' . $start_date . '_sd_' . $end_date . '.pdf');
    }

    public function exportAbsenceExcel(Request $request)
    {
        $start_date = $request->start_date ?? date('Y-m-01');
        $end_date = $request->end_date ?? date('Y-m-d');

        $absences = Absence::with(['student.classRoom', 'handler'])
            ->whereBetween('date', [$start_date, $end_date])
            ->get();

        header("Content-type: application/vnd-ms-excel");
        header("Content-Disposition: attachment; filename=Laporan_Absensi_" . $start_date . "_sd_" . $end_date . ".xls");

        return view('reports.absence_pdf', compact('absences', 'start_date', 'end_date'));
    }
}