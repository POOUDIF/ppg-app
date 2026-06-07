<?php

namespace App\Http\Controllers\Wilayah;

use App\Http\Controllers\Controller;
use App\Models\WilayahDaerah;
use App\Models\WilayahDesa;
use Illuminate\Http\Request;
use Inertia\Inertia;

class DesaController extends Controller
{
    public function index(Request $request)
    {
        $user = auth()->user();
        $desa = WilayahDesa::scopeForUser(WilayahDesa::with('daerah')->withCount('kelompok'), $user)
            ->when($request->search,   fn($q, $s) => $q->where('wilayah_desa.nama', 'like', "%{$s}%"))
            ->when($request->daerah_id, fn($q, $d) => $q->where('daerah_id', $d))
            ->orderBy('daerah_id')->orderBy('nama')
            ->paginate(15)
            ->withQueryString();

        return Inertia::render('Wilayah/Desa/index', [
            'desa'      => $desa,
            'daerahList'=> WilayahDaerah::scopeForUser(WilayahDaerah::orderBy('nama'), $user)->get(['id', 'nama']),
            'filters'   => $request->only(['search', 'daerah_id']),
        ]);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'daerah_id' => 'required|exists:wilayah_daerah,id',
            'kode'      => 'required|string|max:20|unique:wilayah_desa,kode',
            'nama'      => 'required|string|max:100',
            'alamat'    => 'nullable|string',
        ]);

        $data['created_by'] = auth()->id();
        WilayahDesa::create($data);

        return back()->with('success', 'Desa berhasil ditambahkan.');
    }

    public function update(Request $request, WilayahDesa $desa)
    {
        $data = $request->validate([
            'daerah_id' => 'required|exists:wilayah_daerah,id',
            'kode'      => "required|string|max:20|unique:wilayah_desa,kode,{$desa->id}",
            'nama'      => 'required|string|max:100',
            'alamat'    => 'nullable|string',
        ]);

        $desa->update($data);

        return back()->with('success', 'Desa berhasil diperbarui.');
    }

    public function destroy(WilayahDesa $desa)
    {
        if ($desa->kelompok()->exists()) {
            return back()->with('error', 'Desa tidak dapat dihapus karena masih memiliki data Kelompok.');
        }

        $desa->delete();

        return back()->with('success', 'Desa berhasil dihapus.');
    }
}
