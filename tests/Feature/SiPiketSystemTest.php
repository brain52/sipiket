<?php

namespace Tests\Feature;

use App\Models\Absence;
use App\Models\ClassRoom;
use App\Models\Lateness;
use App\Models\Setting;
use App\Models\Student;
use App\Models\StudentPermit;
use App\Models\User;
use App\Models\Violation;
use App\Models\ViolationCategory;
use App\Support\QrCodeSvg;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Maatwebsite\Excel\Facades\Excel;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\IOFactory;
use Tests\TestCase;

class SiPiketSystemTest extends TestCase
{
    use RefreshDatabase;

    public function test_rbac_protects_admin_and_piket_endpoints_while_allowing_guru_to_view_student_profile(): void
    {
        $admin = User::factory()->admin()->create();
        $piket = User::factory()->piket()->create();
        $guru = User::factory()->create(['role' => 'guru']);

        $kelas = ClassRoom::create(['name' => 'XA', 'major' => 'Farmasi', 'level' => 'X']);
        $student = Student::create(['nis' => '1001', 'name' => 'Budi Siswa', 'gender' => 'L', 'class_id' => $kelas->id]);

        // Guru biasa boleh melihat profil siswa (Aturan Bisnis #3)
        $this->actingAs($guru)->get(route('students.show', $student->id))->assertOk()->assertSee('Budi Siswa');

        // Namun Guru biasa TIDAK boleh mengakses halaman daftar master siswa, import siswa, maupun manajemen kelas/user
        $this->actingAs($guru)->get(route('students.index'))->assertForbidden();
        $this->actingAs($guru)->post(route('students.import'))->assertForbidden();
        $this->actingAs($guru)->get(route('users.index'))->assertForbidden();
        $this->actingAs($guru)->get(route('class-rooms.index'))->assertForbidden();

        // Guru Piket boleh melihat daftar siswa, tetapi TIDAK boleh menambah/import siswa atau membuka menu Admin
        $this->actingAs($piket)->get(route('students.index'))->assertOk();
        $this->actingAs($piket)->get(route('students.create'))->assertForbidden();
        $this->actingAs($piket)->post(route('students.import'))->assertForbidden();
        $this->actingAs($piket)->get(route('users.index'))->assertForbidden();

        // Admin boleh membuka form tambah siswa (/students/create tidak tertelan oleh /students/{student})
        $this->actingAs($admin)->get(route('students.create'))->assertOk();
        $this->actingAs($admin)->get(route('class-rooms.index'))->assertOk();
    }

    public function test_deleting_staff_user_preserves_historical_student_discipline_records(): void
    {
        $admin = User::factory()->admin()->create();
        $piket = User::factory()->piket()->create();

        $kelas = ClassRoom::create(['name' => 'XA', 'major' => 'TKJ', 'level' => 'X']);
        $student = Student::create(['nis' => '1002', 'name' => 'Siti Siswa', 'gender' => 'P', 'class_id' => $kelas->id]);

        $absence = Absence::create(['student_id' => $student->id, 'date' => '2026-10-01', 'status' => 'Sakit', 'user_id' => $piket->id]);
        $lateness = Lateness::create(['student_id' => $student->id, 'date' => '2026-10-02', 'time_in' => '07:20', 'reason' => 'Macet', 'handled_by' => $piket->id]);
        $violation = Violation::create(['student_id' => $student->id, 'date' => '2026-10-03', 'violation_type' => 'Atribut tidak lengkap', 'handled_by' => $piket->id]);
        $permit = StudentPermit::create(['student_id' => $student->id, 'type' => 'pulang_cepat', 'reason' => 'Demam', 'leave_time' => '10:00', 'handler_id' => $piket->id]);

        $this->actingAs($admin)->delete(route('users.destroy', $piket->id))->assertRedirect(route('users.index'));

        $this->assertDatabaseMissing('users', ['id' => $piket->id]);
        $this->assertDatabaseHas('absences', ['id' => $absence->id, 'user_id' => null]);
        $this->assertDatabaseHas('latenesses', ['id' => $lateness->id, 'handled_by' => null]);
        $this->assertDatabaseHas('violations', ['id' => $violation->id, 'handled_by' => null]);
        $this->assertDatabaseHas('student_permits', ['id' => $permit->id, 'handler_id' => null]);

        // Pastikan halaman profil siswa tetap aman dirender tanpa error null handler
        $this->actingAs($admin)->get(route('students.show', $student->id))->assertOk();
    }

