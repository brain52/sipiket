@extends('layouts.app')

@section('content')
<div class="container">
    <div class="row justify-content-center">
        <div class="col-md-8">
            
            <div class="d-flex justify-content-between align-items-center mb-4">
                <h4 class="fw-bold text-secondary m-0">Tambah Data Siswa Baru</h4>
                <a href="{{ route('students.index') }}" class="btn btn-outline-secondary fw-bold">Kembali</a>
            </div>

            <div class="card shadow-sm border-0" style="border-radius: 10px;">
                <div class="card-body p-4">
                    
                    @if ($errors->any())
                        <div class="alert alert-danger">
                            <ul class="mb-0">
                                @foreach ($errors->all() as $error)
                                    <li>{{ $error }}</li>
                                @endforeach
                            </ul>
                        </div>
                    @endif

                    <form action="{{ route('students.store') }}" method="POST">
                        @csrf
                        
                        <div class="mb-3">
                            <label class="form-label fw-bold">Nomor Induk Siswa (NIS)</label>
                            <input type="text" name="nis" class="form-control" value="{{ old('nis') }}" placeholder="Masukkan NIS..." required>
                        </div>

                        <div class="mb-3">
                            <label class="form-label fw-bold">Nama Lengkap</label>
                            <input type="text" name="name" class="form-control" value="{{ old('name') }}" placeholder="Masukkan nama lengkap siswa..." required>
                        </div>

                        <div class="mb-3">
                            <label class="form-label fw-bold">Jenis Kelamin</label>
                            <select name="gender" class="form-select" required>
                                <option value="">-- Pilih Jenis Kelamin --</option>
                                <option value="L" {{ old('gender') == 'L' ? 'selected' : '' }}>Laki-laki (L)</option>
                                <option value="P" {{ old('gender') == 'P' ? 'selected' : '' }}>Perempuan (P)</option>
                            </select>
                        </div>

                        <div class="mb-4">
                            <label class="form-label fw-bold">Kelas</label>
                            <select name="class_room_id" class="form-select" required>
                                <option value="">-- Pilih Kelas --</option>
                                @foreach($classRooms as $kelas)
                                    <option value="{{ $kelas->id }}" {{ old('class_room_id') == $kelas->id ? 'selected' : '' }}>
                                        {{ $kelas->name }}
                                    </option>
                                @endforeach
                            </select>
                        </div>

                        <div class="d-grid mt-2">
                            <button type="submit" class="btn btn-primary btn-lg fw-bold">Simpan Data Siswa</button>
                        </div>
                    </form>
                </div>
            </div>

        </div>
    </div>
</div>
@endsection