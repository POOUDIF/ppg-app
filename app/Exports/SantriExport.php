<?php

namespace App\Exports;

use App\Models\Santri;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;
use Maatwebsite\Excel\Concerns\WithStyles;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

class SantriExport implements FromCollection, WithHeadings, WithMapping, WithStyles
{
    private $user;
    private $filters;
    private $isTemplate;

    public function __construct($user = null, array $filters = [], bool $isTemplate = false)
    {
        $this->user       = $user;
        $this->filters    = $filters;
        $this->isTemplate = $isTemplate;
    }

    public function collection()
    {
        if ($this->isTemplate) return collect();

        $query = Santri::with(['kelompok.desa.daerah']);

        if ($this->user) {
            $query = Santri::scopeForUser($query, $this->user);
        }

        if (!empty($this->filters['kelompok_id'])) {
            $query->where('kelompok_id', $this->filters['kelompok_id']);
        }
        if (!empty($this->filters['status'])) {
            $query->where('status', $this->filters['status']);
        }

        return $query->orderBy('nama')->get();
    }

    public function headings(): array
    {
        return [
            'No. Anggota', 'NIK', 'Nama Lengkap', 'Tempat Lahir', 'Tanggal Lahir',
            'Jenis Kelamin', 'Alamat', 'No. HP', 'Status',
            'Kelompok', 'Desa', 'Daerah', 'Tgl Bergabung', 'Catatan',
        ];
    }

    public function map($row): array
    {
        return [
            $row->no_anggota,
            $row->nik ?? '-',
            $row->nama,
            $row->tempat_lahir ?? '-',
            $row->tgl_lahir ? $row->tgl_lahir->format('d/m/Y') : '-',
            $row->jenis_kelamin === 'L' ? 'Laki-laki' : 'Perempuan',
            $row->alamat ?? '-',
            $row->no_hp ?? '-',
            ucfirst($row->status),
            $row->kelompok ? $row->kelompok->nama : '-',
            $row->kelompok && $row->kelompok->desa ? $row->kelompok->desa->nama : '-',
            $row->kelompok && $row->kelompok->desa && $row->kelompok->desa->daerah
                ? $row->kelompok->desa->daerah->nama : '-',
            $row->tgl_bergabung ? $row->tgl_bergabung->format('d/m/Y') : '-',
            $row->catatan ?? '-',
        ];
    }

    public function styles(Worksheet $sheet)
    {
        return [
            1 => ['font' => ['bold' => true]],
        ];
    }
}