    public function test_absence_form_preloads_existing_status_and_blocks_cross_class_tampering(): void
    {
        $guru = User::factory()->create(['role' => 'guru']);
        $kelasA = ClassRoom::create(['name' => 'XA', 'major' => 'TKJ', 'level' => 'X']);
        $kelasB = ClassRoom::create(['name' => 'XB', 'major' => 'TKJ', 'level' => 'X']);

        $s1 = Student::create(['nis' => '2001', 'name' => 'Ahmad', 'gender' => 'L', 'class_id' => $kelasA->id]);
        $s2 = Student::create(['nis' => '2002', 'name' => 'Budi', 'gender' => 'L', 'class_id' => $kelasA->id]);
        $sOther = Student::create(['nis' => '2003', 'name' => 'Citra', 'gender' => 'P', 'class_id' => $kelasB->id]);

        $today = now()->format('Y-m-d');

        // Input pertama: Ahmad Sakit
        $this->actingAs($guru)->post(route('absences.store'), [
            'class_id' => $kelasA->id,
            'date' => $today,
            'attendance' => [
                $s1->id => 'Sakit',
                $s2->id => 'hadir',
                $sOther->id => 'Alpa', // Tampering lintas kelas harus diabaikan!
            ],
            'notes' => [
                $s1->id => 'Demam tinggi',
            ],
        ])->assertRedirect(route('absences.create', ['class_id' => $kelasA->id, 'date' => $today]));

        $this->assertDatabaseHas('absences', ['student_id' => $s1->id, 'status' => 'Sakit', 'notes' => 'Demam tinggi']);
        $this->assertDatabaseMissing('absences', ['student_id' => $sOther->id]);

        // Buka kembali form absences/create: keterangan "Demam tinggi" harus ter-preload di HTML
        $this->actingAs($guru)
            ->get(route('absences.create', ['class_id' => $kelasA->id, 'date' => $today]))
            ->assertOk()
            ->assertSee('Demam tinggi');
    }

    public function test_wali_kelas_one_teacher_one_class_rule_and_class_isolation(): void
    {
        $admin = User::factory()->admin()->create();
        $wali1 = User::factory()->create(['role' => 'guru']);
        $guruBiasa = User::factory()->create(['role' => 'guru']);

        $kelasA = ClassRoom::create(['name' => 'XA', 'major' => 'Farmasi', 'level' => 'X', 'user_id' => $wali1->id]);
        $kelasB = ClassRoom::create(['name' => 'XB', 'major' => 'TKJ', 'level' => 'X']);

        Student::create(['nis' => '3001', 'name' => 'Siswa Kelas A', 'gender' => 'L', 'class_id' => $kelasA->id]);
        Student::create(['nis' => '3002', 'name' => 'Siswa Kelas B', 'gender' => 'P', 'class_id' => $kelasB->id]);

        // Menugaskan wali1 ke kelasB harus ditolak karena wali1 sudah memegang kelasA (Aturan Bisnis #5)
        $this->actingAs($admin)
            ->from(route('class-rooms.edit', $kelasB->id))
            ->put(route('class-rooms.update', $kelasB->id), [
                'name' => 'XB',
                'major' => 'TKJ',
                'level' => 'X',
                'user_id' => $wali1->id,
            ])
            ->assertSessionHasErrors('user_id');

        // Wali Kelas 1 hanya melihat siswa Kelas A di Laporan Kelasku
        $this->actingAs($wali1)
            ->get(route('walikelas.index'))
            ->assertOk()
            ->assertSee('Siswa Kelas A')
            ->assertDontSee('Siswa Kelas B');

        // Guru yang belum ditugaskan sebagai Wali Kelas ditolak 403
        $this->actingAs($guruBiasa)->get(route('walikelas.index'))->assertForbidden();
    }

