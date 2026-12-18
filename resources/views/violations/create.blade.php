@extends('layouts.app')

@section('content')
<div class="container">
    <div class="row justify-content-center">
        <div class="col-md-8">
            <div class="card shadow-sm border-0" style="border-radius: 15px;">
                <div class="card-header text-white fw-bold py-3 bg-danger d-flex justify-content-between align-items-center flex-wrap gap-2" style="border-radius: 15px 15px 0 0;">
                    <span class="mb-0"><i class="bi bi-exclamation-triangle-fill me-2"></i> Form Pencatatan Pelanggaran Tata Tertib</span>
                    <div class="d-flex gap-2">
                        @if(auth()->user()->role === 'admin')
                            <a href="{{ route('violation-categories.index') }}" class="btn btn-sm btn-outline-light fw-bold">Master Tata Tertib</a>
                        @endif
                        <a href="{{ route('violations.index') }}" class="btn btn-sm btn-light text-danger fw-bold">Riwayat Pelanggaran</a>
                    </div>
                </div>
                <div class="card-body p-4 p-md-5">
                    <form action="{{ route('violations.store') }}" method="POST">
                        @csrf

                        <div class="mb-4">
                            <label class="form-label fw-bold text-muted small">Pilih Siswa Aktif</label>
                            <select name="student_id" class="form-select form-select-lg bg-light pencarian-siswa" required>
                                <option value="">-- Silakan Cari & Pilih Siswa --</option>
                                @foreach($students as $s)
                                    <option value="{{ $s->id }}" {{ (string) old('student_id') === (string) $s->id ? 'selected' : '' }}>
                                        {{ $s->nis }} - {{ $s->name }} ({{ $s->classRoom?->name ?? '-' }})
                                    </option>
                                @endforeach
                            </select>
                        </div>

                        <div class="mb-4">
                            <label class="form-label fw-bold text-muted small">Pilih Kategori Tata Tertib <span class="fw-normal">(Opsional — Mengisi deskripsi otomatis)</span></label>
                            <select name="violation_category_id" id="violation_category_id" class="form-select bg-light">
                                <option value="" data-text="">-- Ketik Manual / Pilih dari Master Tata Tertib --</option>
                                @foreach($categories ?? [] as $cat)
                                    @php
                                        $autoDesc = $cat->name . ($cat->default_action ? ' — Tindakan: ' . $cat->default_action : '');
                                    @endphp
                                    <option value="{{ $cat->id }}"
                                            data-text="{{ $autoDesc }}"
                                            {{ (string) old('violation_category_id') === (string) $cat->id ? 'selected' : '' }}>
                                        [{{ $cat->level }}] {{ $cat->name }}{{ ($showViolationPoints ?? false) ? ' (+' . $cat->points . ' Poin)' : '' }}
                                    </option>
                                @endforeach
                            </select>
                        </div>

                        <div class="mb-4">
                            <label class="form-label fw-bold text-muted small">Bentuk Pelanggaran & Tindakan Pembinaan</label>
                            <textarea name="violation_type" id="violation_type" class="form-control bg-light" rows="4" maxlength="1000" placeholder="Pilih kategori di atas atau ketik rincian kronologi & tindakan pembinaan di sini..." required>{{ old('violation_type') }}</textarea>
                            <small class="text-muted">Anda tetap dapat menyesuaikan atau menambahkan detail kronologi pada kotak di atas.</small>
                        </div>

                        <div class="text-end border-top pt-4">
                            <button type="submit" class="btn btn-danger btn-lg px-5 fw-bold shadow-sm" style="border-radius: 10px;">
                                <i class="bi bi-floppy-fill me-1"></i> Simpan Pelanggaran
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
    document.addEventListener("DOMContentLoaded", function() {
        const categorySelect = document.getElementById('violation_category_id');
        const textArea = document.getElementById('violation_type');

        if (categorySelect && textArea) {
            categorySelect.addEventListener('change', function() {
                const selected = this.options[this.selectedIndex];
                const templateText = selected ? selected.getAttribute('data-text') : '';
                if (templateText) {
                    textArea.value = templateText;
                    textArea.focus();
                }
            });
        }
    });
</script>
@endsection
