@extends('layouts.app')

@section('content')
<div class="container">
    <div class="card shadow-sm border-0" style="border-radius: 10px; max-width: 600px; margin: 0 auto;">
        <div class="card-header bg-white border-0 pt-4 pb-0">
            <h4 class="fw-bold text-secondary text-center">Atur Wali Kelas</h4>
        </div>
        <div class="card-body p-4">
            <form action="{{ route('class-rooms.update', $kelas->id) }}" method="POST">
                @csrf
                @method('PUT')
                
                <div class="mb-3">
                    <label class="form-label">Tingkat Kelas</label>
                    <input type="text" class="form-control" name="level" value="{{ $kelas->level }}" required>
                </div>

                <div class="mb-3">
                    <label class="form-label">Nama Kelas</label>
                    <input type="text" class="form-control" name="name" value="{{ $kelas->name }}" required>
                </div>

                <div class="mb-3">
                    <label class="form-label">Jurusan</label>
                    <input type="text" class="form-control" name="major" value="{{ $kelas->major }}" required>
                </div>

                <!-- INI DIA BINTANG UTAMANYA: Dropdown Wali Kelas -->
                <div class="mb-4">
                    <label class="form-label fw-bold text-primary">Pilih Wali Kelas</label>
                    <select class="form-select border-primary" name="user_id">
                        <option value="">-- Belum Ada Wali Kelas --</option>
                        @foreach($waliKelas as $wali)
                            <option value="{{ $wali->id }}" {{ $kelas->user_id == $wali->id ? 'selected' : '' }}>
                                {{ $wali->name }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <div class="d-flex justify-content-between">
                    <a href="{{ route('class-rooms.index') }}" class="btn btn-light border">Batal</a>
                    <button type="submit" class="btn btn-primary fw-bold">Simpan Perubahan</button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection