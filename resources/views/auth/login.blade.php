<!doctype html>
<html lang="id">

<head>
    <meta charset="utf-8">
    <title>Masuk — Food Fafa</title>
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    @vite(['resources/js/app.js'])
    <link rel="icon" type="image/png" href="{{ asset('assets/FoodFafa.png') }}" />

    <style>
        :root {
            --brand-dark: #1D2225;
            --brand-yellow: #ECC000;
            --brand-orange: #E06234;
            --brand-yellow-50: #FFF4C2;
            --brand-orange-50: #FFDCCF;
        }

        html {
            scroll-behavior: smooth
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
            background: rgba(255, 255, 255, .78);
            backdrop-filter: blur(10px)
        }

        .ring-soft {
            box-shadow: 0 1px 0 rgba(0, 0, 0, .03), inset 0 1px 0 rgba(255, 255, 255, .4)
        }

        .btn-primary {
            background: var(--brand-yellow);
            color: var(--brand-dark)
        }

        .btn-primary:hover {
            filter: brightness(0.98);
            box-shadow: 0 10px 20px rgba(236, 192, 0, .25)
        }

        .field-icon {
            width: 42px;
            display: grid;
            place-items: center
        }

        .caps-tip {
            opacity: 0;
            transform: translateY(-3px);
            transition: all .2s ease
        }

        .caps-tip.show {
            opacity: 1;
            transform: none
        }

        /* dekor 3D lembut */
        .orb {
            position: absolute;
            filter: blur(8px);
            opacity: .22;
            pointer-events: none
        }

        .orb--y {
            background: radial-gradient(120px 120px at 50% 50%, rgba(236, 192, 0, .85), transparent)
        }

        .orb--o {
            background: radial-gradient(120px 120px at 50% 50%, rgba(224, 98, 52, .85), transparent)
        }

        .floating {
            animation: floating 6s ease-in-out infinite
        }

        @keyframes floating {
            0% {
                transform: translateY(0)
            }

            50% {
                transform: translateY(-8px)
            }

            100% {
                transform: translateY(0)
            }
        }
    </style>
</head>

@php
    $bgLeft = asset('assets/landing/restaurant-interior.jpg'); // visual kiri
    $placeholder = asset('assets/placeholder-menu.jpg');
@endphp

