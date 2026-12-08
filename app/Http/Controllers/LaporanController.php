<?php

namespace App\Http\Controllers;

use App\Http\Requests\LaporanRequest;
use App\Models\Laporan;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Validation\Rule;
use Illuminate\Support\Facades\Gate;
use Illuminate\Database\Eloquent\Builder;
use App\Models\User;
use Illuminate\View\View;

class LaporanController extends Controller
{
    public function home(Request $request): View
    {
        $query = Laporan::query();
        if ($request->user()) {
            $query->visibleTo($request->user());
        }

        return view('beranda', [
            'counts' => $this->statusCounts(clone $query),
            'latestReports' => $request->user() ? $query->latest('id')->limit(3)->get() : collect(),
        ]);
    }

    public function index(Request $request): View
    {
        $filters = $request->validate([
            'q' => ['nullable', 'string', 'max:255'],
            'status' => ['nullable', Rule::in(['Baru', 'Ditangani', 'Selesai'])],
            'sort' => ['nullable', Rule::in(['terbaru', 'terlama', 'diperbarui'])],
            'page' => ['nullable', 'integer', 'min:1'],
        ]);
        $search = trim($filters['q'] ?? '');
        $status = $filters['status'] ?? '';
        $sort = $filters['sort'] ?? 'terbaru';
        $query = Laporan::query()->visibleTo($request->user());
        $counts = $this->statusCounts(clone $query);

        if ($search !== '') {
            $query->where(function ($query) use ($search) {
                $query->where('judul', 'like', '%'.$search.'%')
                    ->orWhere('lokasi', 'like', '%'.$search.'%')
                    ->orWhere('deskripsi', 'like', '%'.$search.'%');
            });
        }

        if ($status !== '') {
            $query->where('status', $status);
        }

        match ($sort) {
            'terlama' => $query->oldest('id'),
            'diperbarui' => $query->latest('updated_at')->latest('id'),
            default => $query->latest('id'),
        };

        return view('laporan.index', [
            'laporans' => $query->paginate(8)->withQueryString(),
            'counts' => $counts,
            'search' => $search,
            'status' => $status,
            'sort' => $sort,
        ]);
    }

    public function create(): View
    {
        Gate::authorize('create', Laporan::class);
        return view('laporan.buat', ['laporan' => new Laporan]);
    }

    public function store(LaporanRequest $request): RedirectResponse
    {
        $laporan = new Laporan;
        $laporan->judul = $request->validated('judul');
        $laporan->lokasi = $request->validated('lokasi');
        $laporan->deskripsi = $request->validated('deskripsi');
        $laporan->user_id = $request->user()->id;
        $laporan->latitude = $request->validated('latitude');
        $laporan->longitude = $request->validated('longitude');
        $laporan->save();

        return to_route('laporan.index')->with('success', __('Laporan berhasil dikirim. Kamu bisa memantau statusnya di sini.'));
    }

    public function show(Laporan $laporan): View
    {
        Gate::authorize('view', $laporan);
        return view('laporan.detail', ['laporan' => $laporan]);
    }

    public function edit(Laporan $laporan): View
    {
        Gate::authorize('update', $laporan);
        return view('laporan.edit', ['laporan' => $laporan]);
    }

    public function update(LaporanRequest $request, Laporan $laporan): RedirectResponse
    {
        $laporan->judul = $request->validated('judul');
        $laporan->lokasi = $request->validated('lokasi');
        $laporan->deskripsi = $request->validated('deskripsi');
        $laporan->latitude = $request->validated('latitude', $laporan->latitude);
        $laporan->longitude = $request->validated('longitude', $laporan->longitude);
        $laporan->save();

        return to_route('laporan.show', $laporan)->with('success', __('Perubahan laporan berhasil disimpan.'));
    }

    public function destroy(Laporan $laporan): RedirectResponse
    {
        Gate::authorize('delete', $laporan);
        $laporan->delete();

        return to_route('laporan.index')->with('success', __('Laporan berhasil dihapus.'));
    }

    public function updateStatus(Request $request, Laporan $laporan): RedirectResponse
    {
        Gate::authorize('updateStatus', $laporan);
        $statusSebelumnya = [
            'Ditangani' => 'Baru',
            'Selesai' => 'Ditangani',
        ];

        $isian = $request->validate([
            'status' => ['required', 'string', Rule::in(array_keys($statusSebelumnya))],
        ]);
        $statusBaru = $isian['status'];
        $redirect = $request->input('return_to') === 'detail'
            ? to_route('laporan.show', $laporan)
            : to_route('laporan.index');

        $jumlahDiperbarui = Laporan::query()
            ->whereKey($laporan->getKey())
            ->where('status', $statusSebelumnya[$statusBaru])
            ->update(['status' => $statusBaru]);

        if ($jumlahDiperbarui === 0) {
            return $redirect->withErrors([
                'status' => __('Perubahan tidak sesuai urutan atau status sudah diperbarui. Periksa status terbaru laporan.'),
            ]);
        }

        return $redirect->with('success', __('Status laporan berhasil diperbarui menjadi :status.', ['status' => __($statusBaru)]));
    }

    public function admin(): View
    {
        return view('admin.dashboard', [
            'counts' => $this->statusCounts(),
            'userCount' => User::query()->where('is_admin', false)->count(),
            'reports' => Laporan::query()->with('user')->latest('id')->limit(6)->get(),
            'queue' => Laporan::query()->with('user')
                ->whereIn('status', ['Baru', 'Ditangani'])
                ->orderByRaw("CASE status WHEN 'Baru' THEN 0 ELSE 1 END")
                ->oldest('id')->limit(5)->get(),
        ]);
    }

    private function statusCounts(?Builder $query = null): Collection
    {
        return ($query ?? Laporan::query())->selectRaw('status, COUNT(*) as total')->groupBy('status')->pluck('total', 'status');
    }
}
