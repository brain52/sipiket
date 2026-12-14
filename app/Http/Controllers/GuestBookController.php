<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;

class GuestBookController extends Controller
{
    public function index() {
    $guests = \App\Models\GuestBook::latest()->paginate(10);
    return view('guest_books.index', compact('guests'));
}

public function store(Request $request) {
        $data = $request->validate([
            'name' => 'required',
            'institution' => 'nullable',
            'purpose' => 'required',
            'visited_person' => 'required',
            'phone' => 'nullable' // Tambahkan validasi phone
        ]);

        // Jika phone kosong, isi dengan tanda strip (-) agar database tidak error
        $data['phone'] = $data['phone'] ?? '-'; 
        
        // Gunakan $data yang sudah divalidasi, jangan $request->all()
        \App\Models\GuestBook::create($data); 

        return back()->with('success', 'Data tamu berhasil disimpan.');
    }
}
