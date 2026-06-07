<?php

namespace App\Http\Controllers\Wilayah;

use App\Http\Controllers\Controller;
use App\Models\WilayahDaerah;
use Illuminate\Http\Request;
use Inertia\Inertia;

class DaerahController extends Controller
{
    public function index(Request $request)
    {
        $user   = auth()->user();
        $daerah = WilayahDaerah::scopeForUser(WilayahDaerah::withCount(['desa', 'kelompok']), $user)
            ->when($request->search, fn($q, $s) => $q->where('nama', 'like', "%{$s}%"))
            ->orderBy('nama')
            ->paginate(15)
            ->withQueryString();

        return Inertia::render('Wilayah/Daerah/index', [
            'daerah' => $daerah,
            'search' => $request->search,
        ]);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'kode'   => 'required|string|max:20|unique:wilayah_daerah,kode',
            'nama'   => 'required|string|max:100',
            'alamat' => 'nullable|string',
        ]);

        $data['created_by'] = auth()->id();
        WilayahDaerah::create($data);

        return back()->with('success', 'Daerah berhasil ditambahkan.');
    }

    public function update(Request $request, WilayahDaerah $daerah)
    {
        $data = $request->validate([
            'kode'   => "required|string|max:20|unique:wilayah_daerah,kode,{$daerah->id}",
            'nama'   => 'required|string|max:100',
            'alamat' => 'nullable|string',
        ]);

        $daerah->update($data);

        return back()->with('success', 'Daerah berhasil diperbarui.');
    }

    public function destroy(WilayahDaerah $daerah)
    {
        if ($daerah->desa()->exists()) {
            return back()->with('error', 'Daerah tidak dapat dihapus karena masih memiliki data Desa.');
        }

        $daerah->delete();

        return back()->with('success', 'Daerah berhasil dihapus.');
    }
}
