<?php

namespace App\Exports;

use App\Models\Absensi;
use App\Models\AbsensiDetail;
use App\Models\Santri;
use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithStyles;
use Maatwebsite\Excel\Concerns\WithTitle;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

class AbsensiExport implements FromArray, WithStyles, WithTitle
{
    private $user;
    private $bulan;
    private $tahun;
    private $kelompokId;

    public function __construct($user, int $bulan, int $tahun, $kelompokId = null)
    {
        $this->user       = $user;
        $this->bulan      = $bulan;
        $this->tahun      = $tahun;
        $this->kelompokId = $kelompokId;
    }

    public function array(): array
    {
        $absensiList = Absensi::scopeForUser(Absensi::query(), $this->user)
            ->whereMonth('tanggal', $this->bulan)
            ->whereYear('tanggal', $this->tahun)
            ->when($this->kelompokId, fn($q) => $q->where('kelompok_id', $this->kelompokId))
            ->orderBy('tanggal')
            ->get(['id', 'judul', 'tanggal']);

        if ($absensiList->isEmpty()) return [['Tidak ada data absensi pada periode ini.']];

        $santriIds = AbsensiDetail::whereIn('absensi_id', $absensiList->pluck('id'))
            ->distinct()->pluck('santri_id');

        $santriList = Santri::whereIn('id', $santriIds)->orderBy('nama')->get();

        $matrix = AbsensiDetail::whereIn('absensi_id', $absensiList->pluck('id'))
            ->get()->groupBy('santri_id')
            ->map(fn($rows) => $rows->keyBy('absensi_id')->map(fn($r) => $r->status));

        // Header baris 1
        $header1 = ['#', 'No. Anggota', 'Nama Santri'];
        foreach ($absensiList as $a) {
            $header1[] = $a->tanggal->format('d/m');
        }
        $header1[] = 'Hadir';
        $header1[] = 'Total Sesi';
        $header1[] = 'Persen (%)';

        // Header baris 2 (judul kegiatan)
        $header2 = ['', '', ''];
        foreach ($absensiList as $a) {
            $header2[] = $a->judul;
        }
        $header2[] = '';
        $header2[] = '';
        $header2[] = '';

        $rows = [$header1, $header2];

        $totalSesi = $absensiList->count();
        foreach ($santriList as $i => $santri) {
            $row = [$i + 1, $santri->no_anggota, $santri->nama];
            $hadir = 0;
            $detail = $matrix->get($santri->id, collect());
            foreach ($absensiList as $a) {
                $status = $detail->get($a->id);
                $row[] = $status ? strtoupper(substr($status, 0, 1)) : 'A';
                if ($status === 'hadir') $hadir++;
            }
            $row[] = $hadir;
            $row[] = $totalSesi;
            $row[] = $totalSesi > 0 ? round($hadir / $totalSesi * 100) . '%' : '0%';
            $rows[] = $row;
        }

        return $rows;
    }

    public function title(): string
    {
        $bulanNames = ['', 'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni',
                       'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'];
        return 'Rekap ' . ($bulanNames[$this->bulan] ?? $this->bulan) . ' ' . $this->tahun;
    }

    public function styles(Worksheet $sheet)
    {
        return [
            1 => ['font' => ['bold' => true]],
            2 => ['font' => ['italic' => true], 'fill' => ['fillType' => 'solid', 'startColor' => ['rgb' => 'F0F0F0']]],
        ];
    }
}
