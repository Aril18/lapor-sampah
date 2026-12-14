<?php

namespace App\Http\Controllers;

use App\Http\Requests\LaporanRequest;
use App\Models\Laporan;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response as InertiaResponse;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Throwable;

class LaporanController extends Controller
{
    public function home(Request $request): InertiaResponse
    {
        $query = Laporan::query();
        if ($request->user()) {
            $query->visibleTo($request->user());
        }

        return Inertia::render('Home', [
            'counts' => $this->countValues(clone $query),
            'latestReports' => $request->user() ? $query->latest('id')->limit(3)->get()->map(fn (Laporan $report) => $this->summary($report)) : [],
        ]);
    }

    public function index(Request $request): InertiaResponse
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

        $reports = $query->paginate(8)->withQueryString();

        return Inertia::render('Reports/Index', [
            // Kirim hanya data yang diperlukan daftar, bukan seluruh model/database.
            'reports' => [
                'data' => $reports->getCollection()->map(fn (Laporan $report) => [
                    'id' => $report->id,
                    'title' => $report->judul,
                    'location' => $report->lokasi,
                    'status' => $report->status,
                    'createdAt' => $report->created_at->toIso8601String(),
                    'createdLabel' => $report->created_at->timezone('Asia/Makassar')
                        ->locale(app()->getLocale())->translatedFormat('d M Y'),
                    'photoUrl' => $report->photoUrl(),
                    'detailUrl' => route('laporan.show', $report),
                ]),
                'total' => $reports->total(),
                'currentPage' => $reports->currentPage(),
                'lastPage' => $reports->lastPage(),
                'previousUrl' => $reports->previousPageUrl(),
                'nextUrl' => $reports->nextPageUrl(),
            ],
            'counts' => collect(['Baru', 'Ditangani', 'Selesai'])
                ->mapWithKeys(fn (string $label) => [$label => (int) $counts->get($label, 0)]),
            'filters' => ['q' => $search, 'status' => $status, 'sort' => $sort],
        ]);
    }

    public function create(): InertiaResponse
    {
        Gate::authorize('create', Laporan::class);

        return Inertia::render('Reports/Editor', ['report' => null, 'submitUrl' => route('laporan.store'), 'cancelUrl' => route('laporan.index')]);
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
        $photoPath = $this->storePhoto($request);
        $laporan->photo_path = $photoPath;
        try {
            $laporan->save();
        } catch (Throwable $exception) {
            if ($photoPath) {
                Storage::disk('local')->delete($photoPath);
            }
            throw $exception;
        }

        return to_route('laporan.index')->with('success', __('Laporan berhasil dikirim. Kamu bisa memantau statusnya di sini.'));
    }

    public function show(Laporan $laporan): InertiaResponse
    {
        Gate::authorize('view', $laporan);

        return Inertia::render('Reports/Show', [
            'report' => [
                'id' => $laporan->id,
                'title' => $laporan->judul,
                'location' => $laporan->lokasi,
                'description' => $laporan->deskripsi,
                'status' => $laporan->status,
                'latitude' => $laporan->latitude,
                'longitude' => $laporan->longitude,
                'photoUrl' => $laporan->photoUrl(),
                'author' => auth()->user()->is_admin ? ($laporan->user?->name ?? __('Laporan lama tanpa akun')) : null,
                'createdAt' => $laporan->created_at->toIso8601String(),
                'createdLabel' => $laporan->created_at->timezone('Asia/Makassar')->locale(app()->getLocale())->translatedFormat('d F Y, H:i'),
                'updatedAt' => $laporan->updated_at->toIso8601String(),
                'updatedLabel' => $laporan->updated_at->timezone('Asia/Makassar')->locale(app()->getLocale())->translatedFormat('d F Y, H:i'),
                'nextStatus' => ['Baru' => 'Ditangani', 'Ditangani' => 'Selesai'][$laporan->status] ?? null,
                'canEdit' => Gate::allows('update', $laporan),
                'canDelete' => Gate::allows('delete', $laporan),
                'canUpdateStatus' => Gate::allows('updateStatus', $laporan),
                'editUrl' => route('laporan.edit', $laporan),
                'deleteUrl' => route('laporan.destroy', $laporan),
                'statusUrl' => route('laporan.update-status', $laporan),
            ],
        ]);
    }

    public function edit(Laporan $laporan): InertiaResponse
    {
        Gate::authorize('update', $laporan);

        return Inertia::render('Reports/Editor', [
            'report' => [
                'id' => $laporan->id, 'judul' => $laporan->judul, 'lokasi' => $laporan->lokasi,
                'deskripsi' => $laporan->deskripsi, 'status' => $laporan->status,
                'latitude' => $laporan->latitude, 'longitude' => $laporan->longitude, 'photoUrl' => $laporan->photoUrl(),
            ],
            'submitUrl' => route('laporan.update', $laporan), 'cancelUrl' => route('laporan.show', $laporan),
        ]);
    }

    public function photo(Laporan $laporan): StreamedResponse
    {
        Gate::authorize('view', $laporan);
        abort_unless($laporan->photo_path && Storage::disk('local')->exists($laporan->photo_path), 404);

        return Storage::disk('local')->response($laporan->photo_path, null, [
            'Cache-Control' => 'private, no-store',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    public function update(LaporanRequest $request, Laporan $laporan): RedirectResponse
    {
        $photoPath = $this->storePhoto($request);
        try {
            $oldPhoto = DB::transaction(function () use ($request, $laporan, $photoPath) {
                $report = Laporan::query()->lockForUpdate()->findOrFail($laporan->id);
                Gate::authorize('update', $report);
                $oldPath = $report->photo_path;
                $report->judul = $request->validated('judul');
                $report->lokasi = $request->validated('lokasi');
                $report->deskripsi = $request->validated('deskripsi');
                $report->latitude = $request->validated('latitude', $report->latitude);
                $report->longitude = $request->validated('longitude', $report->longitude);
                if ($photoPath) {
                    $report->photo_path = $photoPath;
                } elseif ($request->boolean('remove_photo')) {
                    $report->photo_path = null;
                }
                $report->save();

                return $oldPath !== $report->photo_path ? $oldPath : null;
            }, 3);
        } catch (Throwable $exception) {
            if ($photoPath) {
                Storage::disk('local')->delete($photoPath);
            }
            throw $exception;
        }
        if ($oldPhoto) {
            Storage::disk('local')->delete($oldPhoto);
        }

        return to_route('laporan.show', $laporan)->with('success', __('Perubahan laporan berhasil disimpan.'));
    }

    public function destroy(Laporan $laporan): RedirectResponse
    {
        Gate::authorize('delete', $laporan);
        $photoPath = DB::transaction(function () use ($laporan) {
            $report = Laporan::query()->lockForUpdate()->findOrFail($laporan->id);
            Gate::authorize('delete', $report);
            $path = $report->photo_path;
            $report->delete();

            return $path;
        }, 3);
        if ($photoPath) {
            Storage::disk('local')->delete($photoPath);
        }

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

        $jumlahDiperbarui = DB::transaction(function () use ($laporan, $statusSebelumnya, $statusBaru) {
            $changed = Laporan::query()->whereKey($laporan->getKey())->where('status', $statusSebelumnya[$statusBaru])->update(['status' => $statusBaru]);
            if ($changed && $laporan->user_id) app(\App\Services\AccountNotices::class)->send(
                $laporan->user_id, 'report:'.$laporan->id.':'.$statusBaru,
                'Status laporan :title diperbarui menjadi :status.', ['title' => $laporan->judul, 'status' => $statusBaru],
                route('laporan.show', $laporan, false),
            );
            return $changed;
        }, 3);

        if ($jumlahDiperbarui === 0) {
            return $redirect->withErrors([
                'status' => __('Perubahan tidak sesuai urutan atau status sudah diperbarui. Periksa status terbaru laporan.'),
            ]);
        }

        return $redirect->with('success', __('Status laporan berhasil diperbarui menjadi :status.', ['status' => __($statusBaru)]));
    }

    public function admin(): InertiaResponse
    {
        return Inertia::render('Admin/Dashboard', [
            'counts' => $this->countValues(),
            'userCount' => User::query()->where('is_admin', false)->whereDoesntHave('collectionStaff')->count(),
            'reports' => Laporan::query()->with('user')->latest('id')->limit(6)->get()->map(fn (Laporan $report) => $this->summary($report, true)),
            'queue' => Laporan::query()->with('user')
                ->whereIn('status', ['Baru', 'Ditangani'])
                ->orderByRaw("CASE status WHEN 'Baru' THEN 0 ELSE 1 END")
                ->oldest('id')->limit(5)->get()->map(fn (Laporan $report) => $this->summary($report, true)),
        ]);
    }

    private function summary(Laporan $report, bool $withAuthor = false): array
    {
        return [
            'id' => $report->id, 'title' => $report->judul, 'location' => $report->lokasi,
            'description' => \Illuminate\Support\Str::limit($report->deskripsi, 150), 'status' => $report->status,
            'author' => $withAuthor ? ($report->user?->name ?? __('Laporan lama tanpa akun')) : null,
            'createdAt' => $report->created_at->toIso8601String(),
            'createdLabel' => $report->created_at->timezone('Asia/Makassar')->locale(app()->getLocale())->translatedFormat('d M Y'),
            'detailUrl' => route('laporan.show', $report),
        ];
    }

    private function countValues(?Builder $query = null): array
    {
        $counts = $this->statusCounts($query);
        return collect(['Baru', 'Ditangani', 'Selesai'])->mapWithKeys(fn (string $status) => [$status => (int) $counts->get($status, 0)])->all();
    }

    private function storePhoto(LaporanRequest $request): ?string
    {
        if (! $request->hasFile('foto')) {
            return null;
        }
        $path = $request->file('foto')->store('report-photos', 'local');
        if ($path === false) {
            throw ValidationException::withMessages(['foto' => __('Foto belum bisa disimpan. Coba lagi.')]);
        }

        return $path;
    }

    private function statusCounts(?Builder $query = null): Collection
    {
        return ($query ?? Laporan::query())->selectRaw('status, COUNT(*) as total')->groupBy('status')->pluck('total', 'status');
    }
}
