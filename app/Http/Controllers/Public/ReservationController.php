<?php

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use App\Models\Reservation;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Carbon\Carbon;

class ReservationController extends Controller
{
    public function store(Request $request)
    {
        $v = Validator::make($request->all(), [
            'name'      => ['required','string','max:100'],
            'phone'     => ['nullable','string','max:30'],
            'email'     => ['nullable','email','max:150'],
            'slot_date' => ['required','date'],
            'slot_time' => ['required','date_format:H:i'],
            'people'    => ['required','integer','min:1','max:30'],
            'note'      => ['nullable','string','max:500'],
            'table_id'  => ['nullable','exists:tables,id'],
        ]);

        if ($v->fails()) {
            return $request->wantsJson()
                ? response()->json(['ok'=>false,'errors'=>$v->errors()], 422)
                : back()->withErrors($v)->withInput();
        }

        $slot = Carbon::parse($request->input('slot_date').' '.$request->input('slot_time'));
        if ($slot->lt(now()->subMinutes(5))) {
            $msg = 'Waktu reservasi tidak valid.';
            return $request->wantsJson()
                ? response()->json(['ok'=>false,'message'=>$msg], 422)
                : back()->with('error',$msg)->withInput();
        }

        $reservation = Reservation::create([
            'name'       => $request->name,
            'phone'      => $request->phone,
            'email'      => $request->email,
            'slot_date'  => $request->slot_date,
            'slot_time'  => $request->slot_time,
            'people'     => $request->people,
            'note'       => $request->note,
            'table_id'   => $request->table_id,
            'status'     => 'pending',
            'created_by' => auth()->id(),
        ]);

        $message = 'Reservasi terkirim. Kami akan mengonfirmasi.';
        return $request->wantsJson()
            ? response()->json(['ok'=>true,'message'=>$message,'id'=>$reservation->id])
            : back()->with('success',$message);
    }
}
