<?php

namespace App\Http\Controllers;

use App\Models\Absence;
use App\Models\ActivityLog;
use App\Models\ClassRoom;
use App\Models\Student;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class AbsenceController extends Controller
{
    public function index(Request $request)
    {
        $allowedRoles = ['admin', 'piket', 'guru'];
        abort_if(!in_array(auth()->user()->role, $allowedRoles, true), 403, 'Akses Ditolak!');

        $query = Absence::activeYear()
            ->with(['student.classRoom', 'handler'])
            ->whereHas('student', fn ($q) => $q->where('is_alumni', false));

        if ($request->filled('date')) {
            $query->whereDate('date', $request->date);
        }

        if ($request->filled('class_id')) {
            $query->whereHas('student', fn ($q) => $q->where('class_id', $request->class_id));
        }

        $absences = $query->latest('date')->latest('id')->paginate(15)->withQueryString();
        $classRooms = ClassRoom::orderBy('level')->orderBy('name')->get(['id', 'name']);

        return view('absences.index', compact('absences', 'classRooms'));
    }

    public function create(Request $request)
    {
        $allowedRoles = ['admin', 'piket', 'guru'];
        abort_if(!in_array(auth()->user()->role, $allowedRoles, true), 403, 'Akses Ditolak!');

        $selectedClass = $request->get('class_id');
        $selectedDate = $request->get('date', date('Y-m-d'));
        if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', (string) $selectedDate)) {
            $selectedDate = date('Y-m-d');
        }

        $classRooms = ClassRoom::orderBy('level')->orderBy('name')->get();
        $students = collect();
        $existingAbsences = collect();

        if ($selectedClass) {
            $students = Student::active()
                ->where('class_id', $selectedClass)
                ->orderBy('name', 'asc')
                ->get();

            if ($students->isNotEmpty()) {
                $existingAbsences = Absence::whereIn('student_id', $students->pluck('id'))
                    ->whereDate('date', $selectedDate)
                    ->get()
                    ->keyBy('student_id');
            }
        }

        return view('absences.create', compact('classRooms', 'students', 'selectedClass', 'selectedDate', 'existingAbsences'));
    }

    public function store(Request $request)
    {
        $allowedRoles = ['admin', 'piket', 'guru'];
        abort_if(!in_array(auth()->user()->role, $allowedRoles, true), 403, 'Akses Ditolak!');

        $request->validate([
            'class_id' => 'required|exists:classes,id',
            'date' => 'required|date_format:Y-m-d',
            'attendance' => 'required|array',
            'attendance.*' => 'required|in:hadir,Sakit,Izin,Alpa',
            'notes' => 'nullable|array',
            'notes.*' => 'nullable|string|max:500',
        ]);

        $date = $request->date;
        $validStudentIds = Student::active()
            ->where('class_id', $request->class_id)
            ->pluck('id')
            ->map(fn ($id) => (int) $id)
            ->flip();

        DB::transaction(function () use ($request, $date, $validStudentIds) {
            foreach ($request->attendance as $studentId => $status) {
                $sid = (int) $studentId;
                if (!$validStudentIds->has($sid)) {
                    continue;
                }

                if ($status === 'hadir') {
                    Absence::where('student_id', $sid)->whereDate('date', $date)->delete();
                } else {
                    $note = $request->notes[$studentId] ?? null;

                    Absence::updateOrCreate(
                        [
                            'student_id' => $sid,
                            'date' => $date,
                        ],
                        [
                            'status' => $status,
                            'notes' => $note,
                            'user_id' => auth()->id(),
                            'is_archived' => false,
                        ]
                    );
                }
            }

            $className = ClassRoom::find($request->class_id)?->name ?? 'Kelas';
            ActivityLog::record('Absensi Siswa', "Mengisi absensi kelas {$className} untuk tanggal {$date}.");
        });

        return redirect()->route('absences.create', [
            'class_id' => $request->class_id,
            'date' => $date,
        ])->with('success', 'Absensi berhasil disimpan!');
    }

    public function destroy($id)
    {
        abort_if(!in_array(auth()->user()->role, ['admin', 'piket'], true), 403, 'Hanya Admin/Piket yang boleh menghapus data!');

        $absence = Absence::with('student')->findOrFail($id);
        $studentName = $absence->student?->name ?? 'Siswa';
        $date = $absence->date;
        $absence->delete();

        ActivityLog::record('Hapus Absensi', "Menghapus catatan ketidakhadiran {$studentName} tanggal {$date}.");

        return redirect()->back()->with('success', 'Data riwayat ketidakhadiran berhasil dihapus!');
    }
}
