@extends('layouts.admin')
@section('title','Pengaturan • Status Toko')
@section('header','Pengaturan • Status Toko')

@section('content')
<div class="max-w-3xl mx-auto">
  <div class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden">
    <div class="p-6 border-b border-slate-100">
      <h2 class="text-lg font-semibold">Status Restoran</h2>
      <p class="text-slate-600 mt-1">Kelola buka/tutup dan alasan penutupan.</p>
    </div>

    <div class="p-6 space-y-5">
      <div class="flex items-center justify-between gap-4 flex-wrap">
        <div>
          <div class="text-sm text-slate-500">Status saat ini</div>
          @if($s->is_open)
            <div class="inline-flex items-center gap-2 px-3 py-1.5 rounded-lg bg-emerald-50 text-emerald-700 ring-1 ring-emerald-200 m-2">
              <i class="fa-solid fa-circle-check"></i> Buka
            </div>
          @else
            <div class="inline-flex items-center gap-2 px-3 py-1.5 rounded-lg bg-rose-50 text-rose-700 ring-1 ring-rose-200">
              <i class="fa-solid fa-circle-xmark"></i> Tutup
            </div>
            @if($s->closed_reason)
              <div class="mt-2 text-sm text-slate-600">
                <i class="fa-regular fa-note-sticky mr-1"></i> Alasan: {{ $s->closed_reason }}
              </div>
            @endif
          @endif
        </div>

        <div class="flex items-center gap-3">
          <form action="{{ route('admin.settings.store.open') }}" method="POST">
            @csrf
            <button class="h-10 px-5 rounded-lg bg-emerald-600 text-white hover:bg-emerald-700 inline-flex items-center justify-center">
              <i class="fa-solid fa-unlock mr-2"></i> Buka
            </button>
          </form>

          <form action="{{ route('admin.settings.store.close') }}" method="POST" id="closeForm">
            @csrf
            <input type="hidden" name="reason" id="reasonInput">
            <button type="button" onclick="askReason()"
              class="h-10 px-5 rounded-lg bg-rose-50 text-rose-600 hover:bg-rose-100 inline-flex items-center justify-center">
              <i class="fa-solid fa-lock mr-2"></i> Tutup
            </button>
          </form>
        </div>
      </div>
    </div>
  </div>
</div>
@endsection

@push('scripts')
<script>
function askReason(){
  Swal.fire({
    title: 'Tutup restoran?',
    input: 'text',
    inputPlaceholder: 'Alasan (opsional)',
    showCancelButton: true,
    confirmButtonText: 'Tutup',
    confirmButtonColor: '#dc2626',
    cancelButtonText: 'Batal',
  }).then(res=>{
    if(res.isConfirmed){
      document.getElementById('reasonInput').value = res.value || '';
      document.getElementById('closeForm').submit();
    }
  });
}
@if(session('success'))
  Swal.fire({icon:'success',title:@json(session('success')),timer:1500,showConfirmButton:false});
@endif
</script>
@endpush
