{{-- resources/views/waiter/orders/edit.blade.php --}}
@extends('layouts.waiter')

@section('title', 'Order Builder')
@section('header', 'Pesanan • Builder')

@push('styles')
    <style>
        /* Custom Scrollbar - Minimalist */
        .scroll-smooth {
            overflow-y: auto;
            overflow-x: hidden;
            scrollbar-width: thin;
            scrollbar-color: #cbd5e1 #f1f5f9;
        }

        .scroll-smooth::-webkit-scrollbar {
            width: 8px;
        }

        .scroll-smooth::-webkit-scrollbar-track {
            background: #f1f5f9;
            border-radius: 10px;
        }

        .scroll-smooth::-webkit-scrollbar-thumb {
            background-color: #cbd5e1;
            border-radius: 10px;
            border: 2px solid #f1f5f9;
        }

        .scroll-smooth::-webkit-scrollbar-thumb:hover {
            background-color: #94a3b8;
        }

        /* Scrollbar untuk Summary Sidebar - Lebih Besar */
        .scroll-summary {
            overflow-y: auto;
            overflow-x: hidden;
            scrollbar-width: auto;
            scrollbar-color: #64748b #e2e8f0;
        }

        .scroll-summary::-webkit-scrollbar {
            width: 12px;
        }

        .scroll-summary::-webkit-scrollbar-track {
            background: #e2e8f0;
            border-radius: 10px;
            margin: 4px 0;
        }

        .scroll-summary::-webkit-scrollbar-thumb {
            background-color: #64748b;
            border-radius: 10px;
            border: 3px solid #e2e8f0;
        }

        .scroll-summary::-webkit-scrollbar-thumb:hover {
            background-color: #475569;
        }

        /* Menu Grid Layout */
        .menu-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(280px, 1fr));
            gap: 1rem;
        }

        /* Smooth transitions */
        * {
            transition: background-color 0.15s ease, border-color 0.15s ease, color 0.15s ease;
        }

        /* Input focus states */
        input:focus, select:focus, button:focus {
            outline: none;
        }

        /* Card hover effect */
        .menu-card {
            transition: transform 0.15s ease, box-shadow 0.15s ease;
        }

        .menu-card:hover {
            transform: translateY(-2px);
        }

        /* Status badge glow */
        .status-badge {
            box-shadow: 0 0 0 3px rgba(245, 158, 11, 0.1);
        }

        /* Premium gradient */
        .premium-gradient {
            background: linear-gradient(135deg, #0f172a 0%, #1e293b 100%);
        }

        /* Dropdown animation */
        .dropdown-enter {
            animation: slideDown 0.2s ease-out;
        }

        @keyframes slideDown {
            from {
                opacity: 0;
                transform: translateY(-8px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        /* Clean line separator */
        .divider {
            height: 1px;
            background: linear-gradient(to right, transparent, #e2e8f0, transparent);
        }

        /* Text utilities */
        .line-clamp-2 {
            display: -webkit-box;
            -webkit-line-clamp: 2;
            -webkit-box-orient: vertical;
            overflow: hidden;
        }
    </style>
@endpush

@section('content')
    @php
        use Illuminate\Support\Str;
        $orderedWib = $order->ordered_at
            ? $order->ordered_at->copy()->timezone('Asia/Jakarta')->format('d M Y H:i')
            : '—';
    @endphp

    <div class="min-h-screen bg-gradient-to-br from-slate-50 via-white to-slate-50">
        <div class="max-w-[1920px] mx-auto px-4 lg:px-6 py-6">

            {{-- ===== HEADER SECTION ===== --}}
            <div class="mb-6 relative z-[100]">
                <div class="bg-white rounded-2xl shadow-sm border border-slate-200/60 overflow-visible">
                    {{-- Order Info --}}
                    <div class="p-6 lg:p-8">
                        <div class="flex flex-col lg:flex-row lg:items-center lg:justify-between gap-6">
                            {{-- Left: Order Details --}}
                            <div class="flex-1">
                                <div class="flex items-center gap-4 mb-4">
                                    <div class="w-12 h-12 rounded-xl premium-gradient flex items-center justify-center">
                                        <i class="fa-solid fa-receipt text-white text-lg"></i>
                                    </div>
                                    <div>
                                        <div class="text-xs font-semibold text-slate-500 uppercase tracking-wider mb-1">Order Number</div>
                                        <h1 class="text-2xl lg:text-3xl font-bold text-slate-900">
                                            {{ $order->order_no ?? '#' . $order->id }}
                                        </h1>
                                    </div>
                                </div>

                                <div class="flex flex-wrap items-center gap-3">
                                    <div class="flex items-center gap-2 px-3 py-1.5 bg-slate-50 rounded-lg">
                                        <i class="fa-solid fa-chair text-slate-400 text-sm"></i>
                                        <span class="text-sm text-slate-600">Table</span>
                                        <span class="font-bold text-slate-900">{{ $order->table->code ?? '—' }}</span>
                                    </div>
                                    <span class="status-badge inline-flex items-center px-3 py-1.5 rounded-lg bg-amber-50 text-amber-700 text-xs font-bold uppercase tracking-wide">
                                        <i class="fa-solid fa-circle text-[6px] mr-2"></i>
                                        {{ strtoupper($order->status ?? 'pending') }}
                                    </span>
                                    <div class="flex items-center gap-2 text-sm text-slate-500">
                                        <i class="fa-regular fa-clock"></i>
                                        <span>{{ $orderedWib }} WIB</span>
                                    </div>
                                </div>
                            </div>

                            {{-- Right: Quick Actions --}}
                            <div class="flex flex-col sm:flex-row gap-3">
                                <a href="{{ route('waiter.orders.index') }}"
                                    class="w-full sm:w-auto px-6 py-3 bg-white border-2 border-slate-200 text-slate-700 font-bold rounded-xl hover:bg-slate-50 hover:border-slate-300 flex items-center justify-center gap-2.5">
                                    <i class="fa-solid fa-arrow-left"></i>
                                    <span>Back to Orders</span>
                                </a>
                            </div>
                        </div>
                    </div>

                    {{-- Settings Bar --}}
                    <div class="px-6 lg:px-8 py-5 bg-slate-50/50 border-t border-slate-200/60 relative z-50">
                        <div class="grid grid-cols-1 lg:grid-cols-2 gap-4">

                            {{-- Table Transfer --}}
                            <form action="{{ route('waiter.orders.moveTable', $order->id) }}" method="POST">
                                @csrf @method('PATCH')
                                <div class="flex items-center gap-3">
                                    <div class="w-10 h-10 rounded-lg bg-white border border-slate-200 flex items-center justify-center shrink-0">
                                        <i class="fa-solid fa-arrows-turn-to-dots text-slate-600"></i>
                                    </div>
                                    <select name="table_id"
                                        class="flex-1 h-11 text-sm font-medium rounded-xl border-slate-200 bg-white focus:ring-2 focus:ring-slate-900 focus:border-slate-900">
                                        @foreach ($tables as $tb)
                                            <option value="{{ $tb->id }}" @selected($tb->id === $order->table_id)>
                                                Table #{{ $tb->code }} ({{ ucfirst($tb->status) }})
                                            </option>
                                        @endforeach
                                    </select>
                                    <button type="submit"
                                        class="h-11 px-5 rounded-xl bg-white border-2 border-slate-900 text-slate-900 font-bold hover:bg-slate-900 hover:text-white"
                                        onclick="return confirmMoveTable(event)">
                                        <i class="fa-solid fa-check"></i>
                                    </button>
                                </div>
                            </form>

                            {{-- Customer Assignment --}}
                            <form id="form-assign-customer" action="{{ route('waiter.orders.assignCustomer', $order->id) }}"
                                method="POST">
                                @csrf @method('PATCH')
                                <div class="relative" id="cust-box">
                                    <div class="flex items-center gap-3">
                                        <div class="w-10 h-10 rounded-lg bg-white border border-slate-200 flex items-center justify-center shrink-0">
                                            <i class="fa-solid fa-user text-slate-600"></i>
                                        </div>
                                        <div class="relative flex-1">
                                            <input type="text" id="cust-search"
                                                placeholder="{{ $order->customer->name ?? 'Select Customer...' }}"
                                                autocomplete="off"
                                                class="w-full h-11 text-sm font-medium pl-4 pr-10 rounded-xl border-slate-200 bg-white focus:ring-2 focus:ring-slate-900 focus:border-slate-900">
                                            <button type="button" id="cust-clear"
                                                class="absolute right-3 top-1/2 -translate-y-1/2 w-6 h-6 flex items-center justify-center text-slate-400 hover:text-slate-600">
                                                <i class="fa-solid fa-xmark"></i>
                                            </button>
                                        </div>
                                        <button type="submit"
                                            class="h-11 px-5 rounded-xl bg-slate-900 text-white font-bold hover:bg-slate-800">
                                            <i class="fa-solid fa-check"></i>
                                        </button>
                                    </div>

                                    {{-- Dropdown dengan z-index tinggi --}}
                                    <div id="cust-dropdown"
                                        class="hidden absolute left-0 right-0 mt-2 bg-white border-2 border-slate-300 rounded-xl shadow-2xl scroll-smooth max-h-80 z-[9999] dropdown-enter overflow-hidden">
                                    </div>
                                </div>

                                <select id="customer_id" name="customer_id" class="hidden">
                                    @if ($order->customer)
                                        <option value="">— No Customer —</option>
                                        <option value="{{ $order->customer->id }}" selected>
                                            {{ $order->customer->name }}
                                        </option>
                                    @else
                                        <option value="" selected>— No Customer —</option>
                                    @endif
                                </select>
                            </form>
                        </div>
                    </div>
                </div>
            </div>

            {{-- ===== MAIN CONTENT: MENU & SUMMARY ===== --}}
            <div class="grid grid-cols-1 xl:grid-cols-[1fr_420px] gap-6 relative">

                {{-- ===== MENU SECTION ===== --}}
                <div class="bg-white rounded-2xl shadow-sm border border-slate-200/60 overflow-hidden flex flex-col relative z-10"
                    style="height: calc(100vh - 280px); min-height: 500px;">

                    {{-- Header --}}
                    <div class="px-6 py-5 border-b border-slate-200/60 shrink-0">
                        <div class="flex items-center justify-between mb-4">
                            <h2 class="text-xl font-bold text-slate-900">Menu Selection</h2>
                            <div class="text-sm text-slate-500">
                                <span class="font-semibold text-slate-900">{{ $menus->count() }}</span> items available
                            </div>
                        </div>
                        <div class="relative">
                            <i class="fa-solid fa-search absolute left-4 top-1/2 -translate-y-1/2 text-slate-400"></i>
                            <input type="text" placeholder="Search menu or category..." x-data
                                x-on:input="ff.filterCards($event)"
                                class="w-full h-12 pl-11 pr-4 text-sm rounded-xl border-slate-200 bg-slate-50 focus:bg-white focus:ring-2 focus:ring-slate-900 focus:border-slate-900">
                        </div>
                    </div>

                    {{-- Menu List --}}
                    <div class="flex-1 overflow-y-auto scroll-smooth px-6 py-5">
                        <div id="menu-cards" class="space-y-6">
                            @foreach ($menus->groupBy('category') as $cat => $list)
                                {{-- Category Header --}}
                                <div data-category-header class="mb-4">
                                    <div class="flex items-center gap-3">
                                        <div class="w-8 h-8 rounded-lg bg-slate-900 flex items-center justify-center">
                                            <i class="fa-solid fa-utensils text-white text-xs"></i>
                                        </div>
                                        <h3 class="text-sm font-bold text-slate-900 uppercase tracking-wider">
                                            {{ $cat ?: 'Others' }}
                                        </h3>
                                        <div class="flex-1 h-px bg-slate-200"></div>
                                    </div>
                                </div>

                                {{-- Menu Items Grid --}}
                                <div class="menu-grid">
                                    @foreach ($list as $m)
                                        <article class="menu-card bg-white border border-slate-200/60 rounded-xl p-4 hover:shadow-md hover:border-slate-300"
                                            data-name="{{ Str::lower($m->name) }}"
                                            data-cat="{{ Str::lower($m->category ?? '') }}">

                                            <div class="flex gap-4 mb-4">
                                                {{-- Image --}}
                                                <div class="w-20 h-20 rounded-xl overflow-hidden bg-slate-100 shrink-0 flex items-center justify-center">
                                                    @php
                                                        $hasPhoto = !empty($m->photo_url) && filter_var($m->photo_url, FILTER_VALIDATE_URL);
                                                    @endphp
                                                    @if ($hasPhoto)
                                                        <img src="{{ $m->photo_url }}" alt="{{ $m->name }}"
                                                            class="w-full h-full object-cover"
                                                            onerror="this.remove(); this.parentElement.querySelector('.fallback-name').classList.remove('hidden');">
                                                    @endif
                                                    <span class="fallback-name text-xs font-bold text-slate-600 px-2 text-center {{ $hasPhoto ? 'hidden' : '' }}">
                                                        {{ Str::limit($m->name, 15) }}
                                                    </span>
                                                </div>

                                                {{-- Info --}}
                                                <div class="flex-1 min-w-0">
                                                    <h4 class="font-bold text-sm text-slate-900 mb-2 line-clamp-2 leading-tight">
                                                        {{ $m->name }}
                                                    </h4>
                                                    <div class="text-lg font-bold text-slate-900">
                                                        Rp {{ number_format($m->price, 0, ',', '.') }}
                                                    </div>
                                                </div>
                                            </div>

                                            {{-- Add Form --}}
                                            <form action="{{ route('waiter.orders.items.add', $order->id) }}" method="POST">
                                                @csrf
                                                <input type="hidden" name="menu_id" value="{{ $m->id }}">

                                                <div class="space-y-2">
                                                    <div class="grid grid-cols-[80px_1fr] gap-2">
                                                        <div>
                                                            <label class="block text-[10px] font-bold text-slate-500 uppercase mb-1">Qty</label>
                                                            <input type="number" name="qty" min="1" value="1"
                                                                class="w-full h-9 text-sm text-center font-bold rounded-lg border-slate-200 bg-slate-50 focus:ring-2 focus:ring-slate-900 focus:border-slate-900">
                                                        </div>
                                                        <div>
                                                            <label class="block text-[10px] font-bold text-slate-500 uppercase mb-1">Note</label>
                                                            <input type="text" name="note" placeholder="Optional"
                                                                class="w-full h-9 text-sm rounded-lg border-slate-200 bg-slate-50 focus:ring-2 focus:ring-slate-900 focus:border-slate-900 placeholder:text-slate-400">
                                                        </div>
                                                    </div>
                                                    <button type="submit"
                                                        class="w-full h-10 rounded-lg bg-slate-900 text-white text-sm font-bold hover:bg-slate-800 flex items-center justify-center gap-2">
                                                        <i class="fa-solid fa-plus"></i>
                                                        <span>Add to Order</span>
                                                    </button>
                                                </div>
                                            </form>
                                        </article>
                                    @endforeach
                                </div>
                            @endforeach
                        </div>
                    </div>
                </div>

                {{-- ===== SUMMARY SECTION ===== --}}
                <aside class="bg-white rounded-2xl shadow-sm border border-slate-200/60 overflow-hidden flex flex-col relative z-10"
                    style="height: calc(100vh - 280px); min-height: 500px;">

                    {{-- Items List - SCROLLABLE (dengan header di dalamnya) --}}
                    <div class="flex-1 overflow-y-auto scroll-summary">
                        {{-- Header - ikut scroll --}}
                        <div class="px-6 py-5 bg-slate-900 text-white sticky top-0 z-10">
                            <h3 class="text-xl font-bold mb-1">Order Summary</h3>
                            <p class="text-sm text-slate-300">{{ $order->items->count() }} items in cart</p>
                        </div>

                        {{-- Items --}}
                        <div class="px-5 py-5">
                        <div class="space-y-4">
                            @forelse ($order->items as $it)
                                <div class="rounded-xl border-2 border-slate-200 bg-white p-5 hover:border-slate-300 hover:shadow-md transition-all">
                                    {{-- Header: Name & Price --}}
                                    <div class="flex items-start justify-between gap-4 mb-4">
                                        <div class="min-w-0 flex-1">
                                            <h4 class="font-bold text-base text-slate-900 mb-2 break-words leading-snug">
                                                {{ $it->menu->name ?? 'Menu #' . $it->menu_id }}
                                            </h4>
                                            @if ($it->note)
                                                <div class="flex items-start gap-2.5 text-sm text-slate-700 bg-amber-50 rounded-lg px-4 py-2.5 border border-amber-200">
                                                    <i class="fa-regular fa-note-sticky mt-0.5 shrink-0 text-amber-600 text-base"></i>
                                                    <span class="break-words leading-relaxed">{{ $it->note }}</span>
                                                </div>
                                            @endif
                                        </div>
                                        <div class="text-right shrink-0">
                                            <div class="text-lg font-black text-slate-900 whitespace-nowrap">
                                                Rp {{ number_format($it->price, 0, ',', '.') }}
                                            </div>
                                        </div>
                                    </div>

                                    {{-- Divider --}}
                                    <div class="border-t-2 border-slate-100 my-4"></div>

                                    {{-- Form Actions --}}
                                    <form action="{{ route('waiter.orders.items.update', [$order->id, $it->id]) }}"
                                        method="POST" class="space-y-3">
                                        @csrf @method('PATCH')

                                        {{-- Qty & Note Row --}}
                                        <div class="flex items-center gap-3">
                                            <div class="flex items-center gap-3 bg-slate-50 rounded-xl px-4 py-3 border-2 border-slate-200 shrink-0">
                                                <i class="fa-solid fa-hashtag text-base text-slate-500"></i>
                                                <input type="number" name="qty" min="0" value="{{ $it->qty }}"
                                                    class="w-14 border-0 bg-transparent text-base text-center font-bold focus:ring-0 p-0">
                                            </div>
                                            <input type="text" name="note" value="{{ $it->note }}" placeholder="Add note..."
                                                class="flex-1 h-12 rounded-xl border-2 border-slate-200 text-sm bg-white focus:ring-2 focus:ring-slate-900 focus:border-slate-900 px-4 min-w-0 placeholder:text-slate-400">
                                        </div>

                                        {{-- Action Buttons Row --}}
                                        <div class="flex items-center gap-3">
                                            <button type="submit"
                                                class="flex-1 h-12 rounded-xl bg-slate-900 text-white hover:bg-slate-800 flex items-center justify-center gap-2 font-bold text-sm shadow-sm hover:shadow-md transition-all">
                                                <i class="fa-solid fa-check text-base"></i>
                                                <span>Update Item</span>
                                            </button>
                                        </div>
                                    </form>

                                    {{-- Delete Button - Separate --}}
                                    <form action="{{ route('waiter.orders.items.remove', [$order->id, $it->id]) }}"
                                        method="POST" class="mt-3"
                                        onsubmit="return confirmDelete(event, '{{ $it->menu->name ?? 'item ini' }}')">
                                        @csrf @method('DELETE')
                                        <button type="submit"
                                            class="w-full h-11 rounded-xl bg-rose-50 text-rose-600 hover:bg-rose-100 border-2 border-rose-200 hover:border-rose-300 flex items-center justify-center gap-2 font-bold text-sm transition-all"
                                            title="Remove Item">
                                            <i class="fa-solid fa-trash text-base"></i>
                                            <span>Remove Item</span>
                                        </button>
                                    </form>
                                </div>
                            @empty
                                <div class="text-center py-20">
                                    <div class="w-20 h-20 rounded-2xl bg-slate-100 flex items-center justify-center mx-auto mb-4">
                                        <i class="fa-solid fa-shopping-cart text-slate-400 text-3xl"></i>
                                    </div>
                                    <p class="text-base font-bold text-slate-900 mb-2">Cart is Empty</p>
                                    <p class="text-sm text-slate-500">Add items from menu</p>
                                </div>
                            @endforelse
                        </div>
                    </div>

                    {{-- Promo Section --}}
                    <div class="px-5 pb-4 space-y-3 border-t border-slate-200 pt-4 shrink-0">
                        @if($order->items->count() > 0)
                        <form action="{{ route('waiter.orders.applyPromo', $order->id) }}" method="POST"
                            class="flex items-center gap-2">
                            @csrf
                            <div class="relative flex-1">
                                <i class="fa-solid fa-ticket absolute left-3 top-1/2 -translate-y-1/2 text-slate-400"></i>
                                <input type="text" name="code" placeholder="Enter promo code..." required
                                    class="w-full h-11 pl-10 pr-4 text-sm rounded-xl border-slate-200 bg-slate-50 focus:bg-white focus:ring-2 focus:ring-slate-900 focus:border-slate-900">
                            </div>
                            <button type="submit"
                                class="h-11 px-5 rounded-xl bg-emerald-500 text-white font-bold hover:bg-emerald-600 shrink-0">
                                Apply
                            </button>
                        </form>

                        @foreach ($order->promos as $pu)
                            <div class="flex items-center justify-between gap-3 bg-emerald-50 border border-emerald-200 rounded-xl px-4 py-3">
                                <div class="min-w-0 flex-1">
                                    <div class="font-bold text-sm text-emerald-900 truncate">
                                        {{ $pu->promo->name ?? ($pu->promo->code ?? 'Promo') }}
                                    </div>
                                    <div class="text-xs text-emerald-700">
                                        -Rp {{ number_format($pu->discount_amount, 0, ',', '.') }}
                                    </div>
                                </div>
                                <form action="{{ route('waiter.orders.removePromo', [$order->id, $pu->id]) }}" method="POST"
                                    onsubmit="return confirmRemovePromo(event, '{{ $pu->promo->name ?? ($pu->promo->code ?? 'Promo') }}')">
                                    @csrf @method('DELETE')
                                    <button type="submit"
                                        class="h-9 px-4 rounded-lg bg-rose-50 text-rose-600 text-xs font-bold hover:bg-rose-100">
                                        Remove
                                    </button>
                                </form>
                            </div>
                        @endforeach
                        @endif
                    </div>

                    {{-- Total --}}
                    <div class="px-6 py-5 bg-slate-50 border-t border-slate-200 shrink-0">
                        <div class="space-y-3 mb-4">
                            <div class="flex items-center justify-between text-sm">
                                <span class="text-slate-600 font-semibold">Subtotal</span>
                                <span class="font-bold text-slate-900">Rp {{ number_format($subtotal, 0, ',', '.') }}</span>
                            </div>
                            @if($discount > 0)
                            <div class="flex items-center justify-between text-sm">
                                <span class="text-slate-600 font-semibold">Discount</span>
                                <span class="font-bold text-emerald-600">-Rp {{ number_format($discount, 0, ',', '.') }}</span>
                            </div>
                            @endif
                            <div class="divider my-3"></div>
                            <div class="flex items-center justify-between">
                                <span class="text-lg font-bold text-slate-900">Grand Total</span>
                                <span class="text-2xl font-black text-slate-900">
                                    Rp {{ number_format($grand, 0, ',', '.') }}
                                </span>
                            </div>
                        </div>

                        {{-- Send to Kitchen Button --}}
                        <form action="{{ route('waiter.orders.send', $order->id) }}" method="POST"
                            onsubmit="return confirmSendToKitchen(event)">
                            @csrf
                            <button type="submit"
                                class="w-full h-12 bg-emerald-700 text-white font-bold rounded-xl hover:shadow-lg hover:shadow-slate-900/20 flex items-center justify-center gap-2.5">
                                <i class="fa-solid fa-paper-plane"></i>
                                <span>Kirim ke dapur</span>
                            </button>
                        </form>
                    </div>
                </aside>
            </div>
        </div>
    </div>

@endsection

@push('scripts')
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <script>
        // ==================== Confirmations ====================
        function confirmSendToKitchen(event) {
            event.preventDefault();
            Swal.fire({
                title: 'Send to Kitchen?',
                html: 'Send <strong>all items</strong> to kitchen?',
                icon: 'question',
                showCancelButton: true,
                confirmButtonColor: '#0f172a',
                cancelButtonColor: '#94a3b8',
                confirmButtonText: '<i class="fa-solid fa-paper-plane me-2"></i>Send',
                cancelButtonText: 'Cancel',
                customClass: { popup: 'rounded-2xl' }
            }).then(r => { if (r.isConfirmed) event.target.submit(); });
        }

        function confirmMoveTable(event) {
            event.preventDefault();
            const form = event.target.closest('form');
            const select = form.querySelector('select[name="table_id"]');
            const txt = select.options[select.selectedIndex].text;
            Swal.fire({
                title: 'Move Table?',
                html: `Move order to <strong>${txt}</strong>?`,
                icon: 'question',
                showCancelButton: true,
                confirmButtonColor: '#0f172a',
                cancelButtonColor: '#94a3b8',
                confirmButtonText: 'Move',
                cancelButtonText: 'Cancel',
                customClass: { popup: 'rounded-2xl' }
            }).then(r => { if (r.isConfirmed) form.submit(); });
        }

        function confirmDelete(event, itemName) {
            event.preventDefault();
            Swal.fire({
                title: 'Remove Item?',
                html: `Remove <strong>${itemName}</strong>?`,
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#dc2626',
                cancelButtonColor: '#94a3b8',
                confirmButtonText: 'Remove',
                cancelButtonText: 'Cancel',
                customClass: { popup: 'rounded-2xl' }
            }).then(r => { if (r.isConfirmed) event.target.submit(); });
        }

        function confirmRemovePromo(event, promoName) {
            event.preventDefault();
            Swal.fire({
                title: 'Remove Promo?',
                html: `Remove <strong>${promoName}</strong>?`,
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#dc2626',
                cancelButtonColor: '#94a3b8',
                confirmButtonText: 'Remove',
                cancelButtonText: 'Cancel',
                customClass: { popup: 'rounded-2xl' }
            }).then(r => { if (r.isConfirmed) event.target.submit(); });
        }

        // ==================== Customer Search ====================
        const searchUrl = @json(route('waiter.customers.search'));
        const box = document.getElementById('cust-box');
        const input = document.getElementById('cust-search');
        const drop = document.getElementById('cust-dropdown');
        const clearBtn = document.getElementById('cust-clear');
        const select = document.getElementById('customer_id');

        function debounce(fn, ms) {
            let t;
            return (...a) => { clearTimeout(t); t = setTimeout(() => fn(...a), ms); };
        }

        const escapeHtml = s => (s ?? '').toString().replace(/[&<>"']/g, m => ({
            '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#039;'
        }[m]));

        function renderRows(rows) {
            if (!rows || !rows.length) {
                drop.innerHTML = `<div class="px-5 py-4 text-base text-slate-500 text-center">No results found</div>`;
                drop.classList.remove('hidden');
                return;
            }
            drop.innerHTML = rows.map(r => {
                const phone = r.phone ? ` <span class="text-slate-500 text-sm">• ${escapeHtml(r.phone)}</span>` : '';
                return `<button type="button" class="w-full text-left px-5 py-4 hover:bg-slate-50 text-base flex items-center justify-between gap-3 border-b border-slate-100 last:border-b-0 transition-colors"
                      data-id="${r.id}" data-name="${escapeHtml(r.name)}" data-phone="${escapeHtml(r.phone||'')}">
                    <span class="truncate">
                        <span class="font-bold text-slate-900">${escapeHtml(r.name)}</span>${phone}
                    </span>
                    <i class="fa-solid fa-check text-emerald-500 text-sm shrink-0"></i>
                </button>`;
            }).join('');
            drop.classList.remove('hidden');
        }

        const fetchCustomers = debounce(async (q) => {
            q = (q || '').trim();
            if (q === '') {
                drop.innerHTML = '';
                drop.classList.add('hidden');
                return;
            }
            try {
                const res = await fetch(`${searchUrl}?q=${encodeURIComponent(q)}&limit=10`, {
                    headers: { 'Accept': 'application/json' }
                });
                if (!res.ok) {
                    drop.innerHTML = '';
                    drop.classList.add('hidden');
                    return;
                }
                const rows = await res.json();
                renderRows(Array.isArray(rows) ? rows : []);
            } catch {
                drop.innerHTML = '';
                drop.classList.add('hidden');
            }
        }, 300);

        input.addEventListener('input', e => fetchCustomers(e.target.value));
        input.addEventListener('focus', () => {
            if (drop.innerHTML.trim() !== '') drop.classList.remove('hidden');
        });

        clearBtn.addEventListener('click', () => {
            input.value = '';
            input.placeholder = 'Select Customer...';
            drop.innerHTML = '';
            drop.classList.add('hidden');
            if (!select.querySelector('option[value=""]')) {
                select.insertAdjacentHTML('afterbegin', '<option value="" selected>— No Customer —</option>');
            }
            select.value = '';
        });

        document.addEventListener('mousedown', e => {
            if (!box.contains(e.target)) drop.classList.add('hidden');
        });

        drop.addEventListener('mousedown', e => {
            const btn = e.target.closest('button[data-id]');
            if (!btn) return;
            const id = btn.getAttribute('data-id');
            const name = btn.getAttribute('data-name') || 'Customer';
            const phone = btn.getAttribute('data-phone') || '';

            while (select.options.length) select.remove(0);
            select.add(new Option('— No Customer —', ''));
            select.add(new Option(name + (phone ? (' • ' + phone) : ''), id, true, true));

            input.value = name + (phone ? (' • ' + phone) : '');
            input.placeholder = name;
            drop.classList.add('hidden');
        });

        // ==================== Menu Filter ====================
        window.ff = window.ff || {};
        window.ff.filterCards = function(e) {
            const q = (e.target.value || '').trim().toLowerCase();
            const cards = document.querySelectorAll('#menu-cards article[data-name]');
            const headers = document.querySelectorAll('#menu-cards [data-category-header]');

            cards.forEach(card => {
                const name = card.getAttribute('data-name') || '';
                const cat = card.getAttribute('data-cat') || '';
                const matches = q === '' || name.includes(q) || cat.includes(q);
                card.style.display = matches ? '' : 'none';
            });

            headers.forEach(header => {
                let nextCard = header.nextElementSibling;
                let hasVisibleCards = false;
                while (nextCard && !nextCard.hasAttribute('data-category-header')) {
                    if (nextCard.style.display !== 'none') {
                        hasVisibleCards = true;
                        break;
                    }
                    nextCard = nextCard.nextElementSibling;
                }
                header.style.display = hasVisibleCards ? '' : 'none';
            });
        };
    </script>
@endpush
