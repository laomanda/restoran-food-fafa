@extends('layouts.admin')

@section('title', 'QR Meja')
@section('header', 'QR & Reservasi • QR Meja')

@section('content')
    <div class="mb-6 flex items-center justify-between">
        <div></div>
        <a href="{{ route('admin.qr-tokens.create') }}"
            class="h-11 px-5 rounded-xl bg-gold-leaf text-dark-shrine font-bold hover:brightness-95 inline-flex items-center justify-center gap-2 transition-all">
            <i class="fa-solid fa-plus"></i><span>Buat Token</span>
        </a>
    </div>

    @if ($tokens->count())
        <div class="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-3 2xl:grid-cols-4 gap-6">
            @foreach ($tokens as $t)
                @php
                    $expAt = $t->expires_at ? \Carbon\Carbon::parse($t->expires_at)->timezone('Asia/Jakarta') : null;
                    $expDate = $expAt?->format('d M Y');
                    $expTime = $expAt?->format('H:i') . ' WIB';

                    // PERBAIKAN: gunakan 'id' sebagai parameter
                    $qrUrl = route('admin.qr-tokens.svg', ['id' => $t->id], false);
                    $ver = substr(md5(($t->updated_at ?? now()) . $t->token), 0, 10);
                @endphp

                <article
                    class="group relative bg-gradient-to-br from-slate-50 to-white rounded-2xl border-2 border-slate-200 hover:border-gold-leaf hover:shadow-2xl transition-all duration-300 overflow-hidden">
                    <div
                        class="absolute top-0 right-0 w-24 h-24 bg-gradient-to-br from-gold-leaf/10 to-transparent rounded-bl-[80px] pointer-events-none">
                    </div>

                    <div class="relative p-5 space-y-4">
                        {{-- Header --}}
                        <div class="flex items-start justify-between gap-3 pb-4 border-b-2 border-slate-100">
                            <div class="flex-1 min-w-0">
                                <div
                                    class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-lg bg-slate-900 text-white mb-2">
                                    <i class="fa-solid fa-utensils text-[10px]"></i>
                                    <span class="text-[10px] font-bold uppercase tracking-wider">Table ID</span>
                                </div>
                                <h3 class="text-3xl font-bold text-slate-900 tracking-tight leading-none">
                                    {{ $t->table->code ?? '—' }}
                                </h3>
                            </div>
                            <div class="text-right shrink-0">
                                @if ($expAt)
                                    <div
                                        class="inline-flex flex-col items-end px-2.5 py-1.5 rounded-lg bg-white border border-slate-200">
                                        <div class="text-[10px] text-slate-500 font-medium">Berlaku hingga</div>
                                        <div class="text-xs font-bold text-slate-900 leading-tight mt-0.5">
                                            {{ $expDate }}</div>
                                        <div class="text-[10px] text-slate-600">{{ $expTime }}</div>
                                    </div>
                                @else
                                    <div
                                        class="inline-flex items-center gap-1 px-2.5 py-1.5 rounded-lg bg-emerald-50 border border-emerald-200">
                                        <i class="fa-solid fa-infinity text-emerald-600 text-[10px]"></i>
                                        <span class="text-[10px] font-bold text-emerald-700">Permanen</span>
                                    </div>
                                @endif
                            </div>
                        </div>

                        {{-- QR --}}
                        <div class="space-y-3">
                            <div class="flex justify-center">
                                <div
                                    class="relative w-48 h-48 rounded-2xl bg-white ring-2 ring-slate-200 shadow-lg overflow-hidden p-3 group-hover:ring-gold-leaf transition-all">
                                    <img src="{{ $qrUrl }}?v={{ $ver }}"
                                        alt="QR {{ $t->table->code ?? '' }}" class="w-full h-full object-contain"
                                        loading="lazy"
                                        onerror="this.replaceWith(Object.assign(document.createElement('div'),{className:'w-full h-full grid place-items-center text-center text-slate-500 text-xs',innerText:'Gambar QR gagal dimuat'}));" />
                                    <div
                                        class="absolute bottom-0 inset-x-0 bg-gradient-to-t from-slate-900/90 to-transparent px-2 py-1.5">
                                        <div class="text-[10px] text-white font-bold text-center uppercase tracking-wide">
                                            Scan Me</div>
                                    </div>
                                </div>
                            </div>
                        </div>

                        {{-- Actions --}}
                        <div class="pt-2 flex items-center gap-2 border-t border-slate-100">
                            <form action="{{ route('admin.qr-tokens.regenerate', $t->id) }}" method="POST"
                                onsubmit="return regenToken(event)" class="flex-1">
                                @csrf
                                <button
                                    class="w-full h-10 rounded-lg bg-slate-900 text-white hover:bg-slate-800 inline-flex items-center justify-center gap-2 font-semibold text-sm transition-all">
                                    <i class="fa-solid fa-arrows-rotate text-xs"></i><span>Regenerate</span>
                                </button>
                            </form>
                            <form action="{{ route('admin.qr-tokens.destroy', $t->id) }}" method="POST"
                                onsubmit="return confirmDelete(event)" class="flex-1">
                                @csrf @method('DELETE')
                                <button
                                    class="w-full h-10 rounded-lg bg-rose-50 text-rose-600 hover:bg-rose-100 border border-rose-200 inline-flex items-center justify-center gap-2 font-semibold text-sm transition-all">
                                    <i class="fa-solid fa-trash text-xs"></i><span>Hapus</span>
                                </button>
                            </form>
                        </div>
                    </div>
                </article>
            @endforeach
        </div>

        {{-- Pagination --}}
        <div class="mt-8 bg-white rounded-xl border border-slate-200 shadow-sm p-5">
            <div class="flex flex-col sm:flex-row items-center justify-between gap-4">
                <div class="text-sm text-slate-600">
                    Menampilkan <span class="font-semibold text-slate-900">{{ $tokens->firstItem() }}</span>–<span
                        class="font-semibold text-slate-900">{{ $tokens->lastItem() }}</span>
                    dari <span class="font-semibold text-slate-900">{{ $tokens->total() }}</span> token
                </div>
                <div>{{ $tokens->onEachSide(1)->links() }}</div>
            </div>
        </div>
    @else
        {{-- Empty state --}}
        <div class="bg-white rounded-2xl border border-slate-200 shadow-sm p-16 text-center">
            <div class="max-w-sm mx-auto space-y-4">
                <div class="w-20 h-20 mx-auto rounded-2xl bg-slate-100 grid place-items-center mb-4">
                    <i class="fa-solid fa-qrcode text-3xl text-slate-400"></i>
                </div>
                <h3 class="text-lg font-bold text-slate-900">Belum ada token QR</h3>
                <p class="text-slate-600">Mulai buat token QR untuk meja restoran Anda.</p>
                <a href="{{ route('admin.qr-tokens.create') }}"
                    class="inline-flex items-center justify-center gap-2 h-11 px-6 rounded-xl bg-gold-leaf text-dark-shrine font-bold hover:brightness-95 transition-all mt-4">
                    <i class="fa-solid fa-plus"></i><span>Buat Token Pertama</span>
                </a>
            </div>
        </div>
    @endif
