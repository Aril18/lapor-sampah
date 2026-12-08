<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">

    <title>Beranda — Lapor Sampah</title>

    @vite('resources/css/app.css')

    <style>
        :focus-visible {
            outline: 3px solid #85e896;
            outline-offset: 4px;
        }

        .bagian-utama {
            background:
                radial-gradient(
                    ellipse at 85% 90%,
                    #225c354d,
                    transparent 55%
                ),
                #0c160f;
        }

        @media (prefers-reduced-motion: no-preference) {
            .muncul {
                animation: tampil 650ms ease-out backwards;
            }

            .jeda {
                animation-delay: 150ms;
            }

            .tombol {
                transition:
                    transform 180ms ease,
                    background-color 180ms ease;
            }

            .tombol:hover {
                transform: translateY(-3px);
            }

            @view-transition {
                navigation: auto;
            }
        }

        @keyframes tampil {
            from {
                opacity: 0;
                transform: translateY(18px);
                filter: blur(4px);
            }

            to {
                opacity: 1;
                transform: translateY(0);
                filter: blur(0);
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

<body class="bg-[#f5f8f3] font-sans text-[#15291b]">
    @php
        $jumlahStatus = $laporans->countBy('status');
        $laporanTerbaru = $laporans->take(3);
    @endphp

    <header class="border-b border-white/10 bg-[#0c160f] text-white">
        <div class="mx-auto flex max-w-7xl flex-wrap items-center justify-between gap-5 px-5 py-5 lg:px-8">
            <a href="{{ url('/') }}" class="flex items-center gap-3 font-bold">
                <span class="rounded-xl bg-[#a8f294] px-3 py-2 text-[#122315]">
                    LS
                </span>
                <span class="text-xl">Lapor Sampah</span>
            </a>

            <nav aria-label="Navigasi utama" class="flex flex-wrap items-center gap-5">
                <a href="{{ url('/') }}"
                   aria-current="page"
                   class="font-semibold text-[#a8f294]">
                    Beranda
                </a>

                <a href="{{ route('laporan.index') }}" class="hover:underline">
                    Daftar laporan
                </a>

                <a href="{{ route('laporan.create') }}"
                   class="tombol rounded-full bg-white px-5 py-2 font-semibold text-[#15291b]">
                    Buat laporan
                </a>
            </nav>
        </div>
    </header>

    <main>
        <section class="bagian-utama text-white" aria-labelledby="judul-beranda">
            <div class="mx-auto grid max-w-7xl items-center gap-12 px-5 py-16 lg:grid-cols-2 lg:px-8 lg:py-24">
                <div class="muncul">
                    <h1 id="judul-beranda"
                        class="text-4xl leading-tight font-bold tracking-tight sm:text-5xl lg:text-6xl">
                        Lingkungan bersih.
                        <span class="block text-[#a8f294]">
                            Mulai dari laporanmu.
                        </span>
                    </h1>

                    <p class="mt-6 max-w-lg text-lg leading-relaxed text-green-100/70">
                        Catat lokasi sampah yang menumpuk, sampaikan kondisinya,
                        dan pantau perkembangan penanganannya.
                    </p>

                    <div class="mt-8 flex flex-wrap gap-4">
                        <a href="{{ route('laporan.create') }}"
                           class="tombol rounded-full bg-[#a8f294] px-7 py-3 font-semibold text-[#15291b]">
                            Laporkan sampah
                        </a>

                        <a href="{{ route('laporan.index') }}"
                           class="tombol rounded-full border border-white/20 px-7 py-3 font-semibold">
                            Pantau laporan
                        </a>
                    </div>
                </div>

                <section class="muncul jeda rounded-3xl border border-white/15 bg-white/5 p-6 shadow-2xl"
                         aria-labelledby="judul-aktivitas">
                    <div class="flex flex-wrap items-center justify-between gap-3">
                        <h2 id="judul-aktivitas" class="text-xl font-semibold">
                            Aktivitas laporan
                        </h2>

                        <span class="text-sm text-green-100/70">
                            {{ $laporans->count() }} laporan
                        </span>
                    </div>

                    <dl class="mt-6 grid grid-cols-3 gap-3">
                        @foreach (['Baru', 'Ditangani', 'Selesai'] as $status)
                            <div class="rounded-2xl bg-black/20 p-3">
                                <dt class="text-sm text-green-100/70">
                                    {{ $status }}
                                </dt>

                                <dd class="mt-2 text-3xl font-bold text-[#a8f294]">
                                    {{ $jumlahStatus->get($status, 0) }}
                                </dd>
                            </div>
                        @endforeach
                    </dl>

                    <h3 class="mt-7 text-sm font-semibold text-green-100/70">
                        Laporan terbaru
                    </h3>

                    <div class="mt-3">
                        @forelse ($laporanTerbaru as $laporan)
                            <article class="border-t border-white/10 py-4">
                                <div class="flex flex-wrap items-center justify-between gap-2">
                                    <h4 class="min-w-0 break-words font-semibold">
                                        {{ $laporan->judul }}
                                    </h4>

                                    <span class="rounded-full border border-white/15 px-3 py-1 text-sm text-[#a8f294]">
                                        {{ $laporan->status }}
                                    </span>
                                </div>

                                <p class="mt-2 break-words text-sm text-green-100/60">
                                    {{ $laporan->lokasi }}
                                </p>
                            </article>
                        @empty
                            <p class="py-4 text-green-100/70">
                                Belum ada laporan. Kamu bisa membuat laporan pertama.
                            </p>
                        @endforelse
                    </div>
                </section>
            </div>
        </section>

        <section class="mx-auto max-w-7xl px-5 py-16 lg:px-8"
                 aria-labelledby="judul-alur">
            <div class="max-w-2xl">
                <h2 id="judul-alur" class="text-3xl font-bold tracking-tight">
                    Dari laporan menjadi tindakan.
                </h2>

                <p class="mt-3 text-lg text-stone-600">
                    Ikuti perkembangan laporan sejak dikirim sampai penanganannya selesai.
                </p>
            </div>

            <div class="mt-8 grid gap-5 md:grid-cols-3">
                <article class="rounded-2xl border border-green-900/10 bg-white p-6">
                    <h3 class="text-xl font-semibold">Catat lokasi</h3>
                    <p class="mt-3 leading-relaxed text-stone-600">
                        Tulis judul, alamat atau patokan lokasi,
                        serta kondisi sampah yang kamu temukan.
                    </p>
                </article>

                <article class="rounded-2xl border border-green-900/10 bg-white p-6">
                    <h3 class="text-xl font-semibold">Kirim laporan</h3>
                    <p class="mt-3 leading-relaxed text-stone-600">
                        Setelah disimpan, laporan muncul dalam daftar
                        dengan status Baru.
                    </p>
                </article>

                <article class="rounded-2xl border border-green-900/10 bg-white p-6">
                    <h3 class="text-xl font-semibold">Pantau penanganan</h3>
                    <p class="mt-3 leading-relaxed text-stone-600">
                        Lihat perubahan status menjadi Ditangani,
                        kemudian Selesai setelah penanganan berakhir.
                    </p>
                </article>
            </div>
        </section>
    </main>

    <footer class="border-t border-green-900/10">
        <div class="mx-auto flex max-w-7xl flex-wrap justify-between gap-4 px-5 py-6 text-sm lg:px-8">
            <span class="font-semibold">Lapor Sampah</span>

            <a href="{{ route('laporan.create') }}" class="underline underline-offset-4">
                Buat laporan
            </a>
        </div>
    </footer>
</body>
</html>