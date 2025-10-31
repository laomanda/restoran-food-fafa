@php
  $mins = intval(($it['elapsed'] ?? 0)/60);
  $badge = $mins>=20 ? 'text-rose-600' : ($mins>=10 ? 'text-amber-600' : 'text-slate-600');
  $stationId = $stationId ?? ($station->id ?? null);
@endphp
<article class="rounded-xl border border-slate-200 bg-white shadow-sm overflow-hidden">
  <div class="p-3">
    <div class="flex items-start justify-between gap-3">
      <div class="min-w-0">
        <div class="flex items-center gap-2">
          <span class="inline-flex items-center justify-center h-6 px-2 rounded-lg bg-slate-900 text-white text-xs font-bold">{{ $it['qty'] }}x</span>
          <div class="font-semibold text-slate-900 truncate">{{ $it['menu'] }}</div>
        </div>
        <div class="mt-1 text-sm text-slate-600">
          <i class="fa-solid fa-chair mr-1"></i>Meja <span class="font-medium">{{ $it['table'] }}</span>
          <span class="mx-2">•</span>
          <i class="fa-regular fa-hashtag mr-1"></i>{{ $it['order_no'] ?? '' }}
        </div>
        @if(!empty($it['note']))
          <div class="mt-1 text-xs text-slate-500"><i class="fa-regular fa-note-sticky mr-1"></i>{{ $it['note'] }}</div>
        @endif
      </div>
      <div class="text-right">
        <div class="text-xs {{ $badge }}">~ {{ $mins }} mnt</div>
      </div>
    </div>
    <div class="mt-3 pt-3 border-t border-slate-100 flex items-center justify-end gap-2">
      @php
        // route2 dari parent
        $updateRoute = $updateRoute ?? route('admin.kds.events.update', 0);
        $deleteRoute = $deleteRoute ?? route('admin.kds.items.destroy', 0);
        $itemId = $it['item_id'] ?? $it['id'] ?? null;
      @endphp

      @if(($it['status'] ?? '') === 'queued')
        <button class="h-8 px-3 rounded-lg bg-sky-600 text-white hover:bg-sky-700 text-xs font-medium"
          onclick="kdsAction('{{ $updateRoute }}'.replace('/0','/{{ $it['event_id'] }}'), 'in_progress')">
          <i class="fa-solid fa-play mr-1"></i> Mulai
        </button>
      @elseif(($it['status'] ?? '') === 'in_progress')
        <button class="h-8 px-3 rounded-lg bg-emerald-600 text-white hover:bg-emerald-700 text-xs font-medium"
          onclick="kdsAction('{{ $updateRoute }}'.replace('/0','/{{ $it['event_id'] }}'), 'done')">
          <i class="fa-solid fa-check mr-1"></i> Selesai
        </button>
      @else
        <button class="h-8 px-3 rounded-lg bg-amber-600 text-white hover:bg-amber-700 text-xs font-medium"
          onclick="kdsAction('{{ $updateRoute }}'.replace('/0','/{{ $it['event_id'] }}'), 'queued')">
          <i class="fa-solid fa-rotate-left mr-1"></i> Recall
        </button>
      @endif

      {{-- Hapus --}}
      @if($itemId && $stationId)
        <button class="h-8 px-3 rounded-lg bg-rose-600 text-white hover:bg-rose-700 text-xs font-medium"
          onclick="kdsDelete('{{ $deleteRoute }}', {{ $itemId }}, {{ $stationId }})">
          <i class="fa-solid fa-trash mr-1"></i> Hapus
        </button>
      @endif
    </div>
  </div>
</article>
