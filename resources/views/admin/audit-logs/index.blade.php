{{-- resources/views/admin/audit-logs/index.blade.php --}}
@extends('layouts.admin')
@section('title','Log Aktivitas')
@section('header','Log Aktivitas')

@section('content')
<div class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden">
  <div class="p-4 border-b border-slate-100 flex items-center justify-between">
    <h2 class="font-semibold">Riwayat Aktivitas</h2>
    <span class="text-sm text-slate-500">{{ $logs->total() }} entri</span>
  </div>

  <div class="overflow-x-auto">
    <table class="min-w-full text-sm">
      <thead class="bg-slate-50">
        <tr class="text-left text-slate-500 border-b">
          <th class="px-4 py-3">Waktu</th>
          <th class="px-4 py-3">Pengguna</th>
          <th class="px-4 py-3">Aksi</th>
          <th class="px-4 py-3">Referensi</th>
          <th class="px-4 py-3">Ringkasan</th>
        </tr>
      </thead>
      <tbody>
        @forelse($logs as $log)
          @php
            $payload = is_array($log->payload) ? $log->payload : (json_decode($log->payload ?? '[]', true) ?: []);
            // ambil beberapa field "penting" bila ada
            $important = collect($payload)->only(['code','name','email','role','status','is_active','show_on_landing','menu_id','price','value','type'])->all();
            $summary = $important ? json_encode($important, JSON_UNESCAPED_UNICODE) : \Illuminate\Support\Str::limit(json_encode($payload, JSON_UNESCAPED_UNICODE), 120);
            $ref     = $log->reference_type ? class_basename($log->reference_type).'#'.$log->reference_id : '—';
          @endphp
          <tr class="border-b last:border-b-0">
            <td class="px-4 py-3 whitespace-nowrap">{{ optional($log->created_at)->format('d M Y H:i') }}</td>
            <td class="px-4 py-3 whitespace-nowrap">{{ $log->user->name ?? '—' }}</td>
            <td class="px-4 py-3">
              <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-xs bg-slate-100 text-slate-700">
                <i class="fa-solid fa-bolt"></i> {{ $log->action }}
              </span>
            </td>
            <td class="px-4 py-3 whitespace-nowrap">{{ $ref }}</td>
            <td class="px-4 py-3">
              <code class="text-xs bg-slate-50 px-2 py-1 rounded">{{ $summary }}</code>
            </td>
          </tr>
        @empty
          <tr><td colspan="5" class="px-4 py-8 text-center text-slate-500">Belum ada aktivitas.</td></tr>
        @endforelse
      </tbody>
    </table>
  </div>

  <div class="p-4 border-t">
    {{ $logs->links() }}
  </div>
</div>
@endsection
