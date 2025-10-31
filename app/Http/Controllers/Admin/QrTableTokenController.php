<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Table;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Http\Response;
use App\Models\QrTableToken;
use SimpleSoftwareIO\QrCode\Facades\QrCode;

class QrTableTokenController extends Controller
{
    public function index()
    {
        $tokens = QrTableToken::with(['table:id,code,name'])
            ->latest()->paginate(20);

        return view('admin.qr-tokens.index', compact('tokens'));
    }

    public function create()
    {
        $tables = Table::query()->orderBy('code')->get(['id', 'code', 'name']);
        return view('admin.qr-tokens.create', compact('tables'));
    }

    public function store(Request $r)
    {
        $data = $r->validate([
            'table_id' => ['required', 'exists:tables,id'],
            'days'     => ['nullable', 'integer', 'min:1', 'max:365'],
        ]);

        // Pastikan integer & aman ketika kosong
        $days = (int) $r->input('days', 0);

        QrTableToken::create([
            'table_id'   => $data['table_id'],
            'token'      => Str::random(40),
            'expires_at' => ($r->filled('days') && $days > 0) ? now()->addDays($days) : null,
        ]);

        return redirect()
            ->route('admin.qr-tokens.index')
            ->with('success', 'Token QR meja dibuat.');
    }

    public function regenerate($id)
    {
        $row = QrTableToken::findOrFail($id);
        $row->update(['token' => Str::random(40)]);
        return back()->with('success', 'Token berhasil diperbarui.');
    }

    public function destroy($id)
    {
        QrTableToken::findOrFail($id)->delete();
        return back()->with('success', 'Token dihapus.');
    }

    /**
     * Generate SVG QR Code
     * Route: /admin/qr-tokens/{id}/svg
     */
    public function svg($id)
    {
        try {
            $qrTableToken = QrTableToken::findOrFail($id);

            // Generate QR Code tanpa XML declaration
            $svg = \SimpleSoftwareIO\QrCode\Facades\QrCode::format('svg')
                ->size(260)
                ->margin(1)
                ->errorCorrection('M')
                ->generate($qrTableToken->token);

            // Bersihkan semua whitespace dan XML declaration
            $svg = trim($svg);
            $svg = preg_replace('/<\?xml.*?\?>\s*/is', '', $svg);
            $svg = preg_replace('/^\s+/m', '', $svg);

            // Jika masih ada masalah, paksa mulai dari <svg
            if (strpos($svg, '<svg') !== 0) {
                $svg = substr($svg, strpos($svg, '<svg'));
            }

            // Response dengan header yang benar
            return response($svg)
                ->header('Content-Type', 'image/svg+xml')
                ->header('Cache-Control', 'no-cache, no-store, must-revalidate')
                ->header('Pragma', 'no-cache')
                ->header('Expires', '0');
        } catch (\Throwable $e) {
            \Log::error('QR Error: ' . $e->getMessage());

            // Fallback sederhana
            $svg = '<svg xmlns="http://www.w3.org/2000/svg" width="260" height="260"><rect fill="#fee" width="260" height="260"/><text x="130" y="130" text-anchor="middle" fill="#c00" font-size="12">QR Error</text></svg>';

            return response($svg)
                ->header('Content-Type', 'image/svg+xml')
                ->header('Cache-Control', 'no-cache');
        }
    }

    /**
     * Generate error SVG
     */
    private function errorSvg($message, $code = 500)
    {
        $msg = htmlspecialchars($message, ENT_QUOTES, 'UTF-8');
        $svg = <<<SVG
<svg xmlns="http://www.w3.org/2000/svg" width="260" height="260" viewBox="0 0 260 260">
  <rect width="260" height="260" fill="#fef2f2" stroke="#fca5a5" stroke-width="2"/>
  <text x="130" y="120" text-anchor="middle" font-family="sans-serif" font-size="14" fill="#dc2626" font-weight="bold">
    ⚠ Error
  </text>
  <text x="130" y="145" text-anchor="middle" font-family="sans-serif" font-size="10" fill="#991b1b">
    {$msg}
  </text>
</svg>
SVG;

        return response($svg, $code)
            ->header('Content-Type', 'image/svg+xml; charset=utf-8')
            ->header('Cache-Control', 'no-cache, no-store, must-revalidate');
    }
}