@endsection

@push('scripts')
    <script>
        function copyToken(id) {
            const el = document.getElementById(id);
            if (!el) return;
            const text = el.innerText.trim();
            (navigator.clipboard?.writeText(text) || Promise.reject())
            .then(() => toast('Token disalin', 'success'))
                .catch(() => {
                    // fallback legacy
                    const range = document.createRange();
                    range.selectNode(el);
                    const sel = window.getSelection();
                    sel.removeAllRanges();
                    sel.addRange(range);
                    document.execCommand('copy');
                    sel.removeAllRanges();
                    toast('Token disalin', 'success');
                });
        }

        function regenToken(e) {
            e.preventDefault();
            const form = e.target;
            Swal.fire({
                title: 'Perbarui token?',
                text: 'Token lama tidak bisa dipakai lagi.',
                icon: 'question',
                showCancelButton: true,
                confirmButtonColor: '#0f172a',
                cancelButtonColor: '#64748b',
                confirmButtonText: 'Ya, perbarui',
                cancelButtonText: 'Batal',
                reverseButtons: true
            }).then(r => {
                if (r.isConfirmed) form.submit();
            });
            return false;
        }

        function confirmDelete(e) {
            e.preventDefault();
            const form = e.target;
            Swal.fire({
                title: 'Hapus token?',
                text: 'Tindakan ini tidak dapat dibatalkan.',
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#dc2626',
                cancelButtonColor: '#64748b',
                confirmButtonText: 'Hapus',
                cancelButtonText: 'Batal',
                reverseButtons: true
            }).then(r => {
                if (r.isConfirmed) form.submit();
            });
            return false;
        }

        function toast(title, icon = 'success') {
            Swal.fire({
                icon,
                title,
                timer: 1400,
                showConfirmButton: false
            });
        }

        @if (session('success'))
            toast(@json(session('success')), 'success');
        @endif
    </script>
@endpush
