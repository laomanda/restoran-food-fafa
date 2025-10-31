<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;

class AuditActivity
{
    /** Hanya catat request yang mengubah data */
    private const MUTATING_METHODS = ['POST','PUT','PATCH','DELETE'];

    /** Kolom penting yang kita simpan (biar ringkas) */
    private const IMPORTANT_KEYS = [
        // user
        'name','email','role','password',
        // customer
        'phone','is_member','gender','address',
        // menu
        'category','price','is_active','halal','calories','allergens',
        // table
        'capacity','status',
        // promo
        'code','type','value','min_amount','max_uses',
        'starts_at','ends_at','is_active','show_on_landing',
        'banner_text','banner_color','priority',
        // price rule
        'menu_id','day_of_week','start_time','end_time','price',
    ];

    /** Field sensitif yang tidak boleh disimpan */
    private const STRIP_KEYS = ['password','password_confirmation','_token','_method','file','photo','avatar'];

    public function handle(Request $request, Closure $next)
    {
        $response = $next($request);

        try {
            // hanya catat jika method mengubah data & user terautentikasi
            if (!in_array($request->method(), self::MUTATING_METHODS, true)) {
                return $response;
            }
            if (!auth()->check()) {
                return $response;
            }

            $route = $request->route();
            if (!$route) return $response;

            // --- tentukan action label
            $method = strtolower($request->method());
            $controllerMethod = strtolower((string)($route->getActionMethod()));
            $action = match (true) {
                str_contains($controllerMethod,'store')   || $method === 'post'   => 'create',
                str_contains($controllerMethod,'update')  || $method === 'put'
                                                           || $method === 'patch' => 'update',
                str_contains($controllerMethod,'destroy') || $method === 'delete' => 'delete',
                str_contains($controllerMethod,'toggle')                       => 'toggle',
                default => $controllerMethod ?: $method,
            };

            // --- deteksi referensi (model/id) otomatis
            $refType = null; $refId = null;
            foreach ($route->parameters() as $param) {
                if ($param instanceof Model) {
                    $refType = get_class($param);
                    $refId   = $param->getKey();
                    break;
                }
            }
            // fallback kalau tak ada model–binding
            if (!$refType) {
                foreach ($route->parameters() as $key => $val) {
                    if (is_scalar($val)) {
                        $refType = ucfirst((string)$key);
                        $refId   = (string)$val;
                        break;
                    }
                }
            }

            // --- payload: ambil yang penting saja & buang sensitif
            $input  = Arr::except($request->all(), self::STRIP_KEYS);
            $payload = Arr::only($input, self::IMPORTANT_KEYS);

            // simpan sebagai ARRAY (model cast ke array)
            \App\Models\AuditLog::create([
                'user_id'        => auth()->id(),
                'action'         => $action,
                'reference_type' => $refType,
                'reference_id'   => $refId,
                'payload'        => $payload,
            ]);
        } catch (\Throwable $e) {
            // jangan sampai 500 hanya karena audit gagal
            report($e);
        }

        return $response;
    }
}
