<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\JenisPekerjaan;
use App\Models\Pekerja;
use App\Models\Pekerjaan;
use App\Models\ReferensiBlokKebun;
use App\Services\PekerjaanService;
use Inertia\Inertia;

class PekerjaanController extends Controller
{
    public function index(Request $request)
    {
        $q=Pekerjaan::with(['jenisPekerjaan','bloks.blok','penugasans.pekerja']);
        if($request->filled('tanggal')) $q->whereDate('tanggal',$request->tanggal);
        if($request->filled('status')) $q->where('status',$request->status);
        return Inertia::render('Pekerjaan/Index',['pekerjaan'=>$q->latest('tanggal')->paginate(20)->withQueryString()]);
    }
    public function create()
    {
        return Inertia::render('Pekerjaan/Create',['pekerja'=>Pekerja::with('profil')->orderBy('nama')->get(),'blok'=>ReferensiBlokKebun::orderBy('nama')->get(),'jenis'=>JenisPekerjaan::where('aktif',true)->orderBy('nama')->get()]);
    }
    public function store(Request $request,PekerjaanService $service)
    {
        $data=$request->validate(['tanggal'=>'required|date','jenis_pekerjaan_id'=>'required|exists:workforce_jenis_pekerjaan,id','deskripsi'=>'nullable|string','catatan'=>'nullable|string','status'=>'required|string','blok_ids'=>'array','blok_ids.*'=>'integer','pekerja_ids'=>'required|array|min:1','pekerja_ids.*'=>'exists:pekerja,id']);
        $extra=$request->except(['blok_ids','pekerja_ids','tanggal','jenis_pekerjaan_id','deskripsi','catatan','status']);
        $service->create(array_merge($data,$extra));
        return redirect()->route('pekerjaan.index')->with('success','Pekerjaan berhasil disimpan. Upah harian diperbarui.');
    }
    public function show(Pekerjaan $pekerjaan)
    {
        return Inertia::render('Pekerjaan/Show',['pekerjaan'=>$pekerjaan->load(['jenisPekerjaan','bloks.blok','penugasans.pekerja'])]);
    }
    public function update(Request $request,Pekerjaan $pekerjaan)
    {
        $data=$request->validate(['status'=>'required|in:direncanakan,sedang_dikerjakan,selesai,dilanjutkan,dibatalkan','catatan'=>'nullable|string']);
        $pekerjaan->update($data);
        return back()->with('success','Status pekerjaan diperbarui.');
    }
    public function destroy(Pekerjaan $pekerjaan)
    {
        $pekerjaan->delete();
        return back()->with('success','Pekerjaan dibatalkan.');
    }
}