    public function test_reset_tahun_ajaran_graduates_xii_to_alumni_promotes_x_and_xi_and_archives_records(): void
    {
        $admin = User::factory()->admin()->create();
        $wali = User::factory()->create(['role' => 'guru']);

        $xA = ClassRoom::create(['name' => 'XA', 'major' => 'Farmasi', 'level' => 'X', 'user_id' => $wali->id]);
        $xiA = ClassRoom::create(['name' => 'XIA', 'major' => 'Farmasi', 'level' => 'XI']);
        $xiiA = ClassRoom::create(['name' => 'XIIA', 'major' => 'Farmasi', 'level' => 'XII']);

        $siswaX = Student::create(['nis' => '4001', 'name' => 'Siswa X', 'gender' => 'L', 'class_id' => $xA->id]);
        $siswaXI = Student::create(['nis' => '4002', 'name' => 'Siswa XI', 'gender' => 'P', 'class_id' => $xiA->id]);
        $siswaXII = Student::create(['nis' => '4003', 'name' => 'Siswa XII', 'gender' => 'L', 'class_id' => $xiiA->id]);

        Violation::create([
            'student_id' => $siswaX->id,
            'date' => now()->format('Y-m-d'),
            'violation_type' => 'Terlambat masuk kelas',
            'handled_by' => $admin->id,
        ]);

        $this->actingAs($admin)->post(route('reset.tahun.ajaran'))->assertSessionHas('success');

        // Siswa X naik ke XIA (bukan langsung lompat ke XIIA!)
        $this->assertSame($xiA->id, $siswaX->fresh()->class_id);
        $this->assertFalse($siswaX->fresh()->is_alumni);

        // Siswa XI naik ke XIIA
        $this->assertSame($xiiA->id, $siswaXI->fresh()->class_id);
        $this->assertFalse($siswaXI->fresh()->is_alumni);

        // Siswa XII menjadi Alumni (Aturan Bisnis #1) dan tetap tercatat kelas terakhirnya tanpa error NULL
        $this->assertTrue($siswaXII->fresh()->is_alumni);
        $this->assertSame($xiiA->id, $siswaXII->fresh()->class_id);

        // Wali kelas di-reset dan pelanggaran lama terarsip
        $this->assertNull($xA->fresh()->user_id);
        $this->assertDatabaseHas('violations', ['student_id' => $siswaX->id, 'is_archived' => 1]);

        // Profil siswa X sekarang memiliki hitungan pelanggaran aktif = 0
        $this->actingAs($admin)
            ->get(route('students.show', $siswaX->id))
            ->assertOk()
            ->assertSee('Luar biasa! Siswa ini bersih dari pelanggaran tata tertib.');
    }

    public function test_violation_points_are_hidden_and_activity_log_action_name_renders(): void
    {
        $admin = User::factory()->admin()->create();
        $kelas = ClassRoom::create(['name' => 'XA', 'major' => 'TKJ', 'level' => 'X']);
        $student = Student::create(['nis' => '5001', 'name' => 'Rina', 'gender' => 'P', 'class_id' => $kelas->id]);
        $alumni = Student::create(['nis' => '5002', 'name' => 'Alumni Budi', 'gender' => 'L', 'class_id' => $kelas->id, 'is_alumni' => true]);

        $this->actingAs($admin)->post(route('violations.store'), [
            'student_id' => $student->id,
            'violation_type' => 'Tidak memakai atribut lengkap',
        ])->assertRedirect(route('violations.index'));

        // Pastikan input keterlambatan & izin keluar/pulang juga berfungsi normal untuk siswa aktif
        $this->actingAs($admin)->post(route('latenesses.store'), [
            'student_id' => $student->id,
            'reason' => 'Ban bocor di jalan',
        ])->assertRedirect(route('latenesses.index'));

        $this->actingAs($admin)->post(route('student_permits.store'), [
            'student_id' => $student->id,
            'type' => 'keluar_sebentar',
            'reason' => 'Fotokopi berkas',
            'leave_time' => '09:00',
        ])->assertRedirect(route('student_permits.index'));

        // Pastikan siswa berstatus Alumni ditolak jika dipilih pada form pelanggaran
        $this->actingAs($admin)->post(route('violations.store'), [
            'student_id' => $alumni->id,
            'violation_type' => 'Tes alumni',
        ])->assertSessionHasErrors('student_id');

        // Pastikan kolom Poin (+0) disembunyikan di halaman profil siswa dan laporan (Aturan Bisnis #2)
        $this->actingAs($admin)
            ->get(route('students.show', $student->id))
            ->assertOk()
            ->assertSee('Tidak memakai atribut lengkap')
            ->assertDontSee('+0');

        // Pastikan Log Aktivitas menampilkan nama modul/aksi aktual ("Tambah Pelanggaran")
        $this->actingAs($admin)
            ->get(route('activity-logs.index'))
            ->assertOk()
            ->assertSee('Tambah Pelanggaran');
    }

