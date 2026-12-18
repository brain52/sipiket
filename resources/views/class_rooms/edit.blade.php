@extends('layouts.app')

@section('content')
<div class="container">
    <div class="card shadow-sm border-0" style="border-radius: 15px; max-width: 600px; margin: 0 auto;">
        <div class="card-header bg-white border-0 pt-4 pb-0">
            <h4 class="fw-bold text-secondary text-center"><i class="bi bi-person-gear text-primary me-2"></i> Edit Kelas & Wali Kelas</h4>
        </div>
        <div class="card-body p-4">
            <form action="{{ route('class-rooms.update', $kelas->id) }}" method="POST">
                @csrf
                @method('PUT')

                <div class="mb-3">
                    <label class="form-label fw-bold">Tingkat Kelas</label>
                    <select name="level" class="form-select" required>
                        <option value="X" {{ old('level', $kelas->level) === 'X' ? 'selected' : '' }}>X</option>
                        <option value="XI" {{ old('level', $kelas->level) === 'XI' ? 'selected' : '' }}>XI</option>
                        <option value="XII" {{ old('level', $kelas->level) === 'XII' ? 'selected' : '' }}>XII</option>
                    </select>
                </div>

                <div class="mb-3">
                    <label class="form-label fw-bold">Nama Kelas</label>
                    <input type="text" class="form-control" name="name" value="{{ old('name', $kelas->name) }}" maxlength="50" required>
                </div>

                <div class="mb-3">
                    <label class="form-label fw-bold">Jurusan</label>
                    <input type="text" class="form-control" name="major" value="{{ old('major', $kelas->major) }}" maxlength="50" required>
                </div>

                <div class="mb-4">
                    <label class="form-label fw-bold text-primary">Pilih Wali Kelas</label>
                    <select class="form-select border-primary" name="user_id">
                        <option value="">-- Belum Ada Wali Kelas --</option>
                        @foreach($waliKelas as $wali)
                            <option value="{{ $wali->id }}" {{ (string) old('user_id', $kelas->user_id) === (string) $wali->id ? 'selected' : '' }}>
                                {{ $wali->name }}
                            </option>
                        @endforeach
                    </select>
                    <small class="text-muted">Hanya menampilkan Guru yang belum mengampu kelas lain.</small>
                </div>

                <div class="d-flex justify-content-between">
                    <a href="{{ route('class-rooms.index') }}" class="btn btn-light border fw-bold px-4">Batal</a>
                    <button type="submit" class="btn btn-primary fw-bold px-4">Simpan Perubahan</button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection
