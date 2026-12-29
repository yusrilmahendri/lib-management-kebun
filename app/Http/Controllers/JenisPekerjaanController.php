<?php
namespace App\Http\Controllers;
use Illuminate\Http\Request;
use App\Models\JenisPekerjaan;
use Inertia\Inertia;
class JenisPekerjaanController extends Controller
{
    public function index(){return Inertia::render('JenisPekerjaan/Index',['jenis'=>JenisPekerjaan::latest()->paginate(20)]);}
    public function store(Request $request){$data=$request->validate(['nama'=>'required|unique:workforce_jenis_pekerjaan,nama','deskripsi'=>'nullable|string','satuan'=>'required|string','aktif'=>'boolean']);JenisPekerjaan::create($data);return back()->with('success','Jenis pekerjaan ditambahkan.');}
    public function update(Request $request,JenisPekerjaan $jenis_pekerjaan){$data=$request->validate(['nama'=>'required|unique:workforce_jenis_pekerjaan,nama,'.$jenis_pekerjaan->id,'deskripsi'=>'nullable|string','satuan'=>'required|string','aktif'=>'boolean']);$jenis_pekerjaan->update($data);return back()->with('success','Jenis pekerjaan diperbarui.');}
}