    public function test_guest_book_allows_empty_institution_and_broadcast_ignores_backdated_entries(): void
    {
        $piket = User::factory()->piket()->create();
        $kelas = ClassRoom::create(['name' => 'XA', 'major' => 'TKJ', 'level' => 'X']);
        $student = Student::create(['nis' => '6001', 'name' => 'Deni', 'gender' => 'L', 'class_id' => $kelas->id]);

        // Buku tamu tanpa instansi & tanpa no HP tidak boleh crash SQL
        $this->actingAs($piket)->post(route('guest_books.store'), [
            'name' => 'Pak Hendra',
            'institution' => '',
            'phone' => '',
            'purpose' => 'Konsultasi Akademik',
            'visited_person' => 'Wali Kelas XA',
        ])->assertSessionHasNoErrors();

        $this->assertDatabaseHas('guest_books', ['name' => 'Pak Hendra', 'institution' => '-', 'phone' => '-']);

        // Absen tanggal KEMARIN yang baru diinput HARI INI tidak boleh bocor ke Broadcast WA hari ini
        Absence::create([
            'student_id' => $student->id,
            'date' => now()->subDay()->format('Y-m-d'),
            'status' => 'Sakit',
            'user_id' => $piket->id,
        ]);

        $this->actingAs($piket)
            ->get(route('broadcast.index'))
            ->assertOk()
            ->assertDontSee('Deni (Sakit)')
            ->assertSee('Kelas XA  : Nihil');
    }

    public function test_teacher_gps_attendance_enforces_radius_and_prevents_clock_in_overwrite(): void
    {
        Setting::query()->delete();
        Setting::create([
            'app_name' => 'SI PIKET SMK',
            'school_lat' => '-6.2088',
            'school_lng' => '106.8456',
            'max_radius' => 100,
        ]);

        $guru = User::factory()->create(['role' => 'guru']);

        // 1. Di luar radius sekolah -> ditolak
        $this->actingAs($guru)->post(route('teacher_attendances.store'), [
            'tipe_absen' => 'masuk',
            'latitude' => '-6.3000',
            'longitude' => '106.9000',
            'lateness_reason' => 'Macet',
        ])->assertSessionHas('error');

        $this->assertDatabaseCount('teacher_attendances', 0);

        // 2. Tepat di titik sekolah -> diterima
        $this->actingAs($guru)->post(route('teacher_attendances.store'), [
            'tipe_absen' => 'masuk',
            'latitude' => '-6.2088',
            'longitude' => '106.8456',
            'lateness_reason' => 'Macet pagi',
        ])->assertSessionHas('success');

        $firstClockIn = $guru->teacherAttendances()->first()->clock_in;
        $this->assertNotNull($firstClockIn);

        // 3. Percobaan clock-in kedua di hari yang sama harus ditolak (tidak menimpa jam masuk awal)
        $this->travel(1)->hours();
        $this->actingAs($guru)->post(route('teacher_attendances.store'), [
            'tipe_absen' => 'masuk',
            'latitude' => '-6.2088',
            'longitude' => '106.8456',
            'lateness_reason' => 'Coba timpa',
        ])->assertSessionHas('error');

        $this->assertSame($firstClockIn, $guru->teacherAttendances()->first()->fresh()->clock_in);
    }

