@extends('layouts.app')

@section('content')
<div class="container">
    <div class="row justify-content-center">
        <div class="col-md-8">
            <div class="card shadow-sm border-0" style="border-radius: 10px;">
                <div class="card-header text-white fw-bold py-3 bg-danger d-flex justify-content-between align-items-center">
                    <span class="mb-0">⚠️ Form Pencatatan Pelanggaran Tata Tertib</span>
                    <a href="{{ route('dashboard') }}" class="btn btn-sm btn-light text-danger fw-bold">Kembali</a>
                </div>
                <div class="card-body p-4 p-md-5">
                    <form action="{{ route('violations.store') }}" method="POST">
                        @csrf
                        
                        <div class="mb-4">
                            <label class="form-label fw-bold text-muted small">Pilih Siswa</label>
                            <select name="student_id" class="form-select form-select-lg bg-light pencarian-siswa" required>
                                <option value="">-- Silakan Cari & Pilih Siswa --</option>
                                @foreach($students as $s)
                                    <option value="{{ $s->id }}">{{ $s->nis }} - {{ $s->name }} ({{ $s->classRoom->name ?? '-' }})</option>
                                @endforeach
                            </select>
                        </div>

                        <div class="mb-4">
                            <label class="form-label fw-bold text-muted small">Pilihan Cepat (Klik untuk isi otomatis)</label>
                            <div class="d-flex flex-wrap gap-2 mb-3">
                                <button type="button" class="btn btn-sm btn-outline-secondary btn-template" data-text="Membolos di tengah jam pelajaran pada mata pelajaran: [SEBUTKAN MATA PELAJARAN]. Tindakan: Pemanggilan siswa dan poin indisipliner.">
                                    🏃‍♂️ Bolos Jam Pelajaran
                                </button>
                                <button type="button" class="btn btn-sm btn-outline-secondary btn-template" data-text="Atribut seragam tidak lengkap (Contoh: Tidak pakai dasi/topi/sabuk). Tindakan: Teguran lisan.">
                                    👔 Atribut Tidak Lengkap
                                </button>
                                <button type="button" class="btn btn-sm btn-outline-secondary btn-template" data-text="Terlambat masuk ke kelas setelah jam istirahat selesai. Tindakan: Diberikan peringatan.">
                                    ⏰ Telat Masuk Kelas
                                </button>
                                <button type="button" class="btn btn-sm btn-outline-secondary btn-template" data-text="">
                                    ✍️ Ketik Manual
                                </button>
                            </div>

                            <label class="form-label fw-bold text-muted small">Bentuk Pelanggaran & Tindakan</label>
                            <textarea name="violation_type" id="violation_type" class="form-control bg-light" rows="4" placeholder="Klik pilihan di atas atau ketik manual di sini..." required></textarea>
                        </div>

                        <div class="text-end border-top pt-4">
                            <button type="submit" class="btn btn-danger btn-lg px-5 fw-bold shadow-sm" style="border-radius: 10px;">
                                💾 Simpan Pelanggaran
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Script untuk auto-fill text area -->
<script>
    document.addEventListener("DOMContentLoaded", function() {
        const buttons = document.querySelectorAll('.btn-template');
        const textArea = document.getElementById('violation_type');

        buttons.forEach(button => {
            button.addEventListener('click', function() {
                // Menghapus kelas 'active' dari semua tombol
                buttons.forEach(btn => {
                    btn.classList.remove('btn-secondary', 'text-white');
                    btn.classList.add('btn-outline-secondary');
                });

                // Menambahkan kelas 'active' ke tombol yang diklik
                this.classList.remove('btn-outline-secondary');
                this.classList.add('btn-secondary', 'text-white');

                // Mengisi textarea dengan teks dari atribut data-text
                textArea.value = this.getAttribute('data-text');
                textArea.focus();
            });
        });
    });
</script>
@endsection