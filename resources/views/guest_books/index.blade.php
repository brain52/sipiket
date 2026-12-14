@extends('layouts.app')
@section('content')
<div class="container">
    <div class="card shadow-sm border-0 mb-4">
        <div class="card-header bg-primary text-white">Input Tamu Baru</div>
        <div class="card-body">
            <form action="{{ route('guest_books.store') }}" method="POST" class="row g-3">
                @csrf
                <div class="col-md-3"><input type="text" name="name" class="form-control" placeholder="Nama Tamu" required></div>
                <div class="col-md-2"><input type="text" name="institution" class="form-control" placeholder="Instansi"></div>
                <div class="col-md-3"><input type="text" name="purpose" class="form-control" placeholder="Keperluan" required></div>
                <div class="col-md-2"><input type="text" name="visited_person" class="form-control" placeholder="Temui Siapa" required></div>
                <div class="col-md-2"><button type="submit" class="btn btn-success w-100">Simpan</button></div>
            </form>
        </div>
    </div>

    <div class="card shadow-sm border-0">
        <div class="table-responsive">
            <table class="table table-hover align-middle">
                <thead class="table-dark">
                    <tr><th>Waktu</th><th>Nama</th><th>Asal</th><th>Keperluan</th><th>Temui</th></tr>
                </thead>
                <tbody>
                    @foreach($guests as $g)
                    <tr>
                        <td>{{ $g->created_at->format('d M H:i') }}</td>
                        <td>{{ $g->name }}</td>
                        <td>{{ $g->institution }}</td>
                        <td>{{ $g->purpose }}</td>
                        <td>{{ $g->visited_person }}</td>
                    </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection