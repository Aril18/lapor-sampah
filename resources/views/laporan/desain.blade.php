<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">

    <title>Lapor Sampah</title>

    @vite('resources/css/app.css')

    <style>
        .judul {
            font-family: Georgia, "Times New Roman", serif;
        }

        :focus-visible {
            outline: 3px solid #b47720;
            outline-offset: 4px;
        }

        section[id] {
            scroll-margin-top: 24px;
        }

        @media (prefers-reduced-motion: no-preference) {
            html {
                scroll-behavior: smooth;
            }

            .muncul {
                animation: muncul 600ms ease-out backwards;
            }

            .foto {
                animation-delay: 100ms;
            }

            .kartu-baru {
                animation-delay: 150ms;
            }

            .kartu-ditangani {
                animation-delay: 250ms;
            }

            .kartu-selesai {
                animation-delay: 350ms;
            }

            .panel {
                animation-delay: 400ms;
            }

            .tombol {
                transition:
                    transform 180ms ease,
                    background-color 180ms ease;
            }

            .tombol:hover {
                transform: translateY(-3px);
            }

            .tombol:active {
                transform: translateY(0);
            }

            section:target {
                animation: sorot 900ms ease-out;
            }

            @view-transition {
                navigation: auto;
            }
        }

        @keyframes muncul {
            from {
                opacity: 0;
                transform: translateY(14px);
            }

            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        @keyframes sorot {
            from {
                box-shadow: 0 0 0 4px #b6cdb5;
            }

            to {
                box-shadow: 0 0 0 0 transparent;
            }
        }

        @media (prefers-reduced-motion: reduce) {
            html {
                scroll-behavior: auto;
            }

            ::view-transition-old(root),
            ::view-transition-new(root) {
                animation: none;
            }
        }
        .intro-sampah {
    display: none;
}

@media (prefers-reduced-motion: no-preference) {
    .intro-sampah {
        position: fixed;
        inset: 0;
        z-index: 100;
        display: grid;
        place-content: center;
        justify-items: center;
        gap: 20px;
        background: #f7f4ed;
        pointer-events: none;
        animation: tutup-intro 1600ms ease-in-out forwards;
    }

    .intro-logo {
        display: grid;
        place-items: center;
        width: 100px;
        height: 100px;
        border-radius: 24px;
        background: #204b35;
        color: white;
        font: bold 48px Georgia, serif;
        box-shadow: 0 20px 50px #204b3526;
        animation: masuk-logo 700ms cubic-bezier(.2, .8, .2, 1) both;
    }

    .intro-nama {
        color: #204b35;
        font: bold 30px Georgia, serif;
        animation: muncul 600ms 200ms backwards;
    }

    body .muncul {
        animation-delay: 1200ms;
    }

    body .foto {
        animation-delay: 1350ms;
    }

    body .kartu-baru {
        animation-delay: 1450ms;
    }

    body .kartu-ditangani {
        animation-delay: 1550ms;
    }

    body .kartu-selesai {
        animation-delay: 1650ms;
    }

    body .panel {
        animation-delay: 1750ms;
    }
}

@keyframes masuk-logo {
    from {
        opacity: 0;
        transform: translateY(25px) scale(.7) rotate(-10deg);
    }

    to {
        opacity: 1;
        transform: translateY(0) scale(1) rotate(0);
    }
}

@keyframes tutup-intro {
    0%, 65% {
        opacity: 1;
        visibility: visible;
    }

    100% {
        opacity: 0;
        visibility: hidden;
    }
}
.hero-lapor {
    position: relative;
    isolation: isolate;
    overflow: hidden;
    border-radius: 24px;
    padding: 80px 24px 100px;
    background: #0c160f;
    color: white;
    text-align: center;
}

.hero-lapor::before {
    content: "";
    position: absolute;
    inset: 0;
    z-index: -1;
    pointer-events: none;
    background:
        radial-gradient(
            ellipse at 50% 115%,
            #5ff96580,
            transparent 58%
        ),
        radial-gradient(
            ellipse at 95% 5%,
            #3d79413b,
            transparent 45%
        );
}

.hero-isi {
    max-width: 850px;
    margin-inline: auto;
}

.hero-lapor h1 {
    margin: 0;
    font-family: "Segoe UI", sans-serif;
    font-size: clamp(36px, 5vw, 64px);
    font-weight: 750;
    line-height: 1.12;
    letter-spacing: -0.045em;
    text-wrap: balance;
}

.hero-kata {
    display: inline-block;
}

.hero-hijau {
    color: #8afa82;
}

.hero-deskripsi {
    max-width: 560px;
    margin: 24px auto 0;
    color: #b8c6ba;
    font-size: 17px;
    line-height: 1.7;
}

.hero-aksi {
    display: flex;
    justify-content: center;
    flex-wrap: wrap;
    gap: 14px;
    margin-top: 32px;
}

.hero-tombol-utama,
.hero-tombol-kedua {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    gap: 16px;
    border-radius: 999px;
    padding: 14px 26px;
    font-weight: 650;
    text-decoration: none;
}

.hero-tombol-utama {
    background: #8afa82;
    color: #102616;
}

.hero-tombol-utama:hover {
    background: #b6ffad;
}

.hero-tombol-kedua {
    border: 1px solid #ffffff33;
    background: #ffffff0d;
    color: white;
}

.hero-tombol-kedua:hover {
    background: #ffffff1f;
}

@media (prefers-reduced-motion: no-preference) {
    .hero-kata {
        animation: kata-jelas 700ms both;
        animation-delay: calc(1200ms + var(--urutan) * 100ms);
    }

    .hero-deskripsi {
        animation: muncul 700ms 1700ms backwards;
    }

    .hero-aksi {
        animation: muncul 700ms 1850ms backwards;
    }

    .hero-lapor::before {
        animation: cahaya-hijau 7s ease-in-out infinite alternate;
    }
}

@keyframes kata-jelas {
    from {
        opacity: 0;
        filter: blur(10px);
        transform: translateY(20px);
    }

    to {
        opacity: 1;
        filter: blur(0);
        transform: translateY(0);
    }
}

@keyframes cahaya-hijau {
    from {
        transform: scale(1);
        opacity: 0.65;
    }

    to {
        transform: scale(1.15);
        opacity: 1;
    }
}

@media (max-width: 640px) {
    .hero-lapor {
        padding: 56px 20px 72px;
    }

    .hero-deskripsi {
        font-size: 15px;
    }
}
.hero-pratinjau {
    max-width: 660px;
    margin: 48px auto 0;
    padding: 24px;
    border: 1px solid #ffffff30;
    border-radius: 20px;
    background: #173323;
    box-shadow:
        0 24px 60px #00000040,
        0 0 80px #5ff96512;
    text-align: left;
    overflow-wrap: anywhere;
}

.pratinjau-kepala {
    display: flex;
    flex-wrap: wrap;
    align-items: center;
    justify-content: space-between;
    gap: 12px;
    border-bottom: 1px solid #ffffff20;
    padding-bottom: 16px;
    margin-bottom: 20px;
    font-size: 14px;
}

.pratinjau-kepala a {
    color: #8afa82;
    text-decoration: underline;
    text-underline-offset: 4px;
}

.pratinjau-status {
    display: inline-block;
    padding: 4px 12px;
    border-radius: 8px;
    font-size: 13px;
    font-weight: 650;
}

.hero-pratinjau h2 {
    margin-top: 14px;
    font-size: clamp(20px, 3vw, 26px);
    font-weight: 700;
    line-height: 1.3;
}

.pratinjau-lokasi {
    margin-top: 8px;
    color: #b8c6ba;
    font-size: 14px;
}

.pratinjau-deskripsi {
    margin-top: 16px;
    color: #e3eee4;
    white-space: pre-line;
    font-size: 15px;
}

@media (prefers-reduced-motion: no-preference) {
    .hero-pratinjau {
        animation:
            muncul 700ms 1900ms backwards,
            panel-melayang 6s 2600ms ease-in-out infinite;
    }
}

@keyframes panel-melayang {
    0%, 100% {
        transform: translateY(0);
    }

    50% {
        transform: translateY(-8px);
    }
}
.navigasi-utama {
    background: #0c160f;
    color: #ffffff;
    border-bottom: 1px solid #ffffff20;
}

.navigasi-utama .judul {
    font-family: "Segoe UI", sans-serif;
    letter-spacing: -0.5px;
}

.navigasi-utama nav a {
    color: #cad7cc;
}

.navigasi-utama nav a:hover,
.navigasi-utama nav a:focus-visible {
    color: #8afa82;
}
    </style>
</head>

<body id="beranda" class="min-h-screen bg-[#f7f4ed] text-[#132b1e]">
        <div class="intro-sampah" aria-hidden="true">
    <span class="intro-logo">LS</span>
    <span class="intro-nama">Lapor Sampah</span>
</div>
    @php
        $jumlahStatus = $laporans->countBy('status');

        $warnaStatus = [
            'Baru' => 'bg-amber-100 text-amber-800',
            'Ditangani' => 'bg-slate-200 text-slate-700',
            'Selesai' => 'bg-green-100 text-green-900',
        ];

        $statusBerikutnya = [
            'Baru' => 'Ditangani',
            'Ditangani' => 'Selesai',
        ];
    @endphp

    <header class="navigasi-utama">
        <div class="mx-auto flex max-w-7xl flex-wrap items-center justify-between gap-4 px-5 py-4 lg:px-8">
            <a href="#beranda" class="flex items-center gap-3">
                <span class="judul rounded-md bg-[#204b35] px-3 py-1 text-2xl font-bold text-white">
                    LS
                </span>

                <span class="judul text-2xl font-bold">
                    Lapor Sampah
                </span>
            </a>

            <nav aria-label="Navigasi utama" class="flex gap-6 text-sm sm:text-base">
                <a href="#beranda" class="font-semibold hover:underline">
                    Beranda
                </a>

                <a href="#daftar-laporan" class="hover:underline">
                    Daftar laporan
                </a>
            </nav>
        </div>
    </header>

    <main class="mx-auto max-w-7xl px-5 py-6 lg:px-8">
      <section class="hero-lapor" aria-labelledby="judul-utama">
    <div class="hero-isi">
        <h1 id="judul-utama">
            <span class="hero-kata" style="--urutan: 0">Lingkungan</span>
            <span class="hero-kata" style="--urutan: 1">bersih</span>
            <br>
            <span class="hero-kata" style="--urutan: 2">dimulai</span>
            <span class="hero-kata" style="--urutan: 3">dari</span>
            <span class="hero-kata hero-hijau" style="--urutan: 4">laporanmu.</span>
        </h1>

        <p class="hero-deskripsi">
            Temukan sampah yang menumpuk?
            Laporkan lokasinya dan pantau penanganannya
            sampai lingkungan kembali bersih.
        </p>

        <div class="hero-aksi">
           <a href="{{ route('laporan.create') }}" class="tombol hero-tombol-utama">
                Buat laporan
                <span aria-hidden="true">&rarr;</span>
            </a>

            <a href="#daftar-laporan" class="tombol hero-tombol-kedua">
                Lihat laporan
            </a>
        </div>
    </div>
    <div class="hero-pratinjau">
    <div class="pratinjau-kepala">
        <span>Laporan terbaru</span>
        <a href="#daftar-laporan">Lihat semua &rarr;</a>
    </div>

    @php
        $laporanTerbaru = $laporans->first();
    @endphp

    @if ($laporanTerbaru)
        <span class="pratinjau-status {{ $warnaStatus[$laporanTerbaru->status] ?? '' }}">
            {{ $laporanTerbaru->status }}
        </span>

        <h2>{{ $laporanTerbaru->judul }}</h2>

        <p class="pratinjau-lokasi">
            {{ $laporanTerbaru->lokasi }}
        </p>

        <p class="pratinjau-deskripsi">{{ $laporanTerbaru->deskripsi }}</p>
    @else
        <h2>Mulai dari lingkungan sekitarmu.</h2>
        <p class="pratinjau-lokasi">
            Laporan pertama yang kamu kirim akan tampil di sini.
        </p>
    @endif
</div>
</section>

        <dl aria-label="Jumlah laporan berdasarkan status"
            class="my-7 grid grid-cols-3 overflow-hidden rounded-xl border border-stone-300">
            <div class="muncul kartu-baru flex flex-col items-center gap-2 p-4 sm:flex-row sm:justify-between">
                <dt class="flex items-center gap-2 text-sm font-semibold sm:text-lg">
                    <span class="h-3 w-3 rounded-full bg-amber-500" aria-hidden="true"></span>
                    Baru
                </dt>
                <dd class="judul text-2xl font-bold">
                    {{ $jumlahStatus->get('Baru', 0) }}
                </dd>
            </div>

            <div class="muncul kartu-ditangani flex flex-col items-center gap-2 border-x border-stone-300 p-4 sm:flex-row sm:justify-between">
                <dt class="flex items-center gap-2 text-sm font-semibold sm:text-lg">
                    <span class="h-3 w-3 rounded-full bg-slate-400" aria-hidden="true"></span>
                    Ditangani
                </dt>
                <dd class="judul text-2xl font-bold">
                    {{ $jumlahStatus->get('Ditangani', 0) }}
                </dd>
            </div>

            <div class="muncul kartu-selesai flex flex-col items-center gap-2 p-4 sm:flex-row sm:justify-between">
                <dt class="flex items-center gap-2 text-sm font-semibold sm:text-lg">
                    <span class="h-3 w-3 rounded-full bg-green-700" aria-hidden="true"></span>
                    Selesai
                </dt>
                <dd class="judul text-2xl font-bold">
                    {{ $jumlahStatus->get('Selesai', 0) }}
                </dd>
            </div>
        </dl>

        @if (session('success'))
            <p role="status" class="muncul mb-5 rounded-lg bg-green-100 p-4 text-green-900">
                {{ session('success') }}
            </p>
        @endif

        @if ($errors->any())
            <div role="alert" class="mb-5 rounded-lg bg-red-50 p-4 text-red-800">
                <p class="font-semibold">Periksa kembali isian laporan.</p>

                <ul class="mt-2 list-inside list-disc">
                    @foreach ($errors->all() as $pesan)
                        <li>{{ $pesan }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <div class="grid items-start gap-5 lg:grid-cols-7">
            <section id="daftar-laporan"
                     tabindex="-1"
                     aria-labelledby="judul-daftar"
                     class="muncul panel min-w-0 rounded-2xl border border-stone-300 bg-white p-5 lg:col-span-4 lg:p-6">
                <div class="mb-5 flex flex-wrap items-center justify-between gap-2">
                    <h2 id="judul-daftar" class="judul text-3xl font-bold">
                        Daftar laporan
                    </h2>

                    <span class="text-sm text-stone-600">
                        {{ $laporans->count() }} laporan
                    </span>
                </div>

                @forelse ($laporans as $laporan)
                    <article class="border-t border-stone-200 py-5">
                        <div class="flex flex-col justify-between gap-4 sm:flex-row">
                            <div class="min-w-0 break-words">
                                <h3 class="text-lg font-bold">
                                    {{ $laporan->judul }}
                                </h3>

                                <p class="mt-1 text-sm text-stone-600">
                                    {{ $laporan->lokasi }}
                                </p>

                                <p class="mt-2 text-sm whitespace-pre-line text-stone-700">{{ $laporan->deskripsi }}</p>
                            </div>

                            <div class="flex shrink-0 items-start gap-4">
                                <span class="rounded-lg px-3 py-1 text-sm font-semibold {{ $warnaStatus[$laporan->status] ?? 'bg-stone-100 text-stone-700' }}">
                                    {{ $laporan->status }}
                                </span>

                                @if (isset($statusBerikutnya[$laporan->status]))
                                    <form method="POST"
                                          action="{{ route('laporan.update-status', $laporan) }}">
                                        @csrf
                                        @method('PATCH')

                                        <input type="hidden"
                                               name="status"
                                               value="{{ $statusBerikutnya[$laporan->status] }}">

                                        <button type="submit"
                                                class="tombol py-1 text-sm underline underline-offset-4"
                                                aria-label="Ubah status {{ $laporan->judul }} menjadi {{ $statusBerikutnya[$laporan->status] }}"
                                                title="Tandai {{ $statusBerikutnya[$laporan->status] }}">
                                            Ubah
                                        </button>
                                    </form>
                                @endif
                            </div>
                        </div>
                    </article>
                @empty
                    <p class="border-t border-stone-200 py-6 text-stone-600">
                        Belum ada laporan. Isi formulir untuk membuat laporan pertama.
                    </p>
                @endforelse
            </section>

            <section id="form-laporan"
                     tabindex="-1"
                     aria-labelledby="judul-form"
                     class="muncul panel rounded-2xl border border-stone-300 bg-white p-5 lg:col-span-3 lg:p-6">
                <h2 id="judul-form" class="judul mb-5 text-3xl font-bold">
                    Tambah laporan
                </h2>

                <form method="POST"
                      action="{{ route('laporan.store') }}"
                      class="space-y-4">
                    @csrf

                    <div>
                        <label for="judul" class="mb-1 block text-sm font-semibold">
                            Judul laporan
                        </label>

                        <input id="judul"
                               name="judul"
                               type="text"
                               value="{{ old('judul') }}"
                               required
                               maxlength="255"
                               placeholder="Contoh: Sampah di balai banjar"
                               class="w-full rounded-lg border border-stone-300 px-3 py-2">
                    </div>

                    <div>
                        <label for="lokasi" class="mb-1 block text-sm font-semibold">
                            Lokasi
                        </label>

                        <input id="lokasi"
                               name="lokasi"
                               type="text"
                               value="{{ old('lokasi') }}"
                               required
                               maxlength="255"
                               placeholder="Contoh: Jl. Raya Abian, Desa Kesiman"
                               class="w-full rounded-lg border border-stone-300 px-3 py-2">
                    </div>

                    <div>
                        <label for="deskripsi" class="mb-1 block text-sm font-semibold">
                            Keterangan
                        </label>

                        <textarea id="deskripsi"
                                  name="deskripsi"
                                  rows="4"
                                  required
                                  placeholder="Jelaskan kondisi sampah di lokasi"
                                  class="block w-full resize-y rounded-lg border border-stone-300 px-3 py-2">{{ old('deskripsi') }}</textarea>
                    </div>

                    <button type="submit"
                            class="tombol w-full rounded-lg bg-[#204b35] px-5 py-3 font-semibold text-white hover:bg-[#153824]">
                        Kirim laporan
                    </button>
                </form>
            </section>
        </div>
    </main>
</body>
</html>