<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">

    <title>Tambah laporan — Lapor Sampah</title>

    @vite('resources/css/app.css')

    <style>
        :focus-visible {
            outline: 3px solid #65a86b;
            outline-offset: 3px;
        }

        @media (prefers-reduced-motion: no-preference) {
            .halaman-form {
                animation: buka-form 450ms ease-out both;
            }

            .tombol-kirim {
                transition: transform 180ms ease;
            }

            .tombol-kirim:hover {
                transform: translateY(-2px);
            }

            @view-transition {
                navigation: auto;
            }
        }

        @keyframes buka-form {
            from {
                opacity: 0;
                transform: translateY(16px);
            }

            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        @media (prefers-reduced-motion: reduce) {
            ::view-transition-old(root),
            ::view-transition-new(root) {
                animation: none;
            }
        }
    </style>
</head>

<body class="min-h-screen bg-[#f7f4ed] text-[#132b1e]">
    <header class="bg-[#204b35] text-white">
        <nav class="mx-auto flex max-w-7xl flex-wrap items-center justify-between gap-4 px-5 py-4"
             aria-label="Navigasi utama">
            <a href="{{ route('laporan.index') }}" class="text-xl font-bold">
                Lapor Sampah
            </a>

            <a href="{{ route('laporan.index') }}" class="underline underline-offset-4">
                Kembali ke daftar laporan
            </a>
        </nav>
    </header>

    <main class="halaman-form mx-auto max-w-2xl px-5 py-10">
        <h1 class="text-3xl font-bold">Tambah laporan</h1>

        <p class="mt-2 text-stone-600">
            Isi lokasi dan kondisi sampah agar penanganannya bisa dipantau.
        </p>

        @if ($errors->any())
            <div role="alert" class="mt-6 rounded-lg bg-red-50 p-4 text-red-800">
                <p class="font-semibold">Periksa kembali isian berikut.</p>

                <ul class="mt-2 list-inside list-disc">
                    @foreach ($errors->all() as $pesan)
                        <li>{{ $pesan }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <form method="POST"
              action="{{ route('laporan.store') }}"
              class="mt-6 space-y-5 rounded-2xl border border-stone-300 bg-white p-6">
            @csrf

            <div>
                <label for="judul" class="mb-2 block font-semibold">
                    Judul laporan
                </label>

                <input id="judul"
                       name="judul"
                       type="text"
                       value="{{ old('judul') }}"
                       required
                       maxlength="255"
                       placeholder="Contoh: Sampah di balai banjar"
                       class="w-full rounded-lg border border-stone-300 px-3 py-3">
            </div>

            <div>
                <label for="lokasi" class="mb-2 block font-semibold">
                    Lokasi
                </label>

                <input id="lokasi"
                       name="lokasi"
                       type="text"
                       value="{{ old('lokasi') }}"
                       required
                       maxlength="255"
                       placeholder="Tuliskan alamat atau patokan lokasi"
                       class="w-full rounded-lg border border-stone-300 px-3 py-3">
            </div>

            <div>
                <label for="deskripsi" class="mb-2 block font-semibold">
                    Keterangan
                </label>

                <textarea id="deskripsi"
                          name="deskripsi"
                          rows="5"
                          required
                          placeholder="Jelaskan kondisi sampah yang kamu temukan"
                          class="block w-full resize-y rounded-lg border border-stone-300 px-3 py-3">{{ old('deskripsi') }}</textarea>
            </div>

            <button type="submit"
                    class="tombol-kirim w-full rounded-lg bg-[#204b35] px-5 py-3 font-semibold text-white hover:bg-[#153824]">
                Kirim laporan
            </button>
        </form>
    </main>
</body>
</html>