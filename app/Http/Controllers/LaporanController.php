<?php

namespace App\Http\Controllers;

use App\Models\Laporan;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class LaporanController extends Controller
{
    public function index(): View
    {
        $laporans = Laporan::query()->latest('id')->get();

        return view('laporan.index', ['laporans' => $laporans]);
    }

    public function store(Request $request): RedirectResponse
    {
        $isian = $request->validate([
            'judul' => ['required', 'string', 'max:255'],
            'lokasi' => ['required', 'string', 'max:255'],
            'deskripsi' => ['required', 'string'],
        ]);

        $laporan = new Laporan;
        $laporan->judul = $isian['judul'];
        $laporan->lokasi = $isian['lokasi'];
        $laporan->deskripsi = $isian['deskripsi'];
        $laporan->save();

        return to_route('laporan.index')->with('success', 'Laporan berhasil disimpan.');
    }
}
