@extends('layouts.admin')

@section('title','Pelanggan')
@section('header','Pelanggan')

@php
  $q = $q ?? request('q','');
@endphp

@section('content')
  {{-- ===== Card Statistik (Versi Berwarna) ===== --}}
  <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6 mb-6">
    {{-- Card Total Pelanggan --}}
    <div class="bg-blue-500 text-white rounded-2xl shadow-lg p-6 flex items-center gap-5">
      <div class="h-16 w-16 rounded-full bg-white/20 text-3xl grid place-items-center">
        <i class="fa-solid fa-users"></i>
      </div>
      <div>
        <p class="text-blue-100 text-sm">Total Pelanggan</p>
        <span class="text-3xl font-bold">{{ number_format($totalCustomers) }}</span>
      </div>
    </div>

    {{-- Card Pelanggan Laki-laki --}}
    <div class="bg-sky-500 text-white rounded-2xl shadow-lg p-6 flex items-center gap-5">
      <div class="h-16 w-16 rounded-full bg-white/20 text-3xl grid place-items-center">
        <i class="fa-solid fa-mars"></i>
      </div>
      <div>
        <p class="text-sky-100 text-sm">Laki-laki</p>
        <span class="text-3xl font-bold">{{ number_format($maleCustomers) }}</span>
      </div>
    </div>

    {{-- Card Pelanggan Perempuan --}}
    <div class="bg-pink-500 text-white rounded-2xl shadow-lg p-6 flex items-center gap-5">
      <div class="h-16 w-16 rounded-full bg-white/20 text-3xl grid place-items-center">
        <i class="fa-solid fa-venus"></i>
      </div>
      <div>
        <p class="text-pink-100 text-sm">Perempuan</p>
        <span class="text-3xl font-bold">{{ number_format($femaleCustomers) }}</span>
      </div>
    </div>
  </div>

  {{-- ===== Toolbar ===== --}}
  <div class="mb-6">
    <form method="GET" action="{{ route('admin.customers.index') }}"
          class="bg-white rounded-2xl border border-slate-200 shadow-sm p-4 flex flex-col md:flex-row md:items-center gap-3">
      <div class="relative flex-1">
        <input type="text" name="q" value="{{ $q }}" placeholder="Cari nama atau no. telepon…"
               class="w-full h-12 pl-11 pr-4 rounded-xl border border-slate-300 bg-slate-50 focus:bg-white focus:ring-2 focus:ring-gold-leaf">
        <span class="absolute inset-y-0 left-0 w-10 grid place-items-center text-slate-400">
          <i class="fa-solid fa-magnifying-glass"></i>
        </span>
      </div>

      <div class="flex gap-2">
        <a href="{{ route('admin.customers.create') }}"
           class="h-12 px-5 rounded-xl bg-gold-leaf text-dark-shrine font-bold inline-flex items-center justify-center shadow hover:brightness-95">
          <i class="fa-solid fa-user-plus mr-2"></i> Tambah
        </a>
        @if($q)
          <a href="{{ route('admin.customers.index') }}"
             class="h-12 px-4 rounded-xl border border-slate-300 bg-white text-slate-700 inline-flex items-center justify-center hover:bg-slate-50">
            Reset
          </a>
        @endif
      </div>
    </form>
  </div>

  {{-- ... (sisa kode tidak berubah, sama seperti sebelumnya) ... --}}
  @if($customers->count())
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 2xl:grid-cols-4 gap-6">
      @foreach($customers as $c)
        <article
          class="group relative bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden hover:shadow-2xl hover:-translate-y-0.5 transition-all">
          <div class="absolute inset-x-0 top-0 h-1 bg-gradient-to-r from-gold-leaf/60 via-amber-300 to-yellow-400 opacity-0 group-hover:opacity-100 transition"></div>
          <div class="p-5">
            <div class="flex items-start justify-between gap-4 mb-3">
              <div class="flex items-center gap-3 min-w-0">
                <div class="h-12 w-12 rounded-xl bg-amber-50 text-amber-700 ring-1 ring-amber-200 grid place-items-center font-bold">
                  {{ strtoupper(mb_substr($c->name,0,1,'UTF-8')) }}
                </div>
                <div class="min-w-0">
                  <h3 class="font-semibold text-slate-900 text-base truncate">{{ $c->name }}</h3>
                  <div class="mt-1 text-[13px] text-slate-600 flex items-center gap-2">
                    <i class="fa-solid fa-phone text-slate-400"></i>
                    <span class="truncate">{{ $c->phone }}</span>
                  </div>
                </div>
              </div>
              @if($c->is_member)
                <span class="shrink-0 inline-flex items-center px-3 py-1 rounded-full text-xs font-medium bg-emerald-50 text-emerald-700 ring-1 ring-emerald-200">
                  <i class="fa-solid fa-star text-[10px] mr-1"></i> Member
                </span>
              @endif
            </div>
            <div class="border-t border-slate-100 my-3"></div>
            <div class="flex flex-wrap items-center gap-2.5 mb-1">
              @if($c->gender)
                <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-lg bg-slate-50 ring-1 ring-slate-200 text-slate-700 text-xs">
                  <i class="fa-solid fa-venus-mars"></i>
                  {{ $c->gender === 'L' ? 'Laki-laki' : 'Perempuan' }}
                </span>
              @endif
              <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-lg bg-slate-50 ring-1 ring-slate-200 text-slate-700 text-xs">
                <i class="fa-regular fa-clock"></i>
                {{ optional($c->created_at)->format('d M Y') }}
              </span>
            </div>
            <div class="mt-5 flex items-center gap-2">
              <a href="{{ route('admin.customers.show',$c) }}"
                 class="flex-1 h-10 rounded-lg bg-slate-50 text-slate-700 hover:bg-slate-100 inline-flex items-center justify-center gap-2 text-sm font-medium">
                <i class="fa-regular fa-eye"></i> Detail
              </a>
              <a href="{{ route('admin.customers.edit',$c) }}"
                 class="flex-1 h-10 rounded-lg bg-slate-50 text-slate-700 hover:bg-slate-100 inline-flex items-center justify-center gap-2 text-sm font-medium">
                <i class="fa-solid fa-pen"></i> Edit
              </a>
              <form action="{{ route('admin.customers.destroy',$c) }}" method="POST"
                    class="flex-1 js-delete-form"
                    data-name="{{ $c->name }}">
                @csrf @method('DELETE')
                <button type="submit"
                        class="w-full h-10 rounded-lg bg-rose-50 text-rose-600 hover:bg-rose-100 inline-flex items-center justify-center gap-2 text-sm font-medium">
                  <i class="fa-solid fa-trash"></i> Hapus
                </button>
              </form>
            </div>
          </div>
        </article>
      @endforeach
    </div>
    <div class="mt-8 flex items-center justify-between bg-white rounded-xl border border-slate-200 shadow-sm p-4">
      <div class="text-sm text-slate-600">
        Menampilkan
        <span class="font-semibold text-slate-900">{{ $customers->firstItem() }}</span>–<span class="font-semibold text-slate-900">{{ $customers->lastItem() }}</span>
        dari <span class="font-semibold text-slate-900">{{ $customers->total() }}</span> data
      </div>
      <div>
        {{ $customers->onEachSide(1)->links() }}
      </div>
    </div>
  @else
    <div class="bg-white rounded-2xl border border-slate-200 p-16 text-center">
      <div class="mx-auto w-16 h-16 rounded-full bg-slate-100 grid place-items-center text-slate-400 text-2xl">
        <i class="fa-regular fa-address-book"></i>
      </div>
      <h3 class="mt-4 text-xl font-semibold text-slate-900">Belum ada pelanggan</h3>
      <p class="text-slate-600 mt-1">Tambahkan data pelanggan untuk mulai membangun database pelanggan Anda.</p>
      <a href="{{ route('admin.customers.create') }}"
         class="mt-6 inline-flex items-center justify-center h-11 px-6 rounded-xl bg-gold-leaf text-dark-shrine font-bold shadow hover:brightness-95">
        <i class="fa-solid fa-user-plus mr-2"></i> Tambah Pelanggan
      </a>
    </div>
  @endif
@endsection

@push('scripts')
  @if(session('success'))
    <script>
      Swal.fire({icon:'success',title:'Berhasil',text:@json(session('success')),timer:1600,showConfirmButton:false,toast:true,position:'top-end'});
    </script>
  @endif

  <script>
    document.querySelectorAll('.js-delete-form').forEach(form => {
      form.addEventListener('submit', function(e){
        e.preventDefault();
        const name = this.dataset.name || 'pelanggan';
        Swal.fire({
          icon: 'warning',
          title: 'Hapus Data?',
          html: `Data <b>${name}</b> akan dihapus permanen.`,
          showCancelButton: true,
          confirmButtonText: '<i class="fa-solid fa-trash mr-2"></i>Ya, hapus',
          cancelButtonText: 'Batal',
          confirmButtonColor: '#dc2626',
          cancelButtonColor: '#64748b',
          reverseButtons: true
        }).then(res => { if (res.isConfirmed) this.submit(); });
      });
    });
  </script>
@endpush
