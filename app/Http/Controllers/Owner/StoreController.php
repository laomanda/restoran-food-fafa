<?php

namespace App\Http\Controllers\Owner;

use App\Http\Controllers\Controller;
use App\Models\StoreSetting;
use Illuminate\Http\Request;

class StoreController extends Controller
{
    public function open(Request $r)
    {
        $s = StoreSetting::current();
        $s->is_open = true;
        $s->closed_reason = null;
        $s->save();
        return back()->with('success','Toko dibuka.');
    }
    public function close(Request $r)
    {
        $data = $r->validate(['reason'=>['nullable','string','max:255']]);
        $s = StoreSetting::current();
        $s->is_open = false;
        $s->closed_reason = $data['reason'] ?? 'Ditutup sementara';
        $s->save();
        return back()->with('success','Toko ditutup.');
    }
}
