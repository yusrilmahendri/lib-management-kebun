<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Services\ReportService;
use App\Models\Pekerja;
use App\Models\PembayaranUpah;
use App\Models\ReferensiBlokKebun;
use Inertia\Inertia;

class ReportController extends Controller
{
    public function index(Request $request,ReportService $reports)
    {
        $start=$request->string('start')->toString() ?: null;
        $end=$request->string('end')->toString() ?: null;
        return Inertia::render('Laporan/Index',['pekerjaan'=>$reports->pekerjaan($start,$end),'upah'=>$reports->upah($start,$end),'pembayaran'=>PembayaranUpah::with('details.upah.pekerja')->when($start,fn($q)=>$q->whereDate('tanggal_pembayaran','>=',$start))->when($end,fn($q)=>$q->whereDate('tanggal_pembayaran','<=',$end))->latest()->get(),'filters'=>['start'=>$start,'end'=>$end]]);
    }
}
