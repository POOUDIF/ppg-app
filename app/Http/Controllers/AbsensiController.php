<?php

namespace App\Http\Controllers;

use App\Exports\AbsensiExport;
use App\Models\Absensi;
use App\Models\AbsensiDetail;
use App\Models\Santri;
use App\Models\WilayahDesa;
use App\Models\WilayahKelompok;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Maatwebsite\Excel\Facades\Excel;

class AbsensiController extends Controller
{
    public function index(Request $request)
    {
        $user    = auth()->user();
        $absensi = Absensi::scopeForUser(
                Absensi::with(['kelompok.desa', 'pencatat'])
                       ->withCount(['detail', 'hadir']), $user
            )
            ->when($request->kelompok_id, fn($q, $k) => $q->where('kelompok_id', $k))
            ->when($request->bulan, fn($q, $b) => $q->whereMonth('tanggal', $b))
            ->when($request->tahun,  fn($q, $t) => $q->whereYear('tanggal', $t))
            ->orderByDesc('tanggal')
            ->paginate(20)
            ->withQueryString();

        return Inertia::render('Absensi/index', [
            'absensi'     => $absensi,
            'kelompokList'=> WilayahKelompok::scopeForUser(
                                WilayahKelompok::with('desa')->orderBy('nama'), $user
                            )->get(['id', 'nama', 'desa_id']),
            'filters'     => $request->only(['kelompok_id', 'bulan', 'tahun']),
            'tahunList'   => range(Carbon::now()->year, Carbon::now()->year - 3),
        ]);
    }

