@extends('layouts.app')

@section('content')
<div class="container">
    <div class="row justify-content-center">
        <div class="col-md-8">
            <div class="card shadow-sm border-0" style="border-radius: 15px;">
                <div class="card-header bg-white py-3 d-flex justify-content-between align-items-center" style="border-radius: 15px 15px 0 0;">
                    <h5 class="mb-0 fw-bold"><i class="bi bi-door-open-fill text-info me-2"></i> Buat Surat Izin Siswa</h5>
                    <a href="{{ route('student_permits.index') }}" class="btn btn-sm btn-outline-secondary fw-bold">Kembali</a>
                </div>

                <div class="card-body p-4">
                    <form action="{{ route('student_permits.store') }}" method="POST">
                        @csrf

                        <div class="mb-3">
                            <label class="form-label fw-bold">Pilih Siswa Aktif</label>
                            <select name="student_id" class="form-select pencarian-siswa" required>
                                <option value="">-- Cari dan Pilih Siswa --</option>
                                @foreach($students as $student)
                                    <option value="{{ $student->id }}" {{ (string) old('student_id') === (string) $student->id ? 'selected' : '' }}>
                                        {{ $student->nis }} - {{ $student->name }} ({{ $student->classRoom?->name ?? 'Tanpa Kelas' }})
                                    </option>
                                @endforeach
                            </select>
                        </div>

                        <div class="mb-3">
                            <label class="form-label fw-bold">Jenis Izin</label>
                            <div class="d-flex flex-wrap gap-3">
                                <div class="form-check">
                                    <input class="form-check-input" type="radio" name="type" id="type1" value="keluar_sebentar" {{ old('type', 'keluar_sebentar') === 'keluar_sebentar' ? 'checked' : '' }} required>
                                    <label class="form-check-label text-warning fw-bold" for="type1">Keluar Sebentar (Kembali Lagi)</label>
                                </div>
                                <div class="form-check">
                                    <input class="form-check-input" type="radio" name="type" id="type2" value="pulang_cepat" {{ old('type') === 'pulang_cepat' ? 'checked' : '' }}>
                                    <label class="form-check-label text-danger fw-bold" for="type2">Pulang Cepat (Sakit/Acara Keluarga)</label>
                                </div>
                            </div>
                        </div>

                        <div class="mb-3">
                            <label class="form-label fw-bold">Alasan / Keperluan</label>
                            <input type="text" name="reason" value="{{ old('reason') }}" class="form-control" maxlength="255" placeholder="Contoh: Sakit Pusing, Lomba Futsal, dll" required>
                        </div>

                        <div class="row mb-4">
                            <div class="col-md-6 mb-3 mb-md-0">
                                <label class="form-label fw-bold">Jam Keluar Sekolah</label>
                                <input type="time" name="leave_time" class="form-control" value="{{ old('leave_time', date('H:i')) }}" required>
                            </div>
                            <div class="col-md-6" id="return_time_box">
                                <label class="form-label fw-bold">Estimasi / Jam Kembali <small class="text-muted">(Opsional)</small></label>
                                <input type="time" name="return_time" id="return_time_input" value="{{ old('return_time') }}" class="form-control">
                            </div>
                        </div>

                        <button type="submit" class="btn btn-primary w-100 fw-bold btn-lg shadow-sm">
                            <i class="bi bi-floppy-fill me-1"></i> Simpan Surat Izin
                        </button>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
    document.addEventListener('DOMContentLoaded', function () {
        const type1 = document.getElementById('type1');
        const type2 = document.getElementById('type2');
        const returnBox = document.getElementById('return_time_box');
        const returnInput = document.getElementById('return_time_input');

        function toggleReturnBox() {
            if (type2.checked) {
                returnBox.style.opacity = '0.5';
                returnInput.value = '';
                returnInput.disabled = true;
            } else {
                returnBox.style.opacity = '1';
                returnInput.disabled = false;
            }
        }

        type1.addEventListener('change', toggleReturnBox);
        type2.addEventListener('change', toggleReturnBox);
        toggleReturnBox();
    });
</script>
@endsection