    public function test_admin_can_download_student_excel_template_and_import_multi_sheet_xlsx(): void
    {
        $admin = User::factory()->admin()->create();
        $piket = User::factory()->piket()->create();
        $kelas = ClassRoom::create(['name' => 'X RPL 1', 'major' => 'RPL', 'level' => 'X']);

        // Non-admin ditolak mengunduh template import siswa
        $this->actingAs($piket)->get(route('students.template'))->assertForbidden();

        // Admin berhasil mengunduh file .xlsx template 2-sheet asli
        $downloadResponse = $this->actingAs($admin)->get(route('students.template'));
        $downloadResponse->assertOk();
        $this->assertStringContainsString('Template_Import_Siswa_SiPiket.xlsx', (string) $downloadResponse->headers->get('content-disposition'));

        $tempPath = tempnam(sys_get_temp_dir(), 'tpl_') . '.xlsx';
        copy($downloadResponse->baseResponse->getFile()->getPathname(), $tempPath);

        // Buka file template asli, biarkan baris CONTOH001 & Sheet ke-2 tetap ada, lalu tambahkan 2 siswa baru (termasuk NIS berawalan 00)
        $spreadsheet = IOFactory::load($tempPath);
        $this->assertSame(2, $spreadsheet->getSheetCount());

        $sheet = $spreadsheet->getSheet(0);
        $sheet->setCellValueExplicit('A3', '00987654', DataType::TYPE_STRING);
        $sheet->setCellValue('B3', 'Andi Pratama');
        $sheet->setCellValue('C3', 'X RPL 1');
        $sheet->setCellValue('D3', 'L');

        $sheet->setCellValueExplicit('A4', '10099', DataType::TYPE_STRING);
        $sheet->setCellValue('B4', 'Dewi Lestari');
        $sheet->setCellValue('C4', 'x rpl 1'); // case-insensitive class matching
        $sheet->setCellValue('D4', 'p');

        IOFactory::createWriter($spreadsheet, 'Xlsx')->save($tempPath);

        $uploadedFile = new UploadedFile(
            $tempPath,
            'import_siswa.xlsx',
            'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            null,
            true
        );

        $this->actingAs($admin)
            ->post(route('students.import'), ['file' => $uploadedFile])
            ->assertRedirect(route('students.index'))
            ->assertSessionHas('success');

        @unlink($tempPath);

        // Baris CONTOH001 wajib dilewati otomatis, sedangkan 2 siswa asli masuk lengkap dengan angka 00 di depan NIS
        $this->assertDatabaseMissing('students', ['nis' => 'CONTOH001']);
        $this->assertDatabaseHas('students', ['nis' => '00987654', 'name' => 'Andi Pratama', 'class_id' => $kelas->id, 'gender' => 'L']);
        $this->assertDatabaseHas('students', ['nis' => '10099', 'name' => 'Dewi Lestari', 'class_id' => $kelas->id, 'gender' => 'P']);
    }

    public function test_reports_export_native_xlsx_with_formula_injection_protection(): void
    {
        $piket = User::factory()->piket()->create();
        $kelas = ClassRoom::create(['name' => 'XI TKJ 1', 'major' => 'TKJ', 'level' => 'XI']);
        $student = Student::create([
            'nis' => '007788',
            'name' => '=CMD|\' /C calc\'!A0',
            'gender' => 'L',
            'class_id' => $kelas->id,
        ]);

        $today = now()->format('Y-m-d');
        Violation::create([
            'student_id' => $student->id,
            'date' => $today,
            'violation_type' => '+SUM(1,1) Atribut',
            'handled_by' => $piket->id,
        ]);
        Absence::create([
            'student_id' => $student->id,
            'date' => $today,
            'status' => 'Alpa',
            'notes' => '@malicious',
            'user_id' => $piket->id,
        ]);

        // 1. Export Rekapitulasi (.xlsx)
        $rekapResponse = $this->actingAs($piket)->get(route('reports.index', [
            'action' => 'excel',
            'start_date' => $today,
            'end_date' => $today,
        ]));
        $rekapResponse->assertOk();
        $this->assertStringContainsString('.xlsx', (string) $rekapResponse->headers->get('content-disposition'));

        $rekapBook = IOFactory::load($rekapResponse->baseResponse->getFile()->getPathname());
        $rekapSheet = $rekapBook->getActiveSheet();
        $this->assertSame('007788', $rekapSheet->getCell('B5')->getValue());
        $this->assertSame(DataType::TYPE_STRING, $rekapSheet->getCell('C5')->getDataType());
        $this->assertSame('=CMD|\' /C calc\'!A0', $rekapSheet->getCell('C5')->getValue());

        // 2. Export Rincian Pelanggaran (.xlsx)
        $detailResponse = $this->actingAs($piket)->get(route('reports.index', [
            'action' => 'detail_excel',
            'type' => 'pelanggaran',
            'start_date' => $today,
            'end_date' => $today,
        ]));
        $detailResponse->assertOk();
        $this->assertStringContainsString('Laporan_Rincian_Pelanggaran_', (string) $detailResponse->headers->get('content-disposition'));

        $detailBook = IOFactory::load($detailResponse->baseResponse->getFile()->getPathname());
        $detailSheet = $detailBook->getActiveSheet();
        $this->assertSame(DataType::TYPE_STRING, $detailSheet->getCell('F5')->getDataType());
        $this->assertSame('+SUM(1,1) Atribut', $detailSheet->getCell('F5')->getValue());
    }

