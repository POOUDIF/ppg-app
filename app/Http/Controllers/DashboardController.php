<?php

namespace App\Http\Controllers;

use App\Models\Absensi;
use App\Models\AbsensiDetail;
use App\Models\Agenda;
use App\Models\Maintenance;
use App\Models\Santri;
use App\Models\WilayahKelompok;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;

class DashboardController extends Controller
{
    public function index()
    {
        $user = auth()->user()->load('role');

        $stats   = $this->getStats($user);
        $chart   = $this->getChartData($user);
        $recentAgenda = Agenda::scopeForUser(Agenda::with('pembuat'), $user)
            ->orderByDesc('created_at')->limit(5)->get();
        $recentSantri = Santri::scopeForUser(Santri::with('kelompok'), $user)
            ->orderByDesc('created_at')->limit(5)->get();

        $view = ($user->isAdmin()) ? 'Admin/Dashboard/index' : 'User/Dashboard/index';

        return Inertia::render($view, [
            'stats'        => $stats,
            'chart'        => $chart,
            'recentAgenda' => $recentAgenda,
            'recentSantri' => $recentSantri,
            'maintenances' => Maintenance::getMsgMaintenanceShow(),
        ]);
    }

    private function getStats($user): array
    {
        $santriQuery  = Santri::scopeForUser(Santri::query(), $user);
        $agendaQuery  = Agenda::scopeForUser(Agenda::query(), $user);
        $absensiQuery = Absensi::scopeForUser(Absensi::query(), $user);

        $totalSantriAktif   = (clone $santriQuery)->where('status', 'aktif')->count();
        $totalSantriNonAktif= (clone $santriQuery)->where('status', 'non-aktif')->count();
        $agendaBulanIni     = (clone $agendaQuery)->whereMonth('tgl_mulai', now()->month)->whereYear('tgl_mulai', now()->year)->count();
        $agendaMenunggu     = (clone $agendaQuery)->where('status', 'diajukan')->count();
        $agendaSelesai      = (clone $agendaQuery)->where('status', 'selesai')->count();
        $totalKelompok      = WilayahKelompok::scopeForUser(WilayahKelompok::query(), $user)->count();

        // Persentase kehadiran bulan ini
        $absensiIds  = (clone $absensiQuery)->whereMonth('tanggal', now()->month)->whereYear('tanggal', now()->year)->pluck('id');
        $totalDetail = AbsensiDetail::whereIn('absensi_id', $absensiIds)->count();
        $totalHadir  = AbsensiDetail::whereIn('absensi_id', $absensiIds)->where('status', 'hadir')->count();
        $pctHadir    = $totalDetail > 0 ? round($totalHadir / $totalDetail * 100) : 0;

        return compact(
            'totalSantriAktif', 'totalSantriNonAktif',
            'agendaBulanIni', 'agendaMenunggu', 'agendaSelesai',
            'totalKelompok', 'pctHadir', 'totalDetail', 'totalHadir'
        );
    }

    private function getChartData($user): array
    {
        $labels = [];
        $hadir  = [];
        $alpha  = [];

        for ($i = 5; $i >= 0; $i--) {
            $bulan  = Carbon::now()->subMonths($i);
            $labels[] = $bulan->locale('id')->translatedFormat('M Y');

            $ids = Absensi::scopeForUser(Absensi::query(), $user)
                ->whereMonth('tanggal', $bulan->month)
                ->whereYear('tanggal', $bulan->year)
                ->pluck('id');

            $hadir[]  = AbsensiDetail::whereIn('absensi_id', $ids)->where('status', 'hadir')->count();
            $alpha[]  = AbsensiDetail::whereIn('absensi_id', $ids)->where('status', 'alpha')->count();
        }

        return compact('labels', 'hadir', 'alpha');
    }
}
