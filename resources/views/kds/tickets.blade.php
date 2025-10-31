@extends('layouts.app')
@section('title','Layar KDS')
@section('header','KDS • Layar Station')

@php
  $badge = [
    'queued'      => 'bg-amber-50 text-amber-700 ring-amber-200',
    'in_progress' => 'bg-sky-50 text-sky-700 ring-sky-200',
    'done'        => 'bg-emerald-50 text-emerald-700 ring-emerald-200',
  ];

  $userRole = auth()->user()->role;
  if ($userRole === 'administrator') {
    $backRoute   = route('admin.kds.index');
    $feedRoute   = route('admin.kds.tickets.feed', $station);
    $updateRoute = route('admin.kds.events.update', 0);  // placeholder /0
    $deleteRoute = route('admin.kds.items.destroy', 0);  // placeholder /0
    $clearRoute  = route('admin.kds.done.clear');
  } elseif ($userRole === 'waiter') {
    $backRoute   = route('waiter.kds.index');
    $feedRoute   = route('waiter.kds.tickets.feed', $station);
    $updateRoute = route('waiter.kds.events.update', 0);
    $deleteRoute = route('waiter.kds.items.destroy', 0);
    $clearRoute  = route('waiter.kds.done.clear');
  } elseif ($userRole === 'kasir') {
    $backRoute   = route('pos.kds.index');
    $feedRoute   = route('pos.kds.tickets.feed', $station);
    $updateRoute = route('pos.kds.events.update', 0);
    $deleteRoute = route('pos.kds.items.destroy', 0);
    $clearRoute  = route('pos.kds.done.clear');
  } else {
    $backRoute   = route('admin.kds.index');
    $feedRoute   = route('admin.kds.tickets.feed', $station);
    $updateRoute = route('admin.kds.events.update', 0);
    $deleteRoute = route('admin.kds.items.destroy', 0);
    $clearRoute  = route('admin.kds.done.clear');
  }

  $stationId = $station->id;
@endphp

@section('content')
<div x-data="kdsBoard()" x-init="init()" class="space-y-4">
  <div class="max-w-7xl mx-auto">
    <div class="flex items-center justify-between mb-2">
      <div class="flex items-center gap-3">
        <a href="{{ $backRoute }}" class="inline-flex items-center h-10 px-3 rounded-lg border border-slate-300 bg-white hover:bg-slate-50">
          <i class="fa-solid fa-arrow-left mr-2"></i> Kembali
        </a>
        <h1 class="text-2xl font-bold">KDS • {{ $station->name }}</h1>
      </div>
      <div class="flex items-center gap-3">
        <button onclick="kdsClearDone('{{ $clearRoute }}', {{ $stationId }}, 24)"
          class="h-10 px-3 rounded-lg bg-emerald-600 text-white hover:bg-emerald-700 text-sm font-medium">
          <i class="fa-solid fa-broom mr-1"></i> Bersihkan yang Selesai (≥24 jam)
        </button>
        <div class="text-sm text-slate-600">
          Auto: <span x-text="(intervalMs/1000)+'s'"></span>
          <span class="mx-2">•</span>
          Terakhir: <span x-text="lastAt? new Date(lastAt).toLocaleTimeString('id-ID') : '-'"></span>
        </div>
      </div>
    </div>

    <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
      <section class="bg-white rounded-2xl border border-slate-200 overflow-hidden flex flex-col">
        <header class="px-4 py-2 border-b border-slate-100 flex items-center justify-between">
          <div class="font-semibold">Menunggu</div>
          <span class="text-xs px-2 py-0.5 rounded-lg ring-1 {{ $badge['queued'] }}" x-text="laneCount('queued') + ' item'"></span>
        </header>
        <div class="p-4 space-y-3 flex-1" id="lane-queued">
          @foreach(($snapshot['lanes']['queued'] ?? []) as $it)
            {!! view('kds._card',[
              'it'=>$it,
              'updateRoute'=>$updateRoute,
              'deleteRoute'=>$deleteRoute,
              'stationId'=>$stationId
            ])->render() !!}
          @endforeach
        </div>
      </section>

      <section class="bg-white rounded-2xl border border-slate-200 overflow-hidden flex flex-col">
        <header class="px-4 py-2 border-b border-slate-100 flex items-center justify-between">
          <div class="font-semibold">Dimasak</div>
          <span class="text-xs px-2 py-0.5 rounded-lg ring-1 {{ $badge['in_progress'] }}" x-text="laneCount('in_progress') + ' item'"></span>
        </header>
        <div class="p-4 space-y-3 flex-1" id="lane-in_progress">
          @foreach(($snapshot['lanes']['in_progress'] ?? []) as $it)
            {!! view('kds._card',[
              'it'=>$it,
              'updateRoute'=>$updateRoute,
              'deleteRoute'=>$deleteRoute,
              'stationId'=>$stationId
            ])->render() !!}
          @endforeach
        </div>
      </section>

      <section class="bg-white rounded-2xl border border-slate-200 overflow-hidden flex flex-col">
        <header class="px-4 py-2 border-b border-slate-100 flex items-center justify-between">
          <div class="font-semibold">Selesai</div>
          <span class="text-xs px-2 py-0.5 rounded-lg ring-1 {{ $badge['done'] }}" x-text="laneCount('done') + ' item'"></span>
        </header>
        <div class="p-4 space-y-3 flex-1" id="lane-done">
          @foreach(($snapshot['lanes']['done'] ?? []) as $it)
            {!! view('kds._card',[
              'it'=>$it,
              'updateRoute'=>$updateRoute,
              'deleteRoute'=>$deleteRoute,
              'stationId'=>$stationId
            ])->render() !!}
          @endforeach
        </div>
      </section>
    </div>
  </div>
