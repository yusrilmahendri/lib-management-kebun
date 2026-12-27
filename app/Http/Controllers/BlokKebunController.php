<?php
namespace App\Http\Controllers;
use Illuminate\Http\Request;
use App\Models\ReferensiBlokKebun;
use App\Models\PekerjaanBlok;
use Inertia\Inertia;
class BlokKebunController extends Controller
{
    public function index(Request $request){$q=ReferensiBlokKebun::query();if($request->filled('search'))$q->where('nama','like','%'.$request->search.'%');return Inertia::render('Blok/Index',['blok'=>$q->orderBy('nama')->paginate(20)->withQueryString()]);}
    public function show(ReferensiBlokKebun $blok){$history=PekerjaanBlok::with(['pekerjaan.jenisPekerjaan','pekerjaan.penugasans.pekerja'])->where('blok_kebun_id',$blok->id)->latest()->limit(100)->get();return Inertia::render('Blok/Show',['blok'=>$blok,'history'=>$history]);}
}
