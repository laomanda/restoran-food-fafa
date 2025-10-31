<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\StoreSetting;
use App\Models\AuditLog;
use Illuminate\Http\Request;

class SettingsController extends Controller
{
    public function store()
    {
        $s = StoreSetting::current(); // pastikan model punya method current()
        return view('admin.settings.store', compact('s'));
    }

    public function open(Request $request)
    {
        $s = StoreSetting::current();
        $s->update(['is_open' => true, 'closed_reason' => null]);

        if (class_exists(AuditLog::class)) {
            AuditLog::create([
                'user_id' => auth()->id(),
                'action'  => 'store.open',
                'meta'    => ['from' => 'admin'],
            ]);
        }

        return back()->with('success','Restoran dibuka.');
    }

    public function close(Request $request)
    {
        $data = $request->validate(['reason' => ['nullable','string','max:200']]);

        $s = StoreSetting::current();
        $s->update(['is_open' => false, 'closed_reason' => $data['reason'] ?? null]);

        if (class_exists(AuditLog::class)) {
            AuditLog::create([
                'user_id' => auth()->id(),
                'action'  => 'store.close',
                'meta'    => ['reason' => $data['reason'] ?? null, 'from' => 'admin'],
            ]);
        }

        return back()->with('success','Restoran ditutup sementara.');
    }
}