    public function test_parent_whatsapp_phone_normalization_and_one_click_wa_links(): void
    {
        $admin = User::factory()->admin()->create();
        $kelas = ClassRoom::create(['name' => 'X AKL 1', 'major' => 'AKL', 'level' => 'X']);

        $this->actingAs($admin)->post(route('students.store'), [
            'nis' => '7001',
            'name' => 'Rizky Ramadhan',
            'gender' => 'L',
            'parent_phone' => '0812-3456-7890',
            'class_room_id' => $kelas->id,
        ])->assertRedirect(route('students.index'));

        $student = Student::where('nis', '7001')->firstOrFail();
        $this->assertSame('6281234567890', $student->normalizedParentPhone());

        Lateness::create([
            'student_id' => $student->id,
            'date' => now()->format('Y-m-d'),
            'time_in' => '07:25',
            'reason' => 'Hujan deras',
            'handled_by' => $admin->id,
        ]);

        Absence::create([
            'student_id' => $student->id,
            'date' => now()->format('Y-m-d'),
            'status' => 'Alpa',
            'notes' => 'Tanpa kabar',
            'user_id' => $admin->id,
        ]);

        $expectedWaPrefix = 'https://wa.me/6281234567890?text=';

        $this->actingAs($admin)->get(route('latenesses.index'))->assertOk()->assertSee($expectedWaPrefix);
        $this->actingAs($admin)->get(route('absences.index'))->assertOk()->assertSee($expectedWaPrefix);
        $this->actingAs($admin)->get(route('students.show', $student->id))->assertOk()->assertSee($expectedWaPrefix);
    }

    public function test_multi_academic_year_archiving_and_historical_report_filtering(): void
    {
        $admin = User::factory()->admin()->create();
        Setting::query()->delete();
        Setting::create([
            'app_name' => 'SI PIKET SMK',
            'current_academic_year' => '2026/2027',
            'school_lat' => '-6.2088',
            'school_lng' => '106.8456',
            'max_radius' => 100,
        ]);

        $xii = ClassRoom::create(['name' => 'XII RPL 1', 'major' => 'RPL', 'level' => 'XII']);
        $studentXii = Student::create(['nis' => '8001', 'name' => 'Farhan Kelas XII', 'gender' => 'L', 'class_id' => $xii->id]);

        $today = now()->format('Y-m-d');
        Violation::create([
            'student_id' => $studentXii->id,
            'date' => $today,
            'violation_type' => 'Catatan periode 2026/2027',
            'handled_by' => $admin->id,
        ]);

        // Reset Tahun Ajaran memajukan tahun aktif 2026/2027 -> 2027/2028 dan mengarsipkan data 2026/2027
        $this->actingAs($admin)->post(route('reset.tahun.ajaran'))->assertSessionHas('success');

        $this->assertSame('2027/2028', Setting::currentAcademicYear());
        $this->assertTrue($studentXii->fresh()->is_alumni);
        $this->assertDatabaseHas('violations', [
            'student_id' => $studentXii->id,
            'academic_year' => '2026/2027',
            'is_archived' => 1,
        ]);

        // Laporan periode aktif (2027/2028) bersih dari arsip lama
        $this->actingAs($admin)->get(route('reports.index', [
            'type' => 'pelanggaran',
            'period' => 'aktif',
            'start_date' => $today,
            'end_date' => $today,
        ]))->assertOk()->assertDontSee('Catatan periode 2026/2027');

        // Namun filter Arsip 2026/2027 tetap dapat menampilkan riwayat Farhan walaupun ia kini sudah Alumni!
        $this->actingAs($admin)->get(route('reports.index', [
            'type' => 'pelanggaran',
            'period' => '2026/2027',
            'start_date' => $today,
            'end_date' => $today,
        ]))->assertOk()->assertSee('Catatan periode 2026/2027')->assertSee('Farhan Kelas XII');
    }

