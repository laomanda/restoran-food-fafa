<?php
// app/Http/Controllers/Waiter/FloorController.php
namespace App\Http\Controllers\Waiter;

use App\Http\Controllers\Controller;
use App\Models\Table;
use App\Models\Order;
use Illuminate\Http\Request;

class FloorController extends Controller
{
    public function index(Request $r)
    {
        $status  = (string) $r->query('status','');        // 'tersedia' | 'terisi' | 'dibooking' | ''
        $q       = trim((string) $r->query('q',''));       // cari kode/nama meja
        $minCap  = (int) $r->query('min_cap', 0);

        $tables = Table::query()
            ->when($status !== '', fn($x)=>$x->where('status',$status))
            ->when($q !== '', fn($x)=>$x->where(function($w) use($q){
                $w->where('code','like',"%{$q}%")->orWhere('name','like',"%{$q}%");
            }))
            ->when($minCap > 0, fn($x)=>$x->where('capacity','>=',$minCap))
            ->orderBy('code')
            ->get(['id','code','name','capacity','status']);

        // Info cepat: berapa meja per status (untuk badge di filter bar)
        $statCounts = Table::selectRaw('status, COUNT(*) as c')
            ->groupBy('status')->pluck('c','status');

        // Cek meja yang “sedang dipakai waiter ini” (opsional, highlight)
        $myOpenTableIds = Order::where('waiter_id', auth()->id())
            ->whereIn('status',['draft','in_progress'])
            ->pluck('table_id')
            ->unique();

        return view('waiter.floor.index', compact('tables','statCounts','status','q','minCap','myOpenTableIds'));
    }
}
