@extends('layouts.app')

@section('content')
<div class="container">
    <div class="row justify-content-center">
        <div class="col-md-8">

            <div class="d-flex justify-content-between align-items-center mb-4">
                <h4 class="fw-bold text-secondary m-0"><i class="bi bi-pencil-square text-warning me-2"></i> Edit Data Siswa</h4>
                <a href="{{ route('students.index') }}" class="btn btn-outline-secondary fw-bold">Kembali</a>
            </div>

            <div class="card shadow-sm border-0" style="border-radius: 15px;">
                <div class="card-body p-4">

                    <form action="{{ route('students.update', $student->id) }}" method="POST">
                        @csrf
                        @method('PUT')

                        <div class="mb-3">
                            <label class="form-label fw-bold">Nomor Induk Siswa (NIS)</label>
                            <input type="text" name="nis" class="form-control" value="{{ old('nis', $student->nis) }}" maxlength="20" required>
                        </div>

                        <div class="mb-3">
                            <label class="form-label fw-bold">Nama Lengkap</label>
                            <input type="text" name="name" class="form-control" value="{{ old('name', $student->name) }}" maxlength="255" required>
                        </div>

                        <div class="mb-3">
                            <label class="form-label fw-bold">Jenis Kelamin</label>
                            <select name="gender" class="form-select" required>
                                <option value="L" {{ old('gender', $student->gender) === 'L' ? 'selected' : '' }}>Laki-laki (L)</option>
                                <option value="P" {{ old('gender', $student->gender) === 'P' ? 'selected' : '' }}>Perempuan (P)</option>
                            </select>
                        </div>

                        <div class="mb-3">
                            <label class="form-label fw-bold">No. WhatsApp Orang Tua / Wali <span class="text-muted fw-normal small">(Opsional)</span></label>
                            <div class="input-group">
                                <span class="input-group-text bg-light text-success"><i class="bi bi-whatsapp"></i></span>
                                <input type="text" name="parent_phone" class="form-control" value="{{ old('parent_phone', $student->parent_phone) }}" maxlength="25" placeholder="Contoh: 081234567890">
                            </div>
                        </div>

                        <div class="mb-3">
                            <label class="form-label fw-bold">Kelas</label>
                            <select name="class_room_id" class="form-select" required>
                                @foreach($classRooms as $kelas)
                                    <option value="{{ $kelas->id }}" {{ (string) old('class_room_id', $student->class_id) === (string) $kelas->id ? 'selected' : '' }}>
                                        {{ $kelas->name }} ({{ $kelas->major }})
                                    </option>
                                @endforeach
                            </select>
                        </div>

                        <div class="mb-4">
                            <label class="form-label fw-bold">Status Keaktifan Siswa</label>
                            <select name="is_alumni" class="form-select">
                                <option value="0" {{ !old('is_alumni', $student->is_alumni) ? 'selected' : '' }}>Siswa Aktif</option>
                                <option value="1" {{ old('is_alumni', $student->is_alumni) ? 'selected' : '' }}>Alumni (Sudah Lulus)</option>
                            </select>
                        </div>

                        <div class="d-grid mt-2">
                            <button type="submit" class="btn btn-warning btn-lg fw-bold">Update Data Siswa</button>
                        </div>
                    </form>
                </div>
            </div>

        </div>
    </div>
</div>
@endsection