    public function create(Request $request)
    {
        $user = auth()->user();
        $kelompokList = WilayahKelompok::scopeForUser(
            WilayahKelompok::with('desa.daerah')->orderBy('nama'), $user
        )->get();

        // Auto-load santri jika kelompok_id sudah dipilih
        $santriList = collect();
        if ($request->kelompok_id) {
            $santriList = Santri::where('kelompok_id', $request->kelompok_id)
                ->where('status', 'aktif')
                ->orderBy('nama')
                ->get(['id', 'nama', 'no_anggota', 'jenis_kelamin']);
        }

        return Inertia::render('Absensi/form', [
            'kelompokList' => $kelompokList,
            'santriList'   => $santriList,
            'defaultDate'  => Carbon::today()->toDateString(),
            'preKelompok'  => $request->kelompok_id,
        ]);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'kelompok_id' => 'required|exists:wilayah_kelompok,id',
            'judul'       => 'required|string|max:200',
            'tanggal'     => 'required|date',
            'keterangan'  => 'nullable|string',
            'detail'      => 'required|array|min:1',
            'detail.*.santri_id' => 'required|exists:santri,id',
            'detail.*.status'    => 'required|in:hadir,izin,sakit,alpha',
            'detail.*.keterangan'=> 'nullable|string|max:200',
        ]);

        $absensi = Absensi::create([
            'kelompok_id'  => $data['kelompok_id'],
            'judul'        => $data['judul'],
            'tanggal'      => $data['tanggal'],
            'keterangan'   => $data['keterangan'] ?? null,
            'dicatat_oleh' => auth()->id(),
        ]);

        foreach ($data['detail'] as $d) {
            AbsensiDetail::create([
                'absensi_id'  => $absensi->id,
                'santri_id'   => $d['santri_id'],
                'status'      => $d['status'],
                'keterangan'  => $d['keterangan'] ?? null,
            ]);
        }

        return redirect()->route('absensi.show', $absensi)
            ->with('success', 'Absensi berhasil dicatat.');
    }

    public function show(Absensi $absensi)
    {
        $this->authorizeUser($absensi);
        $absensi->load(['kelompok.desa.daerah', 'detail.santri', 'pencatat']);

        $rekap = [
            'hadir' => $absensi->detail->where('status', 'hadir')->count(),
            'izin'  => $absensi->detail->where('status', 'izin')->count(),
            'sakit' => $absensi->detail->where('status', 'sakit')->count(),
            'alpha' => $absensi->detail->where('status', 'alpha')->count(),
            'total' => $absensi->detail->count(),
        ];

        return Inertia::render('Absensi/show', [
            'absensi' => $absensi,
            'rekap'   => $rekap,
        ]);
    }

    public function edit(Absensi $absensi)
    {
        $this->authorizeUser($absensi);
        $user = auth()->user();
        $absensi->load(['detail.santri', 'kelompok']);

        return Inertia::render('Absensi/form', [
            'absensi'      => $absensi,
            'kelompokList' => WilayahKelompok::scopeForUser(
                                WilayahKelompok::with('desa.daerah')->orderBy('nama'), $user
                             )->get(),
            'santriList'   => Santri::where('kelompok_id', $absensi->kelompok_id)
                                ->where('status', 'aktif')
                                ->orderBy('nama')
                                ->get(['id', 'nama', 'no_anggota', 'jenis_kelamin']),
        ]);
    }

    public function update(Request $request, Absensi $absensi)
    {
        $this->authorizeUser($absensi);

        $data = $request->validate([
            'judul'       => 'required|string|max:200',
            'tanggal'     => 'required|date',
            'keterangan'  => 'nullable|string',
            'detail'      => 'required|array|min:1',
            'detail.*.santri_id' => 'required|exists:santri,id',
            'detail.*.status'    => 'required|in:hadir,izin,sakit,alpha',
            'detail.*.keterangan'=> 'nullable|string|max:200',
        ]);

        $absensi->update([
            'judul'      => $data['judul'],
            'tanggal'    => $data['tanggal'],
            'keterangan' => $data['keterangan'] ?? null,
        ]);

        // Hapus detail lama, simpan ulang
        $absensi->detail()->delete();
        foreach ($data['detail'] as $d) {
            AbsensiDetail::create([
                'absensi_id'  => $absensi->id,
                'santri_id'   => $d['santri_id'],
                'status'      => $d['status'],
                'keterangan'  => $d['keterangan'] ?? null,
            ]);
        }

        return redirect()->route('absensi.show', $absensi)
            ->with('success', 'Absensi berhasil diperbarui.');
    }

    public function destroy(Absensi $absensi)
    {
        $this->authorizeUser($absensi);
        $absensi->delete();

        return back()->with('success', 'Absensi berhasil dihapus.');
    }

    public function rekap(Request $request)
    {
        $user  = auth()->user();
        $bulan = $request->bulan  ?? Carbon::now()->month;
        $tahun = $request->tahun  ?? Carbon::now()->year;
        $kelompokId = $request->kelompok_id;

        // Daftar absensi dalam periode
        $absensiQuery = Absensi::scopeForUser(Absensi::query(), $user)
            ->whereMonth('tanggal', $bulan)
            ->whereYear('tanggal', $tahun)
            ->when($kelompokId, fn($q, $k) => $q->where('kelompok_id', $k))
            ->orderBy('tanggal')
            ->get(['id', 'judul', 'tanggal', 'kelompok_id']);

        // Santri yang terlibat dalam absensi tsb
        $santriIds = AbsensiDetail::whereIn('absensi_id', $absensiQuery->pluck('id'))
            ->distinct()->pluck('santri_id');

        $santriList = Santri::whereIn('id', $santriIds)->orderBy('nama')
            ->get(['id', 'nama', 'no_anggota', 'kelompok_id']);

        // Matrix: santri_id => [absensi_id => status]
        $matrix = AbsensiDetail::whereIn('absensi_id', $absensiQuery->pluck('id'))
            ->get(['absensi_id', 'santri_id', 'status'])
            ->groupBy('santri_id')
            ->map(fn($rows) => $rows->keyBy('absensi_id')->map(fn($r) => $r->status));

        // Hitung persentase kehadiran
        $totalSesi = $absensiQuery->count();
        $santriRekap = $santriList->map(function ($s) use ($matrix, $absensiQuery, $totalSesi) {
            $row = $matrix->get($s->id, collect());
            $hadir = $row->filter(fn($v) => $v === 'hadir')->count();
            return [
                'id'         => $s->id,
                'nama'       => $s->nama,
                'no_anggota' => $s->no_anggota,
                'detail'     => $absensiQuery->map(fn($a) => $row->get($a->id, 'alpha')),
                'hadir'      => $hadir,
                'persen'     => $totalSesi > 0 ? round($hadir / $totalSesi * 100) : 0,
            ];
        });

        return Inertia::render('Absensi/rekap', [
            'absensiList' => $absensiQuery,
            'santriRekap' => $santriRekap,
            'kelompokList'=> WilayahKelompok::scopeForUser(
                                WilayahKelompok::with('desa')->orderBy('nama'), $user
                            )->get(['id', 'nama', 'desa_id']),
            'filters'     => ['bulan' => $bulan, 'tahun' => $tahun, 'kelompok_id' => $kelompokId],
            'tahunList'   => range(Carbon::now()->year, Carbon::now()->year - 3),
            'totalSesi'   => $totalSesi,
        ]);
    }

    public function export(Request $request)
    {
        $bulan = $request->bulan ?? Carbon::now()->month;
        $tahun = $request->tahun ?? Carbon::now()->year;
        return Excel::download(
            new AbsensiExport(auth()->user(), $bulan, $tahun, $request->kelompok_id),
            "rekap-absensi-{$tahun}-{$bulan}.xlsx"
        );
    }

    public function getSantriByKelompok(Request $request)
    {
        $santri = Santri::where('kelompok_id', $request->kelompok_id)
            ->where('status', 'aktif')
            ->orderBy('nama')
            ->get(['id', 'nama', 'no_anggota', 'jenis_kelamin']);

        return response()->json($santri);
    }

    private function authorizeUser(Absensi $absensi)
    {
        $user = auth()->user();
        if ($user->isSuperAdmin() || $user->isAdmin()) return;

        $ok = Absensi::scopeForUser(Absensi::where('id', $absensi->id), $user)->exists();
        if (!$ok) abort(403);
    }
}
