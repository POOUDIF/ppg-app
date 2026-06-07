<?php

namespace App\Http\Controllers;

use App\Exports\LaporanAgendaExport;
use App\Exports\SantriExport;
use App\Models\Agenda;
use App\Models\Santri;
use App\Models\WilayahDaerah;
use App\Models\WilayahDesa;
use App\Models\WilayahKelompok;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Maatwebsite\Excel\Facades\Excel;

class LaporanController extends Controller
{
    // ─── Laporan Santri ──────────────────────────────────────────

    public function santri(Request $request)
    {
        $user = auth()->user();

        $santri = Santri::scopeForUser(
                Santri::with(['kelompok.desa.daerah']), $user
            )
            ->when($request->kelompok_id, fn($q, $k) => $q->where('kelompok_id', $k))
            ->when($request->status,      fn($q, $s) => $q->where('status', $s))
            ->when($request->jenis_kelamin, fn($q, $jk) => $q->where('jenis_kelamin', $jk))
            ->orderBy('nama')
            ->paginate(25)
            ->withQueryString();

        // Statistik
        $baseQuery    = Santri::scopeForUser(Santri::query(), $user);
        $totalAktif   = (clone $baseQuery)->where('status', 'aktif')->count();
        $totalNonAktif= (clone $baseQuery)->where('status', 'non-aktif')->count();
        $totalL       = (clone $baseQuery)->where('jenis_kelamin', 'L')->count();
        $totalP       = (clone $baseQuery)->where('jenis_kelamin', 'P')->count();

        return Inertia::render('Laporan/Santri', [
            'santri'        => $santri,
            'stats'         => compact('totalAktif', 'totalNonAktif', 'totalL', 'totalP'),
            'kelompokList'  => WilayahKelompok::scopeForUser(
                                    WilayahKelompok::with('desa')->orderBy('nama'), $user
                               )->get(['id', 'nama', 'desa_id']),
            'filters'       => $request->only(['kelompok_id', 'status', 'jenis_kelamin']),
        ]);
    }

    public function exportSantri(Request $request)
    {
        return Excel::download(
            new SantriExport(auth()->user(), $request->all()),
            'laporan-santri-' . now()->format('Ymd') . '.xlsx'
        );
    }

    // ─── Laporan Absensi ─────────────────────────────────────────
    // Redirect ke rekap absensi yang sudah ada

    public function absensi(Request $request)
    {
        return redirect()->route('absensi.rekap', $request->all());
    }

    // ─── Laporan Agenda ──────────────────────────────────────────

    public function agenda(Request $request)
    {
        $user = auth()->user();

        $agenda = Agenda::scopeForUser(
                Agenda::with(['pembuat', 'approver']), $user
            )
            ->when($request->status,  fn($q, $s) => $q->where('status', $s))
            ->when($request->type,    fn($q, $t) => $q->where('penyelenggara_type', $t))
            ->when($request->tahun,   fn($q, $t) => $q->whereYear('tgl_mulai', $t))
            ->when($request->bulan,   fn($q, $b) => $q->whereMonth('tgl_mulai', $b))
            ->orderByDesc('tgl_mulai')
            ->paginate(25)
            ->withQueryString();

        // Statistik per status
        $base = Agenda::scopeForUser(Agenda::query(), $user)
            ->when($request->tahun, fn($q, $t) => $q->whereYear('tgl_mulai', $t));

        $statsAgenda = [
            'draft'     => (clone $base)->where('status', 'draft')->count(),
            'diajukan'  => (clone $base)->where('status', 'diajukan')->count(),
            'disetujui' => (clone $base)->where('status', 'disetujui')->count(),
            'ditolak'   => (clone $base)->where('status', 'ditolak')->count(),
            'selesai'   => (clone $base)->where('status', 'selesai')->count(),
        ];

        return Inertia::render('Laporan/Agenda', [
            'agenda'      => $agenda,
            'statsAgenda' => $statsAgenda,
            'filters'     => $request->only(['status', 'type', 'tahun', 'bulan']),
            'tahunList'   => range(Carbon::now()->year, Carbon::now()->year - 3),
        ]);
    }

    public function exportAgenda(Request $request)
    {
        return Excel::download(
            new LaporanAgendaExport(auth()->user(), $request->all()),
            'laporan-agenda-' . now()->format('Ymd') . '.xlsx'
        );
    }
}