</div>

@push('scripts')
  {{-- SweetAlert2 --}}
  <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>

  <script>
  function kdsBoard(){
    return {
      stationId: {{ $stationId }},
      intervalMs: {{ (int)($refreshMs ?? 6000) }},
      lastAt: null,
      data: {queued:[],in_progress:[],done:[]},
      timer:null,
      feedUrl: @json($feedRoute),
      updateRoute: @json($updateRoute), // .../events/0/status
      deleteRoute: @json($deleteRoute), // .../items/0

      init(){
        this.refresh();
        this.timer = setInterval(()=>this.refresh(), this.intervalMs);
        document.addEventListener('visibilitychange', () => {
          if (document.hidden) { if(this.timer) clearInterval(this.timer); }
          else { this.refresh(); this.timer = setInterval(()=>this.refresh(), this.intervalMs); }
        });
      },

      laneCount(k){ return (this.data[k]||[]).length; },

      cardHTML(it){
        const secs  = it.elapsed || 0;
        const mins  = Math.floor(secs/60);
        const badge = mins >= 20 ? 'text-rose-600' : (mins>=10 ? 'text-amber-600' : 'text-slate-600');

        const note = it.note ? `<div class="mt-1 text-xs text-slate-500"><i class="fa-regular fa-note-sticky mr-1"></i>${this.escape(it.note)}</div>` : '';

        const btnStart =
          `<button class="h-8 px-3 rounded-lg bg-sky-600 text-white hover:bg-sky-700"
             onclick="kdsAction('${this.urlUpdate(it.event_id)}','in_progress')">
             <i class='fa-solid fa-play mr-1'></i> Mulai</button>`;

        const btnDone =
          `<button class="h-8 px-3 rounded-lg bg-emerald-600 text-white hover:bg-emerald-700"
             onclick="kdsAction('${this.urlUpdate(it.event_id)}','done')">
             <i class='fa-solid fa-check mr-1'></i> Selesai</button>`;

        const btnRecall =
          `<button class="h-8 px-3 rounded-lg bg-amber-600 text-white hover:bg-amber-700"
             onclick="kdsAction('${this.urlUpdate(it.event_id)}','queued')">
             <i class='fa-solid fa-rotate-left mr-1'></i> Recall</button>`;

        const itemId = it.item_id || it.id;
        const btnDelete =
          (itemId ? `<button class="h-8 px-3 rounded-lg bg-rose-600 text-white hover:bg-rose-700"
             onclick="kdsDelete('${this.deleteRoute}', ${itemId}, ${this.stationId})">
             <i class='fa-solid fa-trash mr-1'></i> Hapus</button>` : '');

        let actions = '';
        if (it.status === 'queued') actions = btnStart + ' ' + btnDelete;
        else if (it.status === 'in_progress') actions = btnDone + ' ' + btnDelete;
        else actions = btnRecall + ' ' + btnDelete;

        return `
        <article class="rounded-xl border border-slate-200 bg-white shadow-sm overflow-hidden">
          <div class="p-3">
            <div class="flex items-start justify-between gap-3">
              <div class="min-w-0">
                <div class="flex items-center gap-2">
                  <span class="inline-flex items-center justify-center h-6 px-2 rounded-lg bg-slate-900 text-white text-xs font-bold">${it.qty}x</span>
                  <div class="font-semibold text-slate-900 truncate">${this.escape(it.menu)}</div>
                </div>
                <div class="mt-1 text-sm text-slate-600">
                  <i class="fa-solid fa-chair mr-1"></i>Meja <span class="font-medium">${this.escape(it.table)}</span>
                  <span class="mx-2">•</span>
                  <i class="fa-regular fa-hashtag mr-1"></i>${this.escape(it.order_no || '')}
                </div>
                ${note}
              </div>
              <div class="text-right">
                <div class="text-xs ${badge}">~ ${mins} mnt</div>
              </div>
            </div>
            <div class="mt-3 pt-3 border-t border-slate-100 flex items-center justify-end gap-2">
              ${actions}
            </div>
          </div>
        </article>`;
      },

      render(){
        const lanes = ['queued','in_progress','done'];
        for(const k of lanes){
          const el = document.getElementById('lane-'+k);
          if(!el) continue;
          el.innerHTML = (this.data[k]||[]).map(it=>this.cardHTML(it)).join('');
        }
      },

      refresh(){
        fetch(this.feedUrl, {headers:{'Accept':'application/json'}, cache:'no-store'})
          .then(r=>r.ok?r.json():Promise.reject(r))
          .then(j=>{ this.lastAt=j.now; this.data=j.lanes; this.render(); })
          .catch(()=>{ /*silent*/ });
      },

      urlUpdate(eventId){ return this.updateRoute.replace('/0', '/'+eventId); },

      escape(s){ return (''+(s||'')).replace(/[&<>"']/g,m=>({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[m])); }
    }
  }

  // ==== ACTIONS (SweetAlert) ====
  function kdsAction(url, to){
    fetch(url, {
      method: 'PATCH',
      headers: {
        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
        'Accept':'application/json',
        'Content-Type':'application/x-www-form-urlencoded'
      },
      body: new URLSearchParams({status: to})
    }).catch(()=>{ /*silent*/ });
  }

  function kdsDelete(baseUrl, itemId, stationId){
    const url = baseUrl.replace('/0','/'+itemId) + '?station_id=' + encodeURIComponent(stationId);

    Swal.fire({
      title: 'Hapus tiket ini?',
      text: 'Riwayat KDS untuk item ini (pada station ini) akan dihapus.',
      icon: 'warning',
      showCancelButton: true,
      confirmButtonText: 'Ya, hapus',
      cancelButtonText: 'Batal',
      confirmButtonColor: '#dc2626',
      reverseButtons: true
    }).then((res)=>{
      if(!res.isConfirmed) return;

      Swal.fire({ title:'Menghapus...', allowOutsideClick:false, allowEscapeKey:false, didOpen:()=>Swal.showLoading() });

      fetch(url, {
        method: 'DELETE',
        headers: {
          'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
          'Accept':'application/json'
        }
      })
      .then(r => { if(!r.ok) throw new Error('Gagal menghapus'); return r.json().catch(()=>({})); })
      .then(()=>{
        Swal.fire({ icon:'success', title:'Terhapus', timer:1000, showConfirmButton:false })
            .then(()=> location.reload());
      })
      .catch(err=>{
        Swal.fire({ icon:'error', title:'Gagal', text: err?.message || 'Tidak dapat menghapus tiket.' });
      });
    });
  }

  function kdsClearDone(clearUrl, stationId, olderHours){
    const url = clearUrl + '?station_id=' + encodeURIComponent(stationId) + '&older_hours=' + encodeURIComponent(olderHours||24);

    Swal.fire({
      title: 'Bersihkan yang selesai?',
      text: 'Semua item DONE yang lebih tua dari batas waktu akan dihapus.',
      icon: 'question',
      showCancelButton: true,
      confirmButtonText: 'Bersihkan',
      cancelButtonText: 'Batal',
      confirmButtonColor: '#059669',
      reverseButtons: true
    }).then((res)=>{
      if(!res.isConfirmed) return;

      Swal.fire({ title:'Membersihkan...', allowOutsideClick:false, allowEscapeKey:false, didOpen:()=>Swal.showLoading() });

      fetch(url, {
        method: 'DELETE',
        headers: { 'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content, 'Accept':'application/json' }
      })
      .then(r=>{ if(!r.ok) throw new Error('Gagal membersihkan'); return r.json().catch(()=>({})); })
      .then(j=>{
        Swal.fire({ icon:'success', title:`Dihapus: ${j.deleted||0}`, timer:1200, showConfirmButton:false })
            .then(()=> location.reload());
      })
      .catch(err=>{
        Swal.fire({ icon:'error', title:'Gagal', text: err?.message || 'Tidak dapat membersihkan.' });
      });
    });
  }
  </script>
@endpush
@endsection
