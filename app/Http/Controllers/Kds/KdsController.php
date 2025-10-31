<?php

namespace App\Http\Controllers\Kds;

use App\Http\Controllers\Controller;
use App\Models\{KdsEvent, KitchenStation, OrderItem};
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Carbon\Carbon;
use Illuminate\Validation\Rule;

class KdsController extends Controller
{
    /** Halaman utama pemilihan Station KDS */
    public function index()
    {
        $stations = KitchenStation::orderBy('name')->get(['id', 'name']);

        $counters = [];
        foreach ($stations as $st) {
            $counters[$st->id] = $this->countByStatus($st->id);
        }

        return view('kds.index', compact('stations', 'counters'));
    }

    /** Layar KDS untuk satu station */
    public function show(KitchenStation $station)
    {
        $refreshMs = 6000; // 6 detik auto-refresh
        $snapshot = $this->snapshotStation($station->id);

        return view('kds.tickets', compact('station', 'snapshot', 'refreshMs'));
    }

    /** Feed JSON untuk polling satu station */
    public function feedStation(KitchenStation $station)
    {
        $now = Carbon::now()->toIso8601String();
        $snapshot = $this->snapshotStation($station->id);

        return response()->json([
            'now' => $now,
            'lanes' => $snapshot['lanes']
        ]);
    }

    /** PATCH: Update status event KDS */
    public function updateStatus(Request $request, KdsEvent $event)
    {
        $validated = $request->validate([
            'status' => ['required', Rule::in(['queued', 'in_progress', 'done'])]
        ]);

        // Membuat event baru menjaga histori
        $newEvent = KdsEvent::create([
            'order_item_id'       => $event->order_item_id,
            'kitchen_station_id'  => $event->kitchen_station_id,
            'status'              => $validated['status'],
            'status_changed_at'   => now(),
        ]);

        return response()->json([
            'ok' => true,
            'event_id' => $newEvent->id,
            'status' => $newEvent->status
        ]);
    }

    // ================== NEW: HAPUS ==================

    /** DELETE: Hapus seluruh event KDS milik satu order_item (opsional dibatasi station) */
    public function destroyItem(OrderItem $item, Request $request)
    {
        $stationId = $request->query('station_id'); // batasi di station tertentu (opsional)
        $q = DB::table('kds_events')->where('order_item_id', $item->id);
        if ($stationId) $q->where('kitchen_station_id', (int)$stationId);
        $deleted = $q->delete();

        return response()->json(['ok' => true, 'deleted' => (int)$deleted]);
    }

    /** DELETE: Bersihkan yang Selesai & sudah tua (default ≥24 jam), per station (opsional) */
    public function clearDone(Request $request)
    {
        $hours = max(1, (int)$request->query('older_hours', 24));
        $stationId = $request->query('station_id');
        $cutoff = now()->subHours($hours)->toDateTimeString();

        // latest event per (item,station)
        $base = DB::table('kds_events')
            ->when($stationId, fn($x) => $x->where('kitchen_station_id', (int)$stationId));

        $sub = $base->select('order_item_id','kitchen_station_id', DB::raw('MAX(COALESCE(status_changed_at, created_at)) as last_ts'))
            ->groupBy('order_item_id','kitchen_station_id');

        $pairs = DB::table('kds_events as e')
            ->joinSub($sub, 'x', function($j){
                $j->on('e.order_item_id','=','x.order_item_id')
                  ->on('e.kitchen_station_id','=','x.kitchen_station_id')
                  ->whereRaw('COALESCE(e.status_changed_at, e.created_at) = x.last_ts');
            })
            ->when($stationId, fn($x)=>$x->where('e.kitchen_station_id',(int)$stationId))
            ->where('e.status','done')
            ->whereRaw('COALESCE(e.status_changed_at, e.created_at) <= ?', [$cutoff])
            ->get(['e.order_item_id','e.kitchen_station_id']);

        $deleted = 0;
        foreach ($pairs as $p) {
            $q = DB::table('kds_events')->where('order_item_id', $p->order_item_id);
            if ($stationId) $q->where('kitchen_station_id', $p->kitchen_station_id);
            $deleted += $q->delete();
        }

        return response()->json(['ok'=>true, 'deleted'=>(int)$deleted, 'older_hours'=>$hours]);
    }

    // ================= Helper Methods ================

