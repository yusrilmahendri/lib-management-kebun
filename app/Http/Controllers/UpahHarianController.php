<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Pekerja;
use App\Models\UpahHarian;
use App\Services\WageCalculationService;
use Inertia\Inertia;

class UpahHarianController extends Controller
{
    public function index(Request $request)
    {
        $q=UpahHarian::with('pekerja');
        if($request->filled('tanggal')) $q->whereDate('tanggal',$request->tanggal);
        if($request->filled('pekerja_id')) $q->where('pekerja_id',$request->pekerja_id);
        if($request->filled('status')) $q->where('status_pembayaran',$request->status);
        return Inertia::render('Upah/Index',['upah'=>$q->latest('tanggal')->paginate(20)->withQueryString(),'pekerja'=>Pekerja::orderBy('nama')->get()]);
    }
    public function adjust(Request $request,int $upah,WageCalculationService $wage)
    {
        $data=$request->validate(['tarif_harian'=>'required|numeric|min:0','bobot_kehadiran'=>'required|numeric|between:0,1','alasan'=>'required|string']);
        $wage->adjustBeforePayment($upah,(float)$data['tarif_harian'],(float)$data['bobot_kehadiran'],$data['alasan']);
        return back()->with('success','Upah berhasil disesuaikan.');
    }
}
