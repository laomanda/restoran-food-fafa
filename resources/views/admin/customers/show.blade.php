@extends('layouts.admin')
@section('title','Detail Pelanggan')
@section('header','Detail Pelanggan')

@section('content')
<div class="max-w-3xl mx-auto">
  <div class="bg-white rounded-xl border border-slate-200 shadow-sm overflow-hidden">
    <div class="p-6 border-b border-slate-100 flex items-start justify-between">
      <div>
        <h2 class="text-xl font-semibold text-slate-900">{{ $customer->name }}</h2>
        <p class="text-slate-600">{{ $customer->phone }}</p>
      </div>
      <div class="flex items-center gap-2">
        @if($customer->is_member)
          <span class="inline-flex items-center px-2.5 py-1 rounded-full text-xs font-medium bg-emerald-50 text-emerald-700 ring-1 ring-emerald-200">
            <i class="fa-solid fa-star text-[10px] mr-1"></i> Member
          </span>
        @endif
        @if($customer->gender)
          <span class="inline-flex items-center px-2.5 py-1 rounded-full text-xs font-medium bg-slate-100 text-slate-700 ring-1 ring-slate-200">
            {{ $customer->gender === 'L' ? 'Laki-laki' : 'Perempuan' }}
          </span>
        @endif
      </div>
    </div>

    <div class="p-6 space-y-4">
      <div>
        <div class="text-sm text-slate-500">Alamat</div>
        <div class="mt-1 text-slate-800 whitespace-pre-line">
          {{ $customer->address ?? '—' }}
        </div>
      </div>
      <div class="text-sm text-slate-500">
        Dibuat: <span class="text-slate-800">{{ optional($customer->created_at)->format('d M Y H:i') }}</span>
        <span class="mx-2">•</span>
        Diperbarui: <span class="text-slate-800">{{ optional($customer->updated_at)->format('d M Y H:i') }}</span>
      </div>
    </div>

    <div class="px-6 py-4 bg-slate-50 border-t border-slate-200 flex items-center justify-between">
      <a href="{{ route('admin.customers.index') }}"
         class="h-10 px-5 rounded-lg border border-slate-300 bg-white text-slate-700 hover:bg-slate-50 inline-flex items-center justify-center">
        Kembali
      </a>
      <div class="flex gap-2">
        <a href="{{ route('admin.customers.edit',$customer) }}"
           class="h-10 px-5 rounded-lg border border-slate-300 bg-white text-slate-700 hover:bg-slate-50 inline-flex items-center justify-center">
          Edit
        </a>
        <form action="{{ route('admin.customers.destroy',$customer) }}" method="POST" onsubmit="return confirm('Hapus pelanggan ini?')">
          @csrf @method('DELETE')
          <button type="submit"
            class="h-10 px-5 rounded-lg bg-rose-50 text-rose-600 hover:bg-rose-100 inline-flex items-center justify-center">
            Hapus
          </button>
        </form>
      </div>
    </div>
  </div>
</div>
@endsection
