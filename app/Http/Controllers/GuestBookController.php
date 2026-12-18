<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\GuestBook;
use Illuminate\Http\Request;

class GuestBookController extends Controller
{
    public function index()
    {
        $guests = GuestBook::latest()->paginate(10);
        return view('guest_books.index', compact('guests'));
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'name' => 'required|string|max:255',
            'institution' => 'nullable|string|max:255',
            'purpose' => 'required|string|max:255',
            'visited_person' => 'required|string|max:255',
            'phone' => 'nullable|string|max:30',
        ], [
            'name.required' => 'Nama tamu wajib diisi.',
            'purpose.required' => 'Keperluan kunjungan wajib diisi.',
            'visited_person.required' => 'Nama guru/staf yang ditemui wajib diisi.',
        ]);

        $data['institution'] = !empty($data['institution']) ? trim($data['institution']) : '-';
        $data['phone'] = !empty($data['phone']) ? trim($data['phone']) : '-';

        $guest = GuestBook::create($data);

        ActivityLog::record('Buku Tamu', "Mencatat kunjungan tamu {$guest->name} ({$guest->institution}).");

        return back()->with('success', 'Data tamu berhasil disimpan.');
    }

    public function destroy(GuestBook $guest_book)
    {
        abort_if(!in_array(auth()->user()->role, ['admin', 'piket'], true), 403, 'Akses Ditolak!');

        $name = $guest_book->name;
        $guest_book->delete();

        ActivityLog::record('Hapus Buku Tamu', "Menghapus data kunjungan tamu {$name}.");

        return back()->with('success', 'Data kunjungan tamu berhasil dihapus.');
    }
}
