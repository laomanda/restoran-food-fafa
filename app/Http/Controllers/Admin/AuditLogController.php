<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;

class AuditLogController extends Controller
{
    public function index()
    {
        // Aman: kalau AuditLog belum ada, tampilkan halaman kosong
        if (!class_exists(AuditLog::class)) {
            $logs = collect(); // view tetap jalan
            $paginator = new \Illuminate\Pagination\LengthAwarePaginator([], 0, 30);
            return view('admin.audit-logs.index', ['logs' => $paginator]);
        }

        $logs = AuditLog::query()
            ->with('user:id,name')
            ->latest()
            ->paginate(30);

        return view('admin.audit-logs.index', compact('logs'));
    }
}
