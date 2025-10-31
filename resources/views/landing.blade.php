<?php

$promos = \App\Models\Promo::query()->where('show_on_landing', true)->where('is_active', true)->where(fn($q) => $q->whereNull('starts_at')->orWhere('starts_at', '<=', now()))->where(fn($q) => $q->whereNull('ends_at')->orWhere('ends_at', '>=', now()))->orderByDesc('priority')->get();

?>

<!doctype html>
<html lang="id">

<head>
    <meta charset="utf-8">
    <title>Food Fafa — Elegan • Modern • Premium</title>
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    @vite(['resources/js/app.js'])
    <meta name="description"
        content="Food Fafa — pengalaman bersantap premium. Reservasi meja, promo aktif, dan informasi lengkap.">
    <link rel="icon" type="image/png" href="{{ asset('assets/FoodFafa.png') }}" />

    <style>
        :root {
            --brand-dark: #1D2225;
            --brand-yellow: #ECC000;
            --brand-orange: #E06234;
            --brand-yellow-50: #FFF4C2;
            /* tint lembut */
            --brand-orange-50: #FFDCCF;
            /* tint lembut */
        }

        .tilt {
            transform-style: preserve-3d;
            will-change: transform;
            transition: transform .25s ease, box-shadow .25s ease
        }

        .tilt:hover {
            box-shadow: 0 18px 55px rgba(0, 0, 0, .12)
        }

        .tilt .tilt-child {
            transform: translateZ(35px)
        }

        .glass {
            background: rgba(255, 255, 255, .72);
            backdrop-filter: blur(10px)
        }

        .skeleton {
            background: linear-gradient(90deg, #f2f4f7 25%, #e9edf3 37%, #f2f4f7 63%);
            background-size: 400% 100%;
            animation: shimmer 1.4s ease infinite
        }

        @keyframes shimmer {
            0% {
                background-position: 100% 0
            }

            100% {
                background-position: -100% 0
            }
        }

        html {
            scroll-behavior: smooth
        }

        /* Modal */
        .modal-backdrop {
            position: fixed;
            inset: 0;
            background: rgba(29, 34, 37, .6);
            opacity: 0;
            pointer-events: none;
            transition: opacity .25s ease
        }

        .modal {
            position: fixed;
            inset: 0;
            display: grid;
            place-items: center;
            opacity: 0;
            pointer-events: none;
            transition: opacity .25s ease
        }

        .modal.open,
        .modal-backdrop.open {
            opacity: 1;
            pointer-events: auto
        }

        .modal-card {
            transform: translateY(10px) scale(.98);
            transition: transform .25s ease, opacity .25s ease
        }

        .modal.open .modal-card {
            transform: none;
            opacity: 1
        }
    </style>
</head>
@php
    $placeholder = asset('assets/placeholder-menu.jpg');

    // HERO images (sesuai permintaan)
    $heroLarge = asset('assets/landing/restaurant-interior.jpg');
    $heroLeft = asset('assets/landing/nasi-lemak.jpg');
    $heroRight = asset('assets/landing/ayam-goreng.jpg');
    $heroBottom = asset('assets/landing/restaurant-interior-2.jpg');

    // Logo metode pembayaran
    $paymentFiles = [];
    $paymentDir = public_path('assets/payments');
    if (is_dir($paymentDir)) {
        foreach (scandir($paymentDir) as $f) {
            if (preg_match('/\.(png|jpg|jpeg|webp|svg)$/i', $f)) {
                $paymentFiles[] = asset('assets/payments/' . $f);
            }
        }
    }

    // Pilihan menu dari DB
    $pilihanMenus = \App\Models\Menu::select('id', 'name', 'price', 'photo_path')->latest()->limit(8)->get();
@endphp

<body class="min-h-screen font-sans text-slate-800 bg-gradient-to-br from-white to-slate-50 antialiased">

    {{-- ======================== NAVBAR ======================== --}}
    <nav id="navbar" class="sticky top-0 z-50 transition-all">
        <div class="max-w-7xl mx-auto px-4">
            <div
                class="glass rounded-2xl mt-3 px-4 py-3 border border-slate-200 shadow-soft flex items-center justify-between">
                <a href="#top" class="flex items-center gap-3">
                    <img src="{{ asset('assets/FoodFafa.png') }}" alt="Logo Food Fafa"
                        class="h-10 w-10 rounded-xl object-contain ring-1 ring-slate-200"
                        onerror="this.onerror=null;this.src='{{ $placeholder }}'">
                    <div class="leading-tight">
                        <div class="text-lg font-semibold tracking-tight">Food Fafa</div>
                        <div class="text-[11px] text-slate-500">Elegan • Modern • Premium</div>
                    </div>
                </a>

                <div class="hidden md:flex items-center gap-6 text-sm">
                    <a href="#about" class="hover:text-[var(--brand-orange)]">Tentang</a>
                    <a href="#kategori" class="hover:text-[var(--brand-orange)]">Kategori</a>
                    <a href="#pilihan-menu" class="hover:text-[var(--brand-orange)]">Pilihan Menu</a>
                    <a href="#menu" class="hover:text-[var(--brand-orange)]">Menu Populer</a>
                    <a href="#kontak" class="hover:text-[var(--brand-orange)]">Kontak</a>
                </div>

                <div class="flex items-center gap-3">
                    <div class="hidden sm:flex items-center gap-2 text-xs text-slate-600">
                        <span id="storeBadge"
                            class="inline-flex items-center gap-1 px-2 py-1 rounded-full border border-slate-200">
                            <i class="fa-solid fa-store"></i> <span id="storeBadgeText">Status</span>
                        </span>
                        <span class="inline-flex items-center gap-1 px-2 py-1 rounded-full border border-slate-200">
                            <i class="fa-regular fa-clock"></i> <span id="clock">--:--:--</span>
                        </span>
                    </div>

                    <a href="{{ route('login') }}"
                        class="inline-flex items-center gap-2 rounded-xl px-4 py-2 border border-slate-300 hover:border-[var(--brand-orange)] hover:text-[var(--brand-orange)] transition">
                        <i class="fa-solid fa-right-to-bracket"></i> Login
                    </a>
                    <button id="btnOpenModal"
                        class="inline-flex items-center gap-2 rounded-xl px-4 py-2 bg-[var(--brand-yellow)] text-[var(--brand-dark)] hover:shadow-lg hover:scale-[1.01] transition">
                        <i class="fa-solid fa-calendar-check"></i> Reservasi
                    </button>
                </div>
            </div>
        </div>
    </nav>

    {{-- ======================== PROMO BANNER ======================== --}}
    <section id="promo" class="mt-3">
        <div class="max-w-7xl mx-auto px-4">
            <div id="promoContainer" class="hidden overflow-hidden rounded-xl border border-slate-200 shadow-soft">
            </div>
        </div>
    </section>

    {{-- ======================== HERO ======================== --}}
    <header id="top" class="relative mt-6">
        <div
            class="absolute inset-0 -z-10 pointer-events-none bg-[radial-gradient(600px_200px_at_20%_20%,rgba(236,192,0,0.18),transparent),radial-gradient(600px_200px_at_80%_10%,rgba(224,98,52,0.15),transparent)]">
        </div>

        <div class="max-w-7xl mx-auto px-4 grid md:grid-cols-2 gap-8">
            <div class="flex flex-col justify-center">
                <span
                    class="inline-flex items-center gap-2 px-3 py-1 rounded-full bg-[var(--brand-yellow-50)] text-[var(--brand-dark)] text-xs font-medium w-max ring-1 ring-[rgba(236,192,0,.35)]">
                    <i class="fa-solid fa-sparkles"></i> Pengalaman Bersantap Premium
                </span>
                <h1 class="mt-4 text-4xl md:text-5xl font-heading font-semibold leading-tight">
                    Lezatnya <span class="text-[var(--brand-orange)]">cita rasa</span> disajikan dengan tampilan
                    <span class="text-[var(--brand-yellow)]">modern & elegan</span>
                </h1>
                <p class="mt-4 text-slate-600">
                    Food Fafa menghadirkan perpaduan rasa autentik dengan presentasi kelas atas. Semua dikerjakan dengan
                    bahan pilihan dan layanan cepat.
                </p>
                <div class="mt-6 flex gap-3">
                    <a href="#menu"
                        class="inline-flex items-center gap-2 rounded-xl px-5 py-2.5 bg-[var(--brand-yellow)] text-[var(--brand-dark)] hover:shadow-lg hover:scale-[1.01] transition">
                        <i class="fa-solid fa-utensils"></i> Lihat Menu
                    </a>
                    <a href="#testimoni"
                        class="inline-flex items-center gap-2 rounded-xl px-5 py-2.5 border border-slate-300 hover:border-[var(--brand-orange)] hover:text-[var(--brand-orange)] transition">
                        <i class="fa-solid fa-star text-[var(--brand-yellow)]"></i> Testimoni
                    </a>
                </div>

                <div class="mt-8 grid grid-cols-3 gap-4">
                    <div class="glass px-4 py-3 rounded-2xl border border-slate-200 text-center">
                        <div class="text-2xl font-semibold">4.9<span class="text-[var(--brand-yellow)]">*</span></div>
                        <div class="text-xs text-slate-500">Rating</div>
                    </div>
                    <div class="glass px-4 py-3 rounded-2xl border border-slate-200 text-center">
                        <div class="text-2xl font-semibold">120+</div>
                        <div class="text-xs text-slate-500">Pilihan Menu</div>
                    </div>
                    <div class="glass px-4 py-3 rounded-2xl border border-slate-200 text-center">
                        <div class="text-2xl font-semibold">10–22</div>
                        <div class="text-xs text-slate-500">Jam Buka</div>
                    </div>
                </div>
            </div>

            {{-- Kolase gambar --}}
            <div class="grid grid-rows-8 gap-3 tilt" id="heroGallery" style="perspective: 1000px;">
                <div class="row-span-4 rounded-3xl overflow-hidden shadow-soft ring-1 ring-slate-200 tilt-child">
                    <img src="{{ $heroLarge }}" alt="Restaurant Interior" class="w-full h-full object-cover"
                        onerror="this.onerror=null;this.src='{{ $placeholder }}'">
                </div>
                <div class="row-span-2 grid grid-cols-2 gap-3">
                    <div class="rounded-3xl overflow-hidden shadow-soft ring-1 ring-slate-200 tilt-child">
                        <img src="{{ $heroLeft }}" alt="Nasi Lemak" class="w-full h-40 md:h-44 object-cover"
                            onerror="this.onerror=null;this.src='{{ $placeholder }}'">
                    </div>
                    <div class="rounded-3xl overflow-hidden shadow-soft ring-1 ring-slate-200 tilt-child">
                        <img src="{{ $heroRight }}" alt="Ayam Goreng" class="w-full h-40 md:h-44 object-cover"
                            onerror="this.onerror=null;this.src='{{ $placeholder }}'">
                    </div>
                </div>
                <div class="row-span-2 rounded-3xl overflow-hidden shadow-soft ring-1 ring-slate-200 tilt-child">
                    <img src="{{ $heroBottom }}" alt="Restaurant Interior 2"
                        class="w-full h-40 md:h-48 object-cover"
                        onerror="this.onerror=null;this.src='{{ $placeholder }}'">
                </div>
            </div>
        </div>
    </header>

    {{-- ======================== TENTANG ======================== --}}
    <section id="about" class="mt-12">
        <div class="max-w-7xl mx-auto px-4 grid md:grid-cols-2 gap-8 items-center">
            <div>
                <h2 class="text-2xl md:text-3xl font-heading font-semibold">Tentang Food Fafa</h2>
                <p class="mt-3 text-slate-600">Di Food Fafa, kami percaya hidangan terbaik lahir dari bahan segar,
                    teknik tepat, dan niat menyenangkan pelanggan.
                    Tim kami menghadirkan sajian yang memanjakan lidah sekaligus memikat mata.</p>
                <p class="mt-3 text-slate-600">Restoran ini dirancang modern dengan alur layanan cepat. Mulai dari
                    pemesanan, penyajian, hingga pembayaran—semuanya lancar.</p>
                <div class="mt-6 grid sm:grid-cols-3 gap-4">
                    <div class="glass p-4 rounded-2xl border border-slate-200 text-center tilt">
                        <div
                            class="h-10 w-10 grid place-items-center rounded-xl bg-[var(--brand-orange-50)] text-[var(--brand-orange)] mx-auto mb-2">
                            <i class="fa-solid fa-gem"></i>
                        </div>
                        <div class="font-semibold">Premium Ingredient</div>
                    </div>
                    <div class="glass p-4 rounded-2xl border border-slate-200 text-center tilt">
                        <div
                            class="h-10 w-10 grid place-items-center rounded-xl bg-[var(--brand-yellow-50)] text-[var(--brand-yellow)] mx-auto mb-2">
                            <i class="fa-solid fa-bolt"></i>
                        </div>
                        <div class="font-semibold">Cepat & Fresh</div>
                    </div>
                    <div class="glass p-4 rounded-2xl border border-slate-200 text-center tilt">
                        <div
                            class="h-10 w-10 grid place-items-center rounded-xl bg-[var(--brand-dark)] text-white mx-auto mb-2">
                            <i class="fa-solid fa-shield-halved"></i>
                        </div>
                        <div class="font-semibold">Higienis & Aman</div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    {{-- ======================== KATEGORI ======================== --}}
    <section id="kategori" class="mt-12">
        <div class="max-w-7xl mx-auto px-4">
            <div class="flex items-end justify-between mb-4">
                <h2 class="text-2xl font-heading font-semibold">Kategori</h2>
                <div class="text-sm text-slate-500">Klik untuk memfilter menu populer</div>
            </div>

            <div class="grid md:grid-cols-3 gap-5">
                {{-- Makanan (pindah ke posisi pertama, tidak full span) --}}
                <button data-cat="makanan"
                    class="tilt group p-5 rounded-2xl border border-slate-200 shadow-soft text-left hover:shadow-lg transition">
                    <div class="flex items-center gap-3 tilt-child">
                        <div class="h-12 w-12 grid place-items-center rounded-2xl bg-[var(--brand-dark)] text-white">
                            <i class="fa-solid fa-bowl-food text-lg"></i>
                        </div>
                        <div>
                            <div class="font-semibold">Makanan</div>
                            <div class="text-sm text-slate-500">Lauk, mie, pasta</div>
                        </div>
                    </div>
                </button>

                {{-- Dessert --}}
                <button data-cat="dessert"
                    class="tilt group p-5 rounded-2xl border border-slate-200 shadow-soft text-left hover:shadow-lg transition">
                    <div class="flex items-center gap-3 tilt-child">
                        <div
                            class="h-12 w-12 grid place-items-center rounded-2xl bg-[var(--brand-orange-50)] text-[var(--brand-orange)]">
                            <i class="fa-solid fa-ice-cream text-lg"></i>
                        </div>
                        <div>
                            <div class="font-semibold">Dessert</div>
                            <div class="text-sm text-slate-500">Manis & lembut</div>
                        </div>
                    </div>
                </button>

                {{-- Minuman --}}
                <button data-cat="minuman"
                    class="tilt group p-5 rounded-2xl border border-slate-200 shadow-soft text-left hover:shadow-lg transition">
                    <div class="flex items-center gap-3 tilt-child">
                        <div
                            class="h-12 w-12 grid place-items-center rounded-2xl bg-[var(--brand-yellow-50)] text-[var(--brand-yellow)]">
                            <i class="fa-solid fa-mug-hot text-lg"></i>
                        </div>
                        <div>
                            <div class="font-semibold">Minuman</div>
                            <div class="text-sm text-slate-500">Segar & hangat</div>
                        </div>
                    </div>
                </button>

                {{-- Semua (dipindah ke bawah & dibuat full width) --}}
                <button data-cat="semua"
                    class="tilt group p-5 rounded-2xl border border-slate-200 shadow-soft text-left hover:shadow-lg transition md:col-span-3">
                    <div class="flex items-center gap-3 tilt-child">
                        <div
                            class="h-12 w-12 grid place-items-center rounded-2xl bg-slate-100 text-[var(--brand-dark)]">
                            <i class="fa-solid fa-layer-group text-lg"></i>
                        </div>
                        <div>
                            <div class="font-semibold">Semua</div>
                            <div class="text-sm text-slate-500">Tampilkan semua</div>
                        </div>
                    </div>
                </button>
            </div>
        </div>
    </section>


    {{-- ======================== PILIHAN MENU ======================== --}}
    <section id="pilihan-menu" class="mt-12">
        <div class="max-w-7xl mx-auto px-4">
            <div class="flex items-end justify-between mb-4">
                <h2 class="text-2xl font-heading font-semibold">Pilihan Menu</h2>
                <div class="text-sm text-slate-500">Diambil langsung dari daftar menu</div>
            </div>
            <div class="grid sm:grid-cols-2 lg:grid-cols-4 gap-6">
                @foreach ($pilihanMenus as $m)
                    <div class="rounded-2xl overflow-hidden border border-slate-200 shadow-soft tilt">
                        <div class="aspect-[4/3] overflow-hidden">
                            <img loading="lazy"
                                src="{{ $m->photo_path ? asset('storage/' . $m->photo_path) : $placeholder }}"
                                alt="{{ $m->name }}"
                                class="w-full h-full object-cover transition-transform duration-500 hover:scale-[1.05]"
                                onerror="this.onerror=null;this.src='{{ $placeholder }}'">
                        </div>
                        <div class="p-4">
                            <div class="flex items-center justify-between">
                                <h3 class="font-semibold">{{ $m->name }}</h3>
                                <span class="text-[var(--brand-orange)] font-medium">Rp
                                    {{ number_format($m->price, 0, ',', '.') }}</span>
                            </div>
                            <button
                                class="mt-3 inline-flex items-center gap-2 px-3 py-1.5 rounded-xl border border-slate-300 hover:border-[var(--brand-orange)] hover:text-[var(--brand-orange)] transition"
                                onclick="Swal.fire('Info','Silakan login untuk memesan.','info')">
                                <i class="fa-solid fa-cart-plus"></i> Pesan
                            </button>
                        </div>
                    </div>
                @endforeach
            </div>
        </div>
    </section>

    {{-- ======================== MENU POPULER ======================== --}}
    <section id="menu" class="mt-12">
        <div class="max-w-7xl mx-auto px-4">
            <div class="flex items-end justify-between mb-4">
                <h2 class="text-2xl font-heading font-semibold">Menu Populer</h2>
                <div class="text-sm text-slate-500">Terlaris 30 hari terakhir</div>
            </div>
            <div class="flex flex-wrap items-center gap-2 mb-4">
                <button data-filter="semua"
                    class="px-3 py-1.5 rounded-full border border-slate-300 text-sm hover:border-[var(--brand-orange)] hover:text-[var(--brand-orange)]">Semua</button>
                <button data-filter="dessert"
                    class="px-3 py-1.5 rounded-full border border-slate-300 text-sm hover:border-[var(--brand-orange)] hover:text-[var(--brand-orange)]">Dessert</button>
                <button data-filter="minuman"
                    class="px-3 py-1.5 rounded-full border border-slate-300 text-sm hover:border-[var(--brand-orange)] hover:text-[var(--brand-orange)]">Minuman</button>
                <button data-filter="makanan"
                    class="px-3 py-1.5 rounded-full border border-slate-300 text-sm hover:border-[var(--brand-orange)] hover:text-[var(--brand-orange)]">Makanan</button>
            </div>

            <div id="menuGrid" class="grid sm:grid-cols-2 lg:grid-cols-3 gap-6">
                @for ($i = 0; $i < 6; $i++)
                    <div class="rounded-2xl overflow-hidden border border-slate-200 shadow-soft">
                        <div class="aspect-[4/3] skeleton"></div>
                        <div class="p-4">
                            <div class="h-5 w-2/3 skeleton rounded"></div>
                            <div class="mt-2 h-4 w-1/3 skeleton rounded"></div>
                            <div class="mt-4 h-9 w-full skeleton rounded"></div>
                        </div>
                    </div>
                @endfor
            </div>
        </div>
    </section>

    {{-- ======================== METODE PEMBAYARAN ======================== --}}
    <section class="mt-12">
        <div class="max-w-7xl mx-auto px-4">
            <div class="glass p-6 rounded-2xl border border-slate-200">
                <div class="flex items-center justify-between gap-4 mb-3">
                    <div class="text-lg font-semibold">Metode Pembayaran</div>
                    <div class="text-xs text-slate-500">Pembayaran cepat & aman. Struk PDF tersedia.</div>
                </div>

                <figure class="overflow-hidden rounded-2xl border border-slate-200 bg-white/90 p-3">
                    <img src="{{ asset('assets/method/Method.png') }}"
                        alt="Metode pembayaran: QRIS, GoPay, OVO, DANA, BCA, BRI, Mandiri, Cash, GoFood, GrabFood"
                        class="w-full h-auto object-contain max-h-28 md:max-h-32" loading="lazy" decoding="async"
                        onerror="this.replaceWith(Object.assign(document.createElement('div'),{className:'h-28 grid place-items-center text-sm text-slate-500',textContent:'Banner metode pembayaran'}));">
                </figure>
            </div>
        </div>
    </section>

    {{-- ======================== TESTIMONI ======================== --}}
    <section id="testimoni" class="mt-12">
        <div class="max-w-7xl mx-auto px-4">
            <h2 class="text-2xl font-heading font-semibold mb-4">Apa kata pelanggan</h2>
            <div class="grid md:grid-cols-3 gap-6">
                @foreach ([['“Rasa istimewa, presentasi mewah. Pasti balik lagi!”', 'Aulia — Jakarta'], ['“Pesan online gampang, struk PDF rapi. Pelayanan cepat.”', 'Bima — Bandung'], ['“Ambience modern, dessert-nya favorit keluarga kami.”', 'Clara — Surabaya']] as $t)
                    <div class="p-6 rounded-2xl border border-slate-200 shadow-soft tilt">
                        <i class="fa-solid fa-quote-left text-[var(--brand-orange)]"></i>
                        <p class="mt-3">{{ $t[0] }}</p>
                        <div class="mt-4 text-sm text-slate-500">{{ $t[1] }}</div>
                    </div>
                @endforeach
            </div>
        </div>
    </section>

    {{-- ======================== CTA RESERVASI ======================== --}}
    <section class="mt-12">
        <div class="max-w-7xl mx-auto px-4">
            <div class="relative overflow-hidden p-6 md:p-8 rounded-3xl border border-slate-200 shadow-soft">
                <div
                    class="absolute inset-0 pointer-events-none bg-[radial-gradient(400px_120px_at_20%_50%,rgba(236,192,0,0.15),transparent),radial-gradient(400px_120px_at_80%_50%,rgba(224,98,52,0.12),transparent)]">
                </div>
                <div class="relative flex flex-col md:flex-row items-center justify-between gap-4">
                    <div>
                        <h3 class="text-xl md:text-2xl font-heading font-semibold">Ingin reservasi meja?</h3>
                        <p class="text-slate-600 mt-1">Isi data reservasimu. Kami akan mengonfirmasi.</p>
                    </div>
                    <button id="btnOpenModal2"
                        class="inline-flex items-center gap-2 rounded-xl px-5 py-2.5 bg-[var(--brand-yellow)] text-[var(--brand-dark)] hover:shadow-lg hover:scale-[1.01] transition">
                        <i class="fa-solid fa-calendar-check"></i> Reservasi Sekarang
                    </button>
                </div>
            </div>
        </div>
    </section>

    {{-- ======================== LOKASI & KONTAK ======================== --}}
    <section id="kontak" class="mt-12 mb-8">
        <div class="max-w-7xl mx-auto px-4 grid md:grid-cols-2 gap-8 items-start">
            <div class="rounded-3xl overflow-hidden border border-slate-200 shadow-soft">
                <iframe
                    src="https://www.google.com/maps/embed?pb=!1m18!1m12!1m3!1d3967.1887129613365!2d106.77181727355247!3d-6.105272659877255!2m3!1f0!2f0!3f0!3m2!1i1024!2i768!4f13.1!3m3!1m2!1s0x2e6a1de9b299d60d%3A0xf864de7f587b69d!2sResto%20Apung%20Muara%20Angke!5e0!3m2!1sid!2sid!4v1759493681322!5m2!1sid!2sid"
                    width="100%" height="350" style="border:0;" allowfullscreen="" loading="lazy"
                    referrerpolicy="no-referrer-when-downgrade">
                </iframe>
            </div>
            <div>
                <h2 class="text-2xl font-heading font-semibold">Lokasi & Jam Operasional</h2>
                <ul class="mt-4 space-y-3 text-slate-700">
                    <li class="flex items-start gap-3"><i
                            class="fa-solid fa-location-dot text-[var(--brand-orange)] mt-0.5"></i>
                        <span>{{ config('store.address', env('APP_ADDRESS', 'Jl. Blok A No.123, Jakarta')) }}</span>
                    </li>
                    <li class="flex items-start gap-3"><i
                            class="fa-solid fa-phone text-[var(--brand-orange)] mt-0.5"></i>
                        <span>{{ config('store.phone', env('APP_PHONE', '0812-3456-7890')) }}</span>
                    </li>
                    <li class="flex items-start gap-3"><i
                            class="fa-regular fa-clock text-[var(--brand-orange)] mt-0.5"></i>
                        <span>Jam buka default:
                            {{ optional(\App\Models\StoreSetting::current())->open_time ?? '10:00' }} –
                            {{ optional(\App\Models\StoreSetting::current())->close_time ?? '22:00' }} WIB</span>
                    </li>
                </ul>
                <div class="mt-5 flex flex-wrap items-center gap-3">
                    @php
                        $wa = preg_replace('/\D+/', '', config('store.phone', env('APP_PHONE', '081234567890')));
                        if (str_starts_with($wa, '0')) {
                            $wa = '62' . substr($wa, 1);
                        }
                    @endphp
                    <a href="https://wa.me/{{ $wa }}" target="_blank"
                        class="inline-flex items-center gap-2 rounded-xl px-4 py-2 border border-slate-300 hover:border-[var(--brand-orange)] hover:text-[var(--brand-orange)] transition"><i
                            class="fa-brands fa-whatsapp"></i> WhatsApp</a>
                    <a href="{{ route('login') }}"
                        class="inline-flex items-center gap-2 rounded-xl px-4 py-2 border border-slate-300 hover:border-[var(--brand-orange)] hover:text-[var(--brand-orange)] transition"><i
                            class="fa-solid fa-right-to-bracket"></i> Login</a>
                </div>
            </div>
        </div>
    </section>

    {{-- ======================== FOOTER ======================== --}}
    <footer class="border-t border-slate-200">
        <div class="max-w-7xl mx-auto px-4 py-10 grid md:grid-cols-4 gap-8">
            <div>
                <div class="flex items-center gap-2">
                    <img src="{{ asset('assets/FoodFafa.png') }}" alt="Food Fafa"
                        class="h-8 w-8 rounded-lg ring-1 ring-slate-200"
                        onerror="this.onerror=null;this.src='{{ $placeholder }}'">
                    <span class="font-semibold">Food Fafa</span>
                </div>
                <p class="mt-3 text-sm text-slate-600">Restoran modern dengan cita rasa mewah dan pengalaman bersantap
                    berkelas.</p>
            </div>
            <div>
                <div class="font-semibold">Navigasi</div>
                <ul class="mt-3 space-y-2 text-sm">
                    <li><a href="#about" class="hover:text-[var(--brand-orange)]">Tentang</a></li>
                    <li><a href="#kategori" class="hover:text-[var(--brand-orange)]">Kategori</a></li>
                    <li><a href="#pilihan-menu" class="hover:text-[var(--brand-orange)]">Pilihan Menu</a></li>
                    <li><a href="#menu" class="hover:text-[var(--brand-orange)]">Menu Populer</a></li>
                    <li><a href="#testimoni" class="hover:text-[var(--brand-orange)]">Testimoni</a></li>
                    <li><a href="#kontak" class="hover:text-[var(--brand-orange)]">Kontak</a></li>
                </ul>
            </div>
            <div>
                <div class="font-semibold">Bantuan</div>
                <ul class="mt-3 space-y-2 text-sm">
                    <li><span class="text-slate-600">FAQ</span></li>
                    <li><span class="text-slate-600">Kebijakan Pembatalan</span></li>
                    <li><span class="text-slate-600">Ketentuan Layanan</span></li>
                    <li><span class="text-slate-600">Privasi</span></li>
                </ul>
            </div>
            <div>
                <div class="font-semibold">Kontak & Sosial</div>
                <ul class="mt-3 space-y-2 text-sm text-slate-600">
                    <li>{{ config('store.address', env('APP_ADDRESS', 'Jl. Blok A No.123, Jakarta')) }}</li>
                    <li>{{ config('store.phone', env('APP_PHONE', '0812-3456-7890')) }}</li>
                    <li>info@foodfafa.id</li>
                </ul>
                <div class="mt-3 flex items-center gap-3 text-slate-500">
                    <i class="fa-brands fa-instagram"></i>
                    <i class="fa-brands fa-facebook"></i>
                    <i class="fa-brands fa-x-twitter"></i>
                </div>
            </div>
        </div>
        <div class="py-4 text-center text-xs text-slate-500">© {{ date('Y') }} Food Fafa • Elegan • Modern •
            Premium</div>
    </footer>

    {{-- Floating WhatsApp --}}
    <a href="https://wa.me/{{ $wa }}" target="_blank"
        class="fixed right-4 bottom-4 h-12 w-12 rounded-full grid place-items-center bg-emerald-600 text-white shadow-lg hover:scale-105 transition"
        aria-label="WhatsApp">
        <i class="fa-brands fa-whatsapp text-xl"></i>
    </a>

    {{-- ======================== MODAL RESERVASI ======================== --}}
    <div id="modalBackdrop" class="modal-backdrop"></div>
    <div id="reservationModal" class="modal">
        <div class="modal-card w-[92%] max-w-xl bg-white rounded-2xl border border-slate-200 shadow-2xl p-5">
            <div class="flex items-center justify-between">
                <h3 class="text-xl font-semibold">Reservasi Meja</h3>
                <button id="btnCloseModal"
                    class="h-9 w-9 grid place-items-center rounded-lg border border-slate-300 hover:border-[var(--brand-orange)] hover:text-[var(--brand-orange)]">
                    <i class="fa-solid fa-xmark"></i>
                </button>
            </div>

            <form id="reservationForm" class="mt-4 space-y-3">
                <div class="grid md:grid-cols-2 gap-3">
                    <div>
                        <label class="block text-sm mb-1">Nama <span
                                class="text-[var(--brand-orange)]">*</span></label>
                        <input name="name" type="text" class="w-full rounded-xl border-slate-300"
                            placeholder="Nama lengkap" required>
                    </div>
                    <div>
                        <label class="block text-sm mb-1">Telepon</label>
                        <input name="phone" type="tel" class="w-full rounded-xl border-slate-300"
                            placeholder="08xxxxxxxxxx">
                    </div>
                </div>

                <div class="grid md:grid-cols-3 gap-3">
                    <div>
                        <label class="block text-sm mb-1">Tanggal <span
                                class="text-[var(--brand-orange)]">*</span></label>
                        <input name="slot_date" type="date" class="w-full rounded-xl border-slate-300" required>
                    </div>
                    <div>
                        <label class="block text-sm mb-1">Jam <span
                                class="text-[var(--brand-orange)]">*</span></label>
                        <input name="slot_time" type="time" class="w-full rounded-xl border-slate-300" required>
                    </div>
                    <div>
                        <label class="block text-sm mb-1">Jumlah Orang <span
                                class="text-[var(--brand-orange)]">*</span></label>
                        <input name="people" type="number" min="1" value="2"
                            class="w-full rounded-xl border-slate-300" required>
                    </div>
                </div>

                <div>
                    <label class="block text-sm mb-1">Catatan</label>
                    <textarea name="note" rows="3" class="w-full rounded-xl border-slate-300"
                        placeholder="Prefer non-smoking / dekat jendela"></textarea>
                </div>

                <div class="flex items-center justify-end gap-3 pt-2">
                    <button type="button" id="btnCloseModal2"
                        class="px-4 py-2 rounded-xl border border-slate-300 hover:border-slate-400">Batal</button>
                    <button id="btnSubmitRsv" type="submit"
                        class="px-4 py-2 rounded-xl bg-[var(--brand-yellow)] text-[var(--brand-dark)] hover:shadow-lg">Kirim</button>
                </div>
                <div id="rsvErrors" class="hidden text-sm text-[var(--brand-orange)]"></div>
            </form>
        </div>
    </div>

    {{-- ======================== SCRIPTS ======================== --}}
    <script>
        const placeholder = '{{ $placeholder }}';

        // Jam realtime
        (function() {
            const el = document.getElementById('clock');
            const fmtD = new Intl.DateTimeFormat('id-ID', {
                weekday: 'long',
                day: '2-digit',
                month: 'short',
                year: 'numeric',
                timeZone: 'Asia/Jakarta'
            });
            const fmtT = new Intl.DateTimeFormat('id-ID', {
                hour: '2-digit',
                minute: '2-digit',
                second: '2-digit',
                hour12: false,
                timeZone: 'Asia/Jakarta'
            });
            setInterval(() => {
                const n = new Date();
                el.textContent = `${fmtD.format(n)} ${fmtT.format(n)} WIB`;
            }, 1000);
        })();

        // Navbar shrink
        (function() {
            const nav = document.getElementById('navbar');
            const onScroll = () => {
                window.scrollY > 10 ? nav.classList.add('backdrop-blur', 'bg-white/75') : nav.classList.remove(
                    'backdrop-blur', 'bg-white/75');
            };
            document.addEventListener('scroll', onScroll, {
                passive: true
            });
            onScroll();
        })();

        // Tilt
        function attachTilt(el) {
            if (!el) return;
            el.addEventListener('mousemove', e => {
                const r = el.getBoundingClientRect(),
                    x = e.clientX - r.left,
                    y = e.clientY - r.top,
                    rx = ((y / r.height) - .5) * -6,
                    ry = ((x / r.width) - .5) * 6;
                el.style.transform = `rotateX(${rx}deg) rotateY(${ry}deg)`;
            });
            el.addEventListener('mouseleave', () => {
                el.style.transform = 'rotateX(0) rotateY(0)';
            });
        }
        document.querySelectorAll('.tilt').forEach(attachTilt);

        // Store status badge -> pakai palet brand
        async function loadStoreStatus() {
            try {
                const res = await fetch(`{{ route('public.store.status') }}`);
                const data = await res.json();
                const badge = document.getElementById('storeBadge');
                const text = document.getElementById('storeBadgeText');
                const btns = [document.getElementById('btnOpenModal'), document.getElementById('btnOpenModal2')].filter(
                    Boolean);

                if (data.is_open) {
                    text.textContent = 'Buka';
                    badge.classList.add('bg-green-200', 'text-[var(--brand-dark)]', 'border-green-600');
                    btns.forEach(b => {
                        b.disabled = false;
                        b.classList.remove('opacity-60', 'cursor-not-allowed');
                    });
                } else {
                    text.textContent = 'Tutup sementara';
                    badge.classList.add('bg-[var(--brand-orange-50)]', 'text-[var(--brand-dark)]',
                        'border-[var(--brand-orange)]');
                    if (data.closed_reason) badge.title = data.closed_reason;
                    btns.forEach(b => {
                        b.disabled = true;
                        b.classList.add('opacity-60', 'cursor-not-allowed');
                    });
                }
            } catch (e) {
                console.error(e);
            }
        }

        // Promo banner slider (fallback warna pakai brand yellow-50)
        async function loadPromos() {
            const wrap = document.getElementById('promoContainer');
            try {
                const res = await fetch(`{{ route('public.promos') }}`);
                const {
                    items
                } = await res.json();
                if (!items || !items.length) return;

                wrap.classList.remove('hidden');
                wrap.innerHTML = `
        <div id="promoSlider" class="relative">
          ${items.map((p, i) => `
                    <div class="promo-slide ${i ? 'hidden' : ''} px-4 py-3 ${p.banner_color || 'bg-[var(--brand-yellow-50)]'} text-slate-900">
                      <div class="flex items-center justify-between gap-3">
                        <div class="text-sm md:text-base font-medium">
                          <i class="fa-solid fa-bullhorn"></i>
                          ${p.banner_text ?? ('Promo: ' + (p.name || ''))}
                          ${p.code ? `<span class="ml-2 inline-flex items-center gap-1 px-2 py-0.5 rounded-full border border-slate-300 text-xs">Kode: ${p.code}</span>` : ''}
                        </div>
                      </div>
                    </div>
                  `).join('')}
        </div>
      `;

                const slides = [...wrap.querySelectorAll('.promo-slide')];
                let idx = 0;
                const show = i => slides.forEach((s, j) => s.classList.toggle('hidden', j !== i));

                // bersihkan timer lama bila fungsi dipanggil ulang
                if (wrap._promoTimer) clearInterval(wrap._promoTimer);

                // auto ganti setiap 10 detik
                wrap._promoTimer = setInterval(() => {
                    idx = (idx + 1) % slides.length;
                    show(idx);
                }, 10000);
            } catch (e) {
                console.error(e);
            }
        }

        // Menu populer (API) + filter kategori
        let popularItems = [],
            activeFilter = 'semua';
        const rupiah = n => new Intl.NumberFormat('id-ID').format(n || 0);

        function guessCategory(name = '') {
            const s = name.toLowerCase(),
                dess = ['cake', 'tiramisu', 'puding', 'dessert', 'ice', 'gelato', 'cheese', 'mousse', 'crepe', 'pie',
                    'tart'
                ],
                drink = ['latte', 'kopi', 'coffee', 'teh', 'tea', 'juice', 'jus', 'soda', 'matcha', 'milk', 'shake', 'brew',
                    'mocha', 'americano', 'mocktail', 'cappuccino', ' es'
                ],
                food = ['nasi', 'mie', 'mi ', 'ramen', 'udon', 'soba', 'ayam', 'sapi', 'daging', 'steak', 'pasta', 'pizza',
                    'burger', 'teriyaki', 'katsu', 'sambal', 'soup', 'sup', 'rendang', 'sate'
                ];
            if (dess.some(k => s.includes(k))) return 'dessert';
            if (drink.some(k => s.includes(k))) return 'minuman';
            if (food.some(k => s.includes(k))) return 'makanan';
            return 'makanan';
        }

        function renderMenu() {
            const grid = document.getElementById('menuGrid');
            grid.innerHTML = '';
            const list = popularItems.filter(it => activeFilter === 'semua' ? true : it.category === activeFilter);
            if (!list.length) {
                grid.innerHTML =
                    `<div class="col-span-full text-center text-slate-500">Belum ada data untuk filter <strong>${activeFilter}</strong>.</div>`;
                return;
            }
            list.forEach(item => {
                const card = document.createElement('div');
                card.className = 'rounded-2xl overflow-hidden border border-slate-200 shadow-soft tilt';
                card.innerHTML = `
          <div class="aspect-[4/3] overflow-hidden">
            <img loading="lazy" src="${item.photo_url}" alt="${item.name}" class="w-full h-full object-cover transition-transform duration-500 hover:scale-[1.05]"
                 onerror="this.onerror=null;this.src='${placeholder}'">
          </div>
          <div class="p-4">
            <div class="flex items-center justify-between">
              <h3 class="font-semibold">${item.name}</h3>
              <span class="text-[var(--brand-orange)] font-medium">Rp ${rupiah(item.price)}</span>
            </div>
            <div class="mt-1 text-xs text-slate-500">Terjual ${rupiah(item.sold_qty)} kali</div>
            <div class="mt-3 flex items-center justify-between">
              <span class="inline-flex items-center gap-1 text-xs px-2 py-1 rounded-full border border-slate-300">
                <i class="fa-solid ${item.category==='dessert'?'fa-ice-cream': item.category==='minuman'?'fa-mug-hot':'fa-bowl-food'}"></i> ${item.category.charAt(0).toUpperCase()+item.category.slice(1)}
              </span>
              <button class="inline-flex items-center gap-2 px-3 py-1.5 rounded-xl border border-slate-300 hover:border-[var(--brand-orange)] hover:text-[var(--brand-orange)] transition"><i class="fa-solid fa-cart-plus"></i> Pesan</button>
            </div>
          </div>`;
                card.querySelector('button').addEventListener('click', () => Swal.fire('Info',
                    'Silakan login untuk memesan.', 'info'));
                attachTilt(card);
                grid.appendChild(card);
            });
        }
        async function loadPopularMenus() {
            try {
                const url = new URL(`{{ route('public.menu.popular') }}`);
                url.searchParams.set('days', '30');
                url.searchParams.set('limit', '6');
                const res = await fetch(url);
                const {
                    items
                } = await res.json();
                popularItems = (items || []).map(m => ({
                    ...m,
                    category: guessCategory(m.name || '')
                }));
                renderMenu();
            } catch (e) {
                console.error(e);
            }
        }
        // aktifkan style filter dengan brand-dark
        document.querySelectorAll('[data-filter]').forEach(btn => {
            btn.addEventListener('click', () => {
                document.querySelectorAll('[data-filter]').forEach(b => b.classList.remove(
                    'bg-[var(--brand-dark)]', 'text-white', 'border-[var(--brand-dark)]'));
                btn.classList.add('bg-[var(--brand-dark)]', 'text-white', 'border-[var(--brand-dark)]');
                activeFilter = btn.dataset.filter;
                renderMenu();
            });
        });
        document.querySelectorAll('[data-cat]').forEach(btn => {
            btn.addEventListener('click', () => {
                const b = [...document.querySelectorAll('[data-filter]')].find(x => x.dataset.filter === btn
                    .dataset.cat);
                if (b) b.click();
                document.getElementById('menu').scrollIntoView({
                    behavior: 'smooth',
                    block: 'start'
                });
            });
        });

        // Modal reservasi
        const modal = document.getElementById('reservationModal'),
            backdrop = document.getElementById('modalBackdrop');
        const openBtns = [document.getElementById('btnOpenModal'), document.getElementById('btnOpenModal2')].filter(
            Boolean);
        const closeBtns = [document.getElementById('btnCloseModal'), document.getElementById('btnCloseModal2')].filter(
            Boolean);
        const openModal = () => {
            modal.classList.add('open');
            backdrop.classList.add('open');
        };
        const closeModal = () => {
            modal.classList.remove('open');
            backdrop.classList.remove('open');
            document.getElementById('reservationForm').reset();
            document.getElementById('rsvErrors').classList.add('hidden');
        };
        openBtns.forEach(b => b.addEventListener('click', openModal));
        closeBtns.forEach(b => b.addEventListener('click', closeModal));
        backdrop.addEventListener('click', closeModal);

        // Submit reservasi
        document.getElementById('reservationForm').addEventListener('submit', async (e) => {
            e.preventDefault();
            const form = e.currentTarget;
            const btn = document.getElementById('btnSubmitRsv');
            const err = document.getElementById('rsvErrors');
            err.classList.add('hidden');
            btn.disabled = true;
            btn.textContent = 'Mengirim...';
            const payload = Object.fromEntries(new FormData(form).entries());
            payload.people = parseInt(payload.people || '1', 10);

            try {
                const res = await fetch(`{{ route('public.reservations.store') }}`, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content
                    },
                    body: JSON.stringify(payload)
                });
                const data = await res.json();
                if (!res.ok || data.ok === false) {
                    const msg = data?.message || (data?.errors ? Object.values(data.errors).flat().join(
                        '<br>') : 'Gagal mengirim reservasi.');
                    err.innerHTML = msg;
                    err.classList.remove('hidden');
                    btn.disabled = false;
                    btn.textContent = 'Kirim';
                    return;
                }
                closeModal();
                Swal.fire('Berhasil', 'Reservasi terkirim. Kami akan mengonfirmasi.', 'success');
            } catch (ex) {
                err.textContent = 'Terjadi masalah jaringan. Coba lagi.';
                err.classList.remove('hidden');
            } finally {
                btn.disabled = false;
                btn.textContent = 'Kirim';
            }
        });

        // Init
        loadStoreStatus();
        loadPromos();
        loadPopularMenus();
    </script>
</body>

</html>