<body class="min-h-screen font-sans text-slate-800 antialiased bg-gradient-to-br from-white to-slate-50">

    {{-- ========================= WRAPPER ========================= --}}
    <div class="relative min-h-screen grid lg:grid-cols-2">

        {{-- ========================= PANEL KIRI (VISUAL) ========================= --}}
        <div class="relative hidden lg:block overflow-hidden">
            <img src="{{ $bgLeft }}" alt="Interior Food Fafa" class="absolute inset-0 w-full h-full object-cover"
                onerror="this.onerror=null;this.src='{{ $placeholder }}'">
            {{-- overlay brand gradient --}}
            <div class="absolute inset-0"
                style="background:
             radial-gradient(600px 220px at 20% 20%, rgba(236,192,0,.25), transparent),
             radial-gradient(600px 220px at 80% 10%, rgba(224,98,52,.22), transparent),
             linear-gradient(120deg, rgba(255,255,255,.15), rgba(255,255,255,.05))">
            </div>
        </div>

        {{-- ========================= PANEL KANAN (FORM LOGIN) ========================= --}}
        <div class="relative flex items-center justify-center px-6">
            {{-- background lembut brand --}}
            <div
                class="absolute inset-0 -z-10 pointer-events-none
                  bg-[radial-gradient(360px_160px_at_20%_10%,rgba(236,192,0,0.17),transparent),
                      radial-gradient(360px_160px_at_80%_90%,rgba(224,98,52,0.14),transparent)]">
            </div>

            {{-- Card --}}
            <div class="w-full max-w-md">
                <div class="glass ring-soft border border-slate-200 rounded-3xl p-6 md:p-7 tilt">
                    <div class="tilt-child">
                        {{-- header --}}
                        <div class="flex items-center justify-between">
                            <div class="flex items-center gap-3">
                                <img src="{{ asset('assets/FoodFafa.png') }}" alt="Food Fafa"
                                    class="h-10 w-10 rounded-xl ring-1 ring-slate-200"
                                    onerror="this.onerror=null;this.src='{{ $placeholder }}'">
                                <div>
                                    <div class="font-semibold text-lg">Masuk Akun</div>
                                    <div class="text-[11px] text-slate-500">Selamat datang kembali</div>
                                </div>
                            </div>

                            {{-- badge status toko --}}
                            <span id="storeBadge"
                                class="inline-flex items-center gap-1 px-2 py-1 rounded-full border border-slate-200 text-xs">
                                <i class="fa-solid fa-store"></i> <span id="storeBadgeText">Status</span>
                            </span>
                        </div>

                        {{-- alert global (server-side) --}}
                        @if (session('error'))
                            <div id="serverError" data-message="{{ session('error') }}"></div>
                        @endif
                        @if ($errors->any())
                            <div id="serverErrors" data-errors='@json($errors->all())'></div>
                        @endif

                        {{-- form --}}
                        <form class="mt-6 space-y-4" action="{{ route('login.post') }}" method="POST" novalidate>
                            @csrf

                            {{-- Email --}}
                            <div>
                                <label for="email" class="block text-sm mb-1">Email</label>
                                <div
                                    class="flex items-center rounded-xl border border-slate-300 bg-white focus-within:ring-2 focus-within:ring-[var(--brand-yellow)]">
                                    <span class="field-icon text-slate-500"><i
                                            class="fa-regular fa-envelope"></i></span>
                                    <input id="email" name="email" type="email" autocomplete="username" required
                                        class="w-full rounded-e-xl border-0 focus:ring-0" placeholder="nama@email.com"
                                        value="{{ old('email') }}">
                                </div>
                                @error('email')
                                    <p class="mt-1 text-xs text-[var(--brand-orange)]">{{ $message }}</p>
                                @enderror
                            </div>

                            {{-- Password --}}
                            <div>
                                <label for="password" class="block text-sm mb-1">Kata Sandi</label>
                                <div
                                    class="flex items-center rounded-xl border border-slate-300 bg-white focus-within:ring-2 focus-within:ring-[var(--brand-yellow)]">
                                    <span class="field-icon text-slate-500"><i class="fa-solid fa-lock"></i></span>
                                    <input id="password" name="password" type="password"
                                        autocomplete="current-password" required class="w-full border-0 focus:ring-0"
                                        placeholder="••••••••">
                                    <button type="button"
                                        class="field-icon text-slate-500 hover:text-[var(--brand-dark)]"
                                        aria-label="Tampilkan/Sembunyikan password" id="togglePass">
                                        <i class="fa-regular fa-eye"></i>
                                    </button>
                                </div>
                                <div id="capsTip" class="caps-tip text-[11px] text-[var(--brand-orange)] mt-1">
                                    Caps Lock aktif — periksa huruf besar/kecil.
                                </div>
                                @error('password')
                                    <p class="mt-1 text-xs text-[var(--brand-orange)]">{{ $message }}</p>
                                @enderror
                            </div>

                            {{-- Submit --}}
                            <button type="submit" id="btnLogin"
                                class="bg-orange-400 w-full rounded-xl px-5 py-2.5 font-medium transition transform hover:bg-orange-600 scale-[1.01]">
                                <span class="inline-flex items-center gap-2">
                                    <i class="fa-solid fa-right-to-bracket"></i>
                                    <span>Masuk</span>
                                </span>
                            </button>

                            {{-- Link back --}}
                            <div class="text-center text-sm text-slate-600">
                                <a href="{{ url('/') }}"
                                    class="hover:text-[var(--brand-orange)] inline-flex items-center gap-2">
                                    <i class="fa-solid fa-arrow-left"></i> Kembali ke Beranda
                                </a>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>

    {{-- dekor extra untuk panel kanan --}}
    <div class="orb orb--y floating" style="top:6%; right:6%; width:180px; height:180px"></div>
    <div class="orb orb--o floating" style="bottom:6%; left:6%; width:160px; height:160px; animation-delay:.5s"></div>

    {{-- ========================= SCRIPT ========================= --}}
    <script>
        // Badge status toko (warna brand)
        (async function loadStoreStatus() {
            try {
                const res = await fetch(`{{ route('public.store.status') }}`);
                const data = await res.json();
                const badge = document.getElementById('storeBadge');
                const text = document.getElementById('storeBadgeText');
                badge.classList.remove('bg-[var(--brand-yellow-50)]', 'bg-[var(--brand-orange-50)]',
                    'text-[var(--brand-dark)]', 'border-[var(--brand-yellow)]', 'border-[var(--brand-orange)]');

                if (data.is_open) {
                    text.textContent = 'Buka';
                    badge.classList.add('bg-green-200', 'text-[var(--brand-dark)]', 'border-green-600');
                } else {
                    text.textContent = 'Tutup';
                    badge.classList.add('bg-[var(--brand-orange-50)]', 'text-[var(--brand-dark)]',
                        'border-[var(--brand-orange)]');
                    if (data.closed_reason) badge.title = data.closed_reason;
                }
            } catch (e) {
                console.error(e);
            }
        })();

        // Toggle password visibility + CapsLock indicator
        (function() {
            const input = document.getElementById('password');
            const btn = document.getElementById('togglePass');
            const tip = document.getElementById('capsTip');

            btn.addEventListener('click', () => {
                const isPass = input.type === 'password';
                input.type = isPass ? 'text' : 'password';
                btn.innerHTML = isPass ? '<i class="fa-regular fa-eye-slash"></i>' :
                    '<i class="fa-regular fa-eye"></i>';
            });

            function handleCaps(e) {
                const on = e.getModifierState && e.getModifierState('CapsLock');
                tip.classList.toggle('show', !!on);
            }
            input.addEventListener('keyup', handleCaps);
            input.addEventListener('keydown', handleCaps);
            input.addEventListener('focus', handleCaps);
            input.addEventListener('blur', () => tip.classList.remove('show'));
        })();

        // SweetAlert untuk error server-side (jika ada)
        (function() {
            const err = document.getElementById('serverError');
            if (err?.dataset?.message) {
                Swal.fire('Gagal Masuk', err.dataset.message, 'error');
            }
            const errs = document.getElementById('serverErrors');
            if (errs?.dataset?.errors) {
                try {
                    const list = JSON.parse(errs.dataset.errors);
                    if (Array.isArray(list) && list.length) {
                        Swal.fire({
                            icon: 'error',
                            title: 'Validasi Gagal',
                            html: `<ul style="text-align:left;margin:0;padding-left:18px">${list.map(e=>`<li>${e}</li>`).join('')}</ul>`
                        });
                    }
                } catch (e) {}
            }
        })();

        // Tilt effect attach
        document.querySelectorAll('.tilt').forEach(el => {
            el.addEventListener('mousemove', e => {
                const r = el.getBoundingClientRect();
                const x = e.clientX - r.left,
                    y = e.clientY - r.top;
                const rx = ((y / r.height) - .5) * -6;
                const ry = ((x / r.width) - .5) * 6;
                el.style.transform = `rotateX(${rx}deg) rotateY(${ry}deg)`;
            });
            el.addEventListener('mouseleave', () => el.style.transform = 'rotateX(0) rotateY(0)');
        });

        // Submit UX: disable button saat submit
        (function() {
            const form = document.querySelector('form[action="{{ route('login.post') }}"]');
            const btn = document.getElementById('btnLogin');
            if (!form) return;
            form.addEventListener('submit', () => {
                btn.disabled = true;
                btn.style.opacity = .8;
                btn.querySelector('span').innerHTML =
                    '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" class="h-5 w-5 animate-spin" fill="none" stroke="currentColor"><circle cx="12" cy="12" r="10" stroke-width="3" opacity=".25"/><path d="M22 12a10 10 0 0 1-10 10" stroke-width="3"/></svg> Memproses...';
            }, {
                passive: true
            });
        })();
    </script>
</body>

</html>
