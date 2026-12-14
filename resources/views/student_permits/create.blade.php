@extends('layouts.app')

@section('content')
<div class="container">
    <div class="row justify-content-center">
        <div class="col-md-8">
            <div class="card shadow-sm border-0" style="border-radius: 10px;">
                <div class="card-header bg-white py-3 d-flex justify-content-between align-items-center">
                    <h5 class="mb-0 fw-bold">Buat Surat Izin Siswa</h5>
                    <a href="{{ route('student_permits.index') }}" class="btn btn-sm btn-outline-secondary">Kembali</a>
                </div>
                
                <div class="card-body p-4">
                    <form action="{{ route('student_permits.store') }}" method="POST">
                        @csrf
                        
                        <div class="mb-3">
                            <label class="form-label fw-bold">Pilih Siswa</label>
                            <select name="student_id" class="form-select" required>
                                <option value="">-- Cari dan Pilih Siswa --</option>
                                @foreach($students as $student)
                                    <option value="{{ $student->id }}">
                                        {{ $student->name }} - {{ $student->classRoom?->name ?? 'Tanpa Kelas' }}
                                    </option>
                                @endforeach
                            </select>
                        </div>

                        <div class="mb-3">
                            <label class="form-label fw-bold">Jenis Izin</label>
                            <div class="d-flex gap-3">
                                <div class="form-check">
                                    <input class="form-check-input" type="radio" name="type" id="type1" value="keluar_sebentar" required>
                                    <label class="form-check-label text-warning fw-bold" for="type1">Keluar Sebentar (Kembali Lagi)</label>
                                </div>
                                <div class="form-check">
                                    <input class="form-check-input" type="radio" name="type" id="type2" value="pulang_cepat">
                                    <label class="form-check-label text-danger fw-bold" for="type2">Pulang Cepat (Sakit/Acara Keluarga)</label>
                                </div>
                            </div>
                        </div>

                        <div class="mb-3">
                            <label class="form-label fw-bold">Alasan / Keperluan</label>
                            <input type="text" name="reason" class="form-control" placeholder="Contoh: Sakit Pusing, Lomba Futsal, dll" required>
                        </div>

                        <div class="row mb-4">
                            <div class="col-md-6">
                                <label class="form-label fw-bold">Jam Keluar Sekolah</label>
                                <input type="time" name="leave_time" class="form-control" value="{{ date('H:i') }}" required>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label fw-bold">Estimasi Jam Kembali <small class="text-muted">(Kosongkan jika pulang cepat)</small></label>
                                <input type="time" name="return_time" class="form-control">
                            </div>
                        </div>

                        <button type="submit" class="btn btn-primary w-100 fw-bold btn-lg shadow-sm">Simpan & Cetak Surat</button>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection