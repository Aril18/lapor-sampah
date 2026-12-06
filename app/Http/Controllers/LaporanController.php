<?php

namespace App\Http\Controllers;

use App\Models\Laporan;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class LaporanController extends Controller
{
    public function index(): View
    {
        $laporans = Laporan::query()->latest('id')->get();

        return view('laporan.desain', ['laporans' => $laporans]);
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

    public function updateStatus(Request $request, Laporan $laporan): RedirectResponse
    {
        $statusSebelumnya = [
            'Ditangani' => 'Baru',
            'Selesai' => 'Ditangani',
        ];

        $isian = $request->validate([
            'status' => ['required', 'string', Rule::in(array_keys($statusSebelumnya))],
        ]);
        $statusBaru = $isian['status'];

        $jumlahDiperbarui = Laporan::query()
            ->whereKey($laporan->getKey())
            ->where('status', $statusSebelumnya[$statusBaru])
            ->update(['status' => $statusBaru]);

        if ($jumlahDiperbarui === 0) {
            return to_route('laporan.index')->withErrors([
                'status' => 'Perubahan status tidak sesuai urutan. Periksa status terbaru laporan.',
            ]);
        }

        return to_route('laporan.index')->with('success', 'Status laporan berhasil diperbarui.');
    }
}
