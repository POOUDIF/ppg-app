<?php

namespace App\Http\Controllers;

use App\Exports\SantriExport;
use App\Imports\SantriImport;
use App\Models\Santri;
use App\Models\WilayahDaerah;
use App\Models\WilayahDesa;
use App\Models\WilayahKelompok;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Inertia\Inertia;
use Maatwebsite\Excel\Facades\Excel;

class SantriController extends Controller
{
    public function index(Request $request)
    {
        $user    = auth()->user();
        $santri  = Santri::scopeForUser(
                Santri::with(['kelompok.desa.daerah']), $user
            )
            ->when($request->search, function ($q, $s) {
                $q->where(function ($q) use ($s) {
                    $q->where('nama', 'like', "%{$s}%")
                      ->orWhere('no_anggota', 'like', "%{$s}%")
                      ->orWhere('nik', 'like', "%{$s}%");
                });
            })
            ->when($request->kelompok_id, fn($q, $k) => $q->where('kelompok_id', $k))
            ->when($request->status,      fn($q, $s) => $q->where('status', $s))
            ->orderBy('nama')
            ->paginate(20)
            ->withQueryString();

        return Inertia::render('Santri/index', [
            'santri'      => $santri,
            'kelompokList'=> WilayahKelompok::scopeForUser(
                                WilayahKelompok::with('desa')->orderBy('nama'), $user
                            )->get(['id', 'nama', 'desa_id']),
            'desaList'    => WilayahDesa::scopeForUser(WilayahDesa::orderBy('nama'), $user)->get(['id', 'nama']),
            'filters'     => $request->only(['search', 'kelompok_id', 'status']),
        ]);
    }

    public function create()
    {
        $user = auth()->user();
        return Inertia::render('Santri/form', [
            'kelompokList'=> WilayahKelompok::scopeForUser(
                                WilayahKelompok::with('desa.daerah')->orderBy('nama'), $user
                            )->get(),
            'desaList'    => WilayahDesa::scopeForUser(WilayahDesa::with('daerah')->orderBy('nama'), $user)->get(['id', 'nama', 'daerah_id']),
            'daerahList'  => WilayahDaerah::scopeForUser(WilayahDaerah::orderBy('nama'), $user)->get(['id', 'nama']),
            'noAnggota'   => Santri::generateNoAnggota(),
        ]);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'kelompok_id'   => 'required|exists:wilayah_kelompok,id',
            'nama'          => 'required|string|max:150',
            'nik'           => 'nullable|string|size:16|unique:santri,nik',
            'tempat_lahir'  => 'nullable|string|max:100',
            'tgl_lahir'     => 'nullable|date',
            'jenis_kelamin' => 'required|in:L,P',
            'alamat'        => 'nullable|string',
            'no_hp'         => 'nullable|string|max:20',
            'status'        => 'required|in:aktif,non-aktif',
            'tgl_bergabung' => 'nullable|date',
            'catatan'       => 'nullable|string',
            'foto'          => 'nullable|image|max:2048',
        ]);

        if ($request->hasFile('foto')) {
            $data['foto'] = $request->file('foto')->store('santri/foto', 'public');
        }

        $data['no_anggota'] = Santri::generateNoAnggota();
        $data['created_by'] = auth()->id();
        $data['updated_by'] = auth()->id();

        Santri::create($data);

        return redirect()->route('santri.index')->with('success', 'Data santri berhasil ditambahkan. No. Anggota: ' . $data['no_anggota']);
    }

    public function show(Santri $santri)
    {
        $this->authorizeUser($santri);

        $santri->load(['kelompok.desa.daerah', 'history.user', 'creator']);

        return Inertia::render('Santri/show', [
            'santri' => $santri,
        ]);
    }

    public function edit(Santri $santri)
    {
        $this->authorizeUser($santri);

        $user = auth()->user();
        $santri->load('kelompok.desa.daerah');

        return Inertia::render('Santri/form', [
            'santri'      => $santri,
            'kelompokList'=> WilayahKelompok::scopeForUser(
                                WilayahKelompok::with('desa.daerah')->orderBy('nama'), $user
                            )->get(),
            'desaList'    => WilayahDesa::scopeForUser(WilayahDesa::with('daerah')->orderBy('nama'), $user)->get(['id', 'nama', 'daerah_id']),
            'daerahList'  => WilayahDaerah::scopeForUser(WilayahDaerah::orderBy('nama'), $user)->get(['id', 'nama']),
        ]);
    }

    public function update(Request $request, Santri $santri)
    {
        $this->authorizeUser($santri);

        $data = $request->validate([
            'kelompok_id'   => 'required|exists:wilayah_kelompok,id',
            'nama'          => 'required|string|max:150',
            'nik'           => "nullable|string|size:16|unique:santri,nik,{$santri->id}",
            'tempat_lahir'  => 'nullable|string|max:100',
            'tgl_lahir'     => 'nullable|date',
            'jenis_kelamin' => 'required|in:L,P',
            'alamat'        => 'nullable|string',
            'no_hp'         => 'nullable|string|max:20',
            'status'        => 'required|in:aktif,non-aktif',
            'tgl_bergabung' => 'nullable|date',
            'catatan'       => 'nullable|string',
            'foto'          => 'nullable|image|max:2048',
        ]);

        if ($request->hasFile('foto')) {
            if ($santri->foto) Storage::disk('public')->delete($santri->foto);
            $data['foto'] = $request->file('foto')->store('santri/foto', 'public');
        }

        $data['updated_by'] = auth()->id();
        $santri->update($data);

        return redirect()->route('santri.show', $santri)->with('success', 'Data santri berhasil diperbarui.');
    }

    public function destroy(Santri $santri)
    {
        $this->authorizeUser($santri);
        $santri->delete();

        return back()->with('success', 'Data santri berhasil dihapus.');
    }

    public function export(Request $request)
    {
        $user = auth()->user();
        return Excel::download(new SantriExport($user, $request->all()), 'data-santri.xlsx');
    }

    public function import(Request $request)
    {
        $request->validate(['file' => 'required|mimes:xlsx,xls,csv|max:5120']);
        Excel::import(new SantriImport(auth()->id()), $request->file('file'));

        return back()->with('success', 'Import data santri berhasil.');
    }

    public function templateImport()
    {
        return Excel::download(new SantriExport(null, [], true), 'template-import-santri.xlsx');
    }

    private function authorizeUser(Santri $santri)
    {
        $user = auth()->user();
        if ($user->isSuperAdmin() || $user->isAdmin()) return;

        $scoped = Santri::scopeForUser(Santri::where('id', $santri->id), $user)->exists();
        if (!$scoped) abort(403, 'Akses ditolak.');
    }
}
