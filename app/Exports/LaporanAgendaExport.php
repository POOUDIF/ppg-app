<?php

namespace App\Exports;

use App\Models\Agenda;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;
use Maatwebsite\Excel\Concerns\WithStyles;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

class LaporanAgendaExport implements FromCollection, WithHeadings, WithMapping, WithStyles
{
    private $user;
    private $filters;

    public function __construct($user, array $filters = [])
    {
        $this->user    = $user;
        $this->filters = $filters;
    }

    public function collection()
    {
        $query = Agenda::scopeForUser(Agenda::with(['pembuat', 'approver']), $this->user);

        if (!empty($this->filters['status'])) $query->where('status', $this->filters['status']);
        if (!empty($this->filters['type']))   $query->where('penyelenggara_type', $this->filters['type']);
        if (!empty($this->filters['tahun']))  $query->whereYear('tgl_mulai', $this->filters['tahun']);
        if (!empty($this->filters['bulan']))  $query->whereMonth('tgl_mulai', $this->filters['bulan']);

        return $query->orderByDesc('tgl_mulai')->get();
    }

    public function headings(): array
    {
        return ['#', 'Judul', 'Level', 'Tempat', 'Tgl Mulai', 'Tgl Selesai', 'Status', 'Dibuat Oleh', 'Disetujui Oleh', 'Catatan'];
    }

    public function map($row): array
    {
        static $i = 0;
        $i++;
        return [
            $i,
            $row->judul,
            ucfirst($row->penyelenggara_type),
            $row->tempat ?? '-',
            $row->tgl_mulai ? $row->tgl_mulai->format('d/m/Y') : '-',
            $row->tgl_selesai ? $row->tgl_selesai->format('d/m/Y') : '-',
            ucfirst($row->status),
            $row->pembuat ? $row->pembuat->name : '-',
            $row->approver ? $row->approver->name : '-',
            $row->catatan_approver ?? '-',
        ];
    }

    public function styles(Worksheet $sheet)
    {
        return [1 => ['font' => ['bold' => true]]];
    }
}
