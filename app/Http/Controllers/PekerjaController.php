<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Pekerja;
use App\Models\ProfilPekerja;
use App\Models\RiwayatTarifPekerja;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;

class PekerjaController extends Controller
{
    public function index(Request $request)
    {
        $q=Pekerja::query()->with('profil');
        if($request->filled('search')) $q->where('nama','like','%'.$request->search.'%');
        if($request->filled('tarif')) {
            if($request->tarif === 'terdaftar') $q->whereHas('profil', fn($p)=>$p->whereNotNull('tarif_harian'));
            if($request->tarif === 'belum') $q->whereDoesntHave('profil', fn($p)=>$p->whereNotNull('tarif_harian'));
        }
        $pekerja=$q->orderBy('nama')->paginate(20)->withQueryString();
        $total=Pekerja::count();
        $terdaftar=ProfilPekerja::whereNotNull('tarif_harian')->distinct('pekerja_id')->count('pekerja_id');
        return Inertia::render('Pekerja/Index',[
            'pekerja'=>$pekerja,
            'summary'=>['total'=>$total,'terdaftar'=>$terdaftar,'belum'=>$total-$terdaftar],
        ]);
    }
    public function show(Pekerja $pekerja)
    {
        $upahPanen=DB::table('detail_upah')->where('pekerja_id',$pekerja->id)->orderByDesc('created_at')->get();
        return Inertia::render('Pekerja/Show',['pekerja'=>$pekerja->load(['profil','riwayatTarif','upahHarian'=>fn($q)=>$q->latest('tanggal')->limit(50),'penugasans']),'upahPanen'=>$upahPanen]);
    }
    public function updateTarif(Request $request,Pekerja $pekerja)
    {
        $data=$request->validate(['tarif_harian'=>'required|numeric|min:0','jenis_kelamin'=>'nullable|string','alasan'=>'nullable|string','catatan'=>'nullable|string']);
        $profil=ProfilPekerja::firstOrNew(['pekerja_id'=>$pekerja->id]);
        $lama=$profil->exists ? $profil->tarif_harian : null;
        $profil->fill(['jenis_kelamin'=>$data['jenis_kelamin']??null,'tarif_harian'=>$data['tarif_harian'],'catatan'=>$data['catatan']??null])->save();
        if((float)$lama !== (float)$data['tarif_harian']) RiwayatTarifPekerja::create(['pekerja_id'=>$pekerja->id,'tarif_lama'=>$lama,'tarif_baru'=>$data['tarif_harian'],'alasan'=>$data['alasan']??null]);
        return back()->with('success','Tarif harian berhasil diperbarui.');
    }
    public function tarifMassal(Request $request)
    {
        $data=$request->validate(['pekerja_ids'=>'required|array|min:1','pekerja_ids.*'=>'integer','tarif_harian'=>'required|numeric|min:0','alasan'=>'nullable|string']);
        foreach($data['pekerja_ids'] as $id){
            $pekerja=Pekerja::find($id);
            if(!$pekerja) continue;
            $profil=ProfilPekerja::firstOrNew(['pekerja_id'=>$id]);$lama=$profil->tarif_harian;
            $profil->tarif_harian=$data['tarif_harian'];$profil->save();
            if((float)$lama !== (float)$data['tarif_harian']) RiwayatTarifPekerja::create(['pekerja_id'=>$id,'tarif_lama'=>$lama,'tarif_baru'=>$data['tarif_harian'],'alasan'=>$data['alasan']??'Pengaturan tarif massal']);
        }
        return back()->with('success','Tarif pekerja terpilih berhasil diperbarui.');
    }
}