    public function test_violation_categories_master_and_toggleable_sanction_thresholds(): void
    {
        $admin = User::factory()->admin()->create();
        $wali = User::factory()->create(['role' => 'guru']);
        $kelas = ClassRoom::create(['name' => 'XI RPL 2', 'major' => 'RPL', 'level' => 'XI', 'user_id' => $wali->id]);
        $student = Student::create(['nis' => '9001', 'name' => 'Bagas Saputra', 'gender' => 'L', 'class_id' => $kelas->id]);

        // 1. Admin menambahkan kategori pelanggaran baru berbobot 55 poin
        $this->actingAs($admin)->post(route('violation-categories.store'), [
            'name' => 'Merusak Fasilitas Praktik Sekolah',
            'level' => 'Berat',
            'points' => 55,
            'default_action' => 'Pemanggilan orang tua dan penggantian fasilitas',
        ])->assertRedirect(route('violation-categories.index'));

        $category = ViolationCategory::where('name', 'Merusak Fasilitas Praktik Sekolah')->firstOrFail();

        // 2. Guru mencatat pelanggaran menggunakan kategori tersebut -> poin 55 otomatis tersimpan
        $this->actingAs($wali)->post(route('violations.store'), [
            'student_id' => $student->id,
            'violation_category_id' => $category->id,
            'violation_type' => 'Merusak Fasilitas Praktik Sekolah — Tindakan: Pemanggilan orang tua',
        ])->assertRedirect(route('violations.index'));

        $this->assertDatabaseHas('violations', [
            'student_id' => $student->id,
            'violation_category_id' => $category->id,
            'points' => 55,
        ]);

        // 3. Saat show_violation_points = false (default), poin (+55) & lencana SP 2 tetap tersembunyi
        $this->actingAs($admin)->get(route('students.show', $student->id))
            ->assertOk()
            ->assertDontSee('+55')
            ->assertDontSee('SP 2');

        // 4. Admin mengaktifkan sakelar show_violation_points di Pengaturan Sistem
        $this->actingAs($admin)->post(route('settings.update'), [
            'app_name' => 'SI PIKET SMK',
            'current_academic_year' => '2026/2027',
            'school_lat' => '-6.2088',
            'school_lng' => '106.8456',
            'max_radius' => 100,
            'show_violation_points' => 1,
            'sp1_threshold' => 25,
            'sp2_threshold' => 50,
            'sp3_threshold' => 75,
            'bk_threshold' => 100,
        ])->assertSessionHas('success');

        // 5. Kini Profil Siswa & Laporan Wali Kelas langsung menampilkan +55 Poin dan status sanksi "SP 2"!
        $this->actingAs($admin)->get(route('students.show', $student->id))
            ->assertOk()
            ->assertSee('+55')
            ->assertSee('SP 2');

        $this->actingAs($wali)->get(route('walikelas.index'))
            ->assertOk()
            ->assertSee('55 Poin')
            ->assertSee('SP 2');
    }

