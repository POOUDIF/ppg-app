<?php

namespace App\Http\Controllers\Wilayah;

use App\Http\Controllers\Controller;
use App\Models\WilayahDaerah;
use App\Models\WilayahDesa;
use App\Models\WilayahKelompok;
use Illuminate\Http\Request;
use Inertia\Inertia;

class KelompokController extends Controller
{
    public function index(Request $request)
    {
        $user      = auth()->user();
        $kelompok  = WilayahKelompok::scopeForUser(
                WilayahKelompok::with(['desa.daerah']), $user
            )
            ->when($request->search,  fn($q, $s) => $q->where('wilayah_kelompok.nama', 'like', "%{$s}%"))
            ->when($request->desa_id, fn($q, $d) => $q->where('desa_id', $d))
            ->orderBy('desa_id')->orderBy('nama')
            ->paginate(15)
            ->withQueryString();

        return Inertia::render('Wilayah/Kelompok/index', [
            'kelompok'  => $kelompok,
            'desaList'  => WilayahDesa::scopeForUser(WilayahDesa::with('daerah')->orderBy('nama'), $user)
                            ->get(['id', 'nama', 'daerah_id']),
            'daerahList'=> WilayahDaerah::scopeForUser(WilayahDaerah::orderBy('nama'), $user)->get(['id', 'nama']),
            'filters'   => $request->only(['search', 'desa_id']),
        ]);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'desa_id' => 'required|exists:wilayah_desa,id',
            'kode'    => 'required|string|max:20|unique:wilayah_kelompok,kode',
            'nama'    => 'required|string|max:100',
            'alamat'  => 'nullable|string',
        ]);

        $data['created_by'] = auth()->id();
        WilayahKelompok::create($data);

        return back()->with('success', 'Kelompok berhasil ditambahkan.');
    }

    public function update(Request $request, WilayahKelompok $kelompok)
    {
        $data = $request->validate([
            'desa_id' => 'required|exists:wilayah_desa,id',
            'kode'    => "required|string|max:20|unique:wilayah_kelompok,kode,{$kelompok->id}",
            'nama'    => 'required|string|max:100',
            'alamat'  => 'nullable|string',
        ]);

        $kelompok->update($data);

        return back()->with('success', 'Kelompok berhasil diperbarui.');
    }

    public function destroy(WilayahKelompok $kelompok)
    {
        $kelompok->delete();

        return back()->with('success', 'Kelompok berhasil dihapus.');
    }
}
