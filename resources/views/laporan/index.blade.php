<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Lapor Sampah</title>
    @vite('resources/css/app.css')
</head>
<body class="min-h-screen bg-slate-50 text-slate-900">
    <main class="mx-auto max-w-5xl px-4 py-10 sm:px-6">
        <h1 class="mb-6 text-3xl font-bold">Lapor Sampah</h1>

        @if (session('success'))
            <p role="status" class="mb-6 rounded-lg border border-green-200 bg-green-50 p-4 text-green-900">
                {{ session('success') }}
            </p>
        @endif

        <div class="grid items-start gap-6 lg:grid-cols-2">
            <section class="rounded-xl border border-slate-200 bg-white p-6">
                <h2 class="mb-4 text-xl font-semibold">Buat laporan</h2>

                <form method="POST" action="{{ route('laporan.store') }}" class="space-y-4">
                    @csrf

                    <div>
                        <label for="judul" class="block text-sm font-medium">Judul</label>
                        <input id="judul" name="judul" value="{{ old('judul') }}" required maxlength="255"
                            class="mt-1 w-full rounded-lg border border-slate-400 px-3 py-2">
                        @error('judul')
                            <p class="mt-1 text-sm text-red-700">{{ $message }}</p>
                        @enderror
                    </div>

                    <div>
                        <label for="lokasi" class="block text-sm font-medium">Lokasi</label>
                        <input id="lokasi" name="lokasi" value="{{ old('lokasi') }}" required maxlength="255"
                            class="mt-1 w-full rounded-lg border border-slate-400 px-3 py-2">
                        @error('lokasi')
                            <p class="mt-1 text-sm text-red-700">{{ $message }}</p>
                        @enderror
                    </div>

                    <div>
                        <label for="deskripsi" class="block text-sm font-medium">Deskripsi</label>
                        <textarea id="deskripsi" name="deskripsi" rows="4" required
                            class="mt-1 w-full rounded-lg border border-slate-400 px-3 py-2">{{ old('deskripsi') }}</textarea>
                        @error('deskripsi')
                            <p class="mt-1 text-sm text-red-700">{{ $message }}</p>
                        @enderror
                    </div>

                    <button type="submit" class="rounded-lg bg-green-800 px-4 py-2 font-medium text-white hover:bg-green-900">
                        Kirim laporan
                    </button>
                </form>
            </section>

            <section class="min-w-0 rounded-xl border border-slate-200 bg-white p-6">
                <h2 class="mb-4 text-xl font-semibold">Daftar laporan</h2>

                @forelse ($laporans as $laporan)
                    <article class="border-t border-slate-200 py-4 wrap-anywhere">
                        <h3 class="font-semibold">{{ $laporan->judul }}</h3>
                        <p class="mt-1 text-sm text-slate-700">Lokasi {{ $laporan->lokasi }}</p>
                        <p class="mt-2 whitespace-pre-wrap">{{ $laporan->deskripsi }}</p>
                        <p class="mt-2 text-sm font-medium">Status {{ $laporan->status }}</p>
                        @if (in_array($laporan->status, ['Baru', 'Ditangani']))
    <form method="POST" action="{{ route('laporan.update-status', $laporan) }}">
        @csrf
        @method('PATCH')

        @if ($laporan->status === 'Baru')
            <button type="submit" name="status" value="Ditangani"
                class="mt-2 rounded-lg bg-green-800 px-4 py-2 text-white">
                Tandai Ditangani
            </button>
        @else
            <button type="submit" name="status" value="Selesai"
                class="mt-2 rounded-lg bg-green-800 px-4 py-2 text-white">
                Tandai Selesai
            </button>
        @endif
    </form>
@endif
                        @if (in_array($laporan->status, ['Baru', 'Ditangani']))
    <form method="POST" action="{{ route('laporan.update-status', $laporan) }}">
        @csrf
        @method('PATCH')

        @if ($laporan->status === 'Baru')
            <button type="submit" name="status" value="Ditangani"
                class="mt-2 rounded-lg bg-green-800 px-4 py-2 text-white">
                Tandai Ditangani
            </button>
        @else
            <button type="submit" name="status" value="Selesai"
                class="mt-2 rounded-lg bg-green-800 px-4 py-2 text-white">
                Tandai Selesai
            </button>
        @endif
    </form>
@endif
                        @if (in_array($laporan->status, ['Baru', 'Ditangani']))
    <form method="POST" action="{{ route('laporan.update-status', $laporan) }}">
        @csrf
        @method('PATCH')

        @if ($laporan->status === 'Baru')
            <button type="submit" name="status" value="Ditangani"
                class="mt-2 rounded-lg bg-green-800 px-4 py-2 text-white">
                Tandai Ditangani
            </button>
        @else
            <button type="submit" name="status" value="Selesai"
                class="mt-2 rounded-lg bg-green-800 px-4 py-2 text-white">
                Tandai Selesai
            </button>
        @endif
    </form>
@endif
                    </article>
                @empty
                    <p class="text-slate-700">Belum ada laporan.</p>
                @endforelse
            </section>
        </div>
    </main>
</body>
</html>