    public function test_dynamic_teacher_late_cutoff_manual_leave_and_attendance_exports(): void
    {
        $admin = User::factory()->admin()->create();
        $guru1 = User::factory()->create(['name' => 'Pak Budi Guru', 'role' => 'guru']);
        $guru2 = User::factory()->create(['name' => 'Bu Sari Guru', 'role' => 'guru']);

        // 1. Admin mengubah batas jam masuk guru menjadi 08:00 WIB & mengisi kop surat dinamis
        $this->actingAs($admin)->post(route('settings.update'), [
            'app_name' => 'SMK NEGERI UNGGULAN',
            'school_address' => 'Jl. Pendidikan No. 99, Bandung',
            'school_city' => 'Bandung',
            'principal_name' => 'Drs. H. Suryadi, M.Pd',
            'principal_nip' => '197501012000031001',
            'current_academic_year' => '2026/2027',
            'school_lat' => '-6.2088',
            'school_lng' => '106.8456',
            'max_radius' => 150,
            'teacher_late_time' => '08:00',
            'show_violation_points' => 0,
            'sp1_threshold' => 25,
            'sp2_threshold' => 50,
            'sp3_threshold' => 75,
            'bk_threshold' => 100,
        ])->assertSessionHas('success');

        // 2. Pukul 07:35 WIB sekarang terhitung TEPAT WAKTU (karena batas baru adalah 08:00 WIB)
        $today = Carbon::today();
        Carbon::setTestNow($today->copy()->setTime(7, 35, 0));

        $this->actingAs($guru1)->post(route('teacher_attendances.store'), [
            'tipe_absen' => 'masuk',
            'latitude' => '-6.2088',
            'longitude' => '106.8456',
        ])->assertSessionHas('success');

        $this->assertDatabaseHas('teacher_attendances', [
            'user_id' => $guru1->id,
            'date' => $today->format('Y-m-d'),
            'status' => 'hadir',
        ]);

        // 3. Admin mencatat Izin Dinas Luar untuk Guru 2
        $this->actingAs($admin)->post(route('teacher_attendances.store_manual'), [
            'user_id' => $guru2->id,
            'date' => $today->format('Y-m-d'),
            'status' => 'izin',
            'lateness_reason' => 'Tugas Dinas MGMP Kota',
        ])->assertRedirect(route('teacher_attendances.index'));

        $this->assertDatabaseHas('teacher_attendances', [
            'user_id' => $guru2->id,
            'status' => 'izin',
            'lateness_reason' => 'Tugas Dinas MGMP Kota',
        ]);

        // Halaman absen GPS Guru 2 menampilkan status IZIN dengan aman
        $this->actingAs($guru2)->get(route('teacher_attendances.create'))
            ->assertOk()
            ->assertSee('Status Kehadiran Hari Ini: IZIN')
            ->assertSee('Tugas Dinas MGMP Kota');

        // 4. Export Excel (.xlsx) & Cetak PDF Rekap Presensi Guru berfungsi normal
        $xlsxRes = $this->actingAs($admin)->get(route('teacher_attendances.export_excel', [
            'start_date' => $today->format('Y-m-d'),
            'end_date' => $today->format('Y-m-d'),
        ]));
        $xlsxRes->assertOk();
        $book = IOFactory::load($xlsxRes->baseResponse->getFile()->getPathname());
        $this->assertSame('Rekap Presensi Guru', $book->getActiveSheet()->getTitle());

        $pdfRes = $this->actingAs($admin)->get(route('teacher_attendances.export_pdf', [
            'start_date' => $today->format('Y-m-d'),
            'end_date' => $today->format('Y-m-d'),
        ]));
        $pdfRes->assertOk();

        Carbon::setTestNow();
    }

    public function test_offline_qr_code_svg_generator_and_printable_student_cards(): void
    {
        $matrix = QrCodeSvg::encodeVersion2L('0098765');
        $this->assertCount(25, $matrix);
        $this->assertCount(25, $matrix[0]);
        $this->assertTrue($matrix[0][0]);   // Top-left finder corner
        $this->assertTrue($matrix[0][24]);  // Top-right finder corner
        $this->assertTrue($matrix[24][0]);  // Bottom-left finder corner
        $this->assertTrue($matrix[17][8]);  // ISO 18004 Dark module

        $piket = User::factory()->piket()->create();
        $guru = User::factory()->create(['role' => 'guru']);
        $kelas = ClassRoom::create(['name' => 'X DKV 1', 'major' => 'Desain Komunikasi Visual', 'level' => 'X']);
        $student = Student::create(['nis' => '0098765', 'name' => 'Nadia Putri', 'gender' => 'P', 'class_id' => $kelas->id]);

        // Guru biasa ditolak mencetak lembar kartu QR massal
        $this->actingAs($guru)->get(route('students.cards'))->assertForbidden();

        // Guru Piket / Admin dapat membuka lembar cetak kartu QR lengkap dengan SVG QR Code
        $this->actingAs($piket)
            ->get(route('students.cards', ['class_id' => $kelas->id]))
            ->assertOk()
            ->assertSee('Nadia Putri')
            ->assertSee('NIS: 0098765')
            ->assertSee('<svg', false);
    }
}