    /** Hitung jumlah tiket per status (berdasar event TERAKHIR per item) */
    private function countByStatus(int $stationId): array
    {
        $latest = $this->latestEventBaseQuery($stationId)
            ->select('e.status', DB::raw('COUNT(*) as c'))
            ->whereIn('e.status', ['queued', 'in_progress', 'done'])
            ->groupBy('e.status')
            ->pluck('c', 'status')
            ->all();

        return [
            'queued'      => (int)($latest['queued'] ?? 0),
            'in_progress' => (int)($latest['in_progress'] ?? 0),
            'done'        => (int)($latest['done'] ?? 0),
        ];
    }

    /** Snapshot station: lanes (queued/in_progress/done) berisi kartu */
    private function snapshotStation(int $stationId): array
    {
        $rows = $this->latestEventBaseQuery($stationId)
            ->join('order_items as oi', 'oi.id', '=', 'e.order_item_id')
            ->join('orders as o', 'o.id', '=', 'oi.order_id')
            ->leftJoin('menus as m', 'm.id', '=', 'oi.menu_id')
            ->leftJoin('tables as t', 't.id', '=', 'o.table_id')
            ->whereIn('e.status', ['queued', 'in_progress', 'done'])
            ->orderBy('e.status')
            ->orderBy('e.status_changed_at')
            ->get([
                'e.id as event_id',
                'e.status as status',
                'e.status_changed_at as changed_at',
                'oi.id as item_id',
                'oi.qty as qty',
                'oi.note as note',
                'm.name as menu',
                'o.order_no as order_no',
                't.code as table_code',
                'o.ordered_at as placed_at',
            ]);

        $lanes = ['queued' => [], 'in_progress' => [], 'done' => []];

        $now = Carbon::now();
        foreach ($rows as $r) {
            if (!isset($lanes[$r->status])) continue;

            $placed  = Carbon::parse($r->placed_at ?? $now);
            $changed = Carbon::parse($r->changed_at ?? $now);
            $elapsed = max(0, $now->diffInSeconds($placed));

            $lanes[$r->status][] = [
                'item_id'   => (int) $r->item_id,            // <-- penting untuk delete
                'id'        => (int) $r->item_id,            // backward-compat
                'event_id'  => (int) $r->event_id,           // untuk update status
                'qty'       => (int) $r->qty,
                'menu'      => (string)($r->menu ?? ('Menu #' . $r->item_id)),
                'note'      => (string)($r->note ?? ''),
                'table'     => (string)($r->table_code ?? '—'),
                'order_no'  => (string)($r->order_no ?? ''),
                'status'    => (string) $r->status,
                'placed_at' => $placed->toIso8601String(),
                'changed_at'=> $changed->toIso8601String(),
                'started_at'=> $r->status === 'in_progress' ? $changed->toIso8601String() : null,
                'elapsed'   => $elapsed,
            ];
        }

        foreach (['queued', 'in_progress'] as $k) {
            usort($lanes[$k], fn($a, $b) => strcmp($a['placed_at'], $b['placed_at']));
        }
        usort($lanes['done'], fn($a, $b) => strcmp($b['changed_at'], $a['changed_at']));
        $lanes['done'] = array_slice($lanes['done'], 0, 12);

        return ['lanes' => $lanes];
    }

    /** Subquery untuk mengambil event TERAKHIR per (order_item_id, station) */
    private function latestEventBaseQuery(int $stationId)
    {
        $sq = DB::table('kds_events')
            ->select('order_item_id', DB::raw('MAX(COALESCE(status_changed_at, created_at)) as max_changed'))
            ->where('kitchen_station_id', $stationId)
            ->groupBy('order_item_id');

        return DB::table('kds_events as e')
            ->joinSub($sq, 'latest_events', function ($join) {
                $join->on('e.order_item_id', '=', 'latest_events.order_item_id')
                     ->whereRaw('COALESCE(e.status_changed_at, e.created_at) = latest_events.max_changed');
            })
            ->where('e.kitchen_station_id', $stationId);
    }

    /** Feed JSON untuk polling semua station (untuk admin dashboard) */
    public function feedAll()
    {
        $stations = KitchenStation::orderBy('name')->get(['id', 'name']);
        $now = Carbon::now()->toIso8601String();

        $stationsData = [];
        foreach ($stations as $station) {
            $snapshot = $this->snapshotStation($station->id);
            $stationsData[] = [
                'station' => [
                    'id' => $station->id,
                    'name' => $station->name,
                ],
                'lanes' => $snapshot['lanes']
            ];
        }

        return response()->json([
            'now' => $now,
            'stations' => $stationsData
        ]);
    }
}
