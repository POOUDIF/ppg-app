<?php

namespace App\Exports;

use Carbon\Carbon;
use Maatwebsite\Excel\Concerns\Exportable;
use Maatwebsite\Excel\Concerns\FromQuery;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;

class EmployeeExport extends \PhpOffice\PhpSpreadsheet\Cell\StringValueBinder implements FromQuery, WithHeadings, WithMapping
{
    use Exportable;

    protected $query;
    protected $headings;

    public function __construct($query)
    {
        $this->query = $query;
    }


    public function headings(): array
    {
        return [
            'Nama',
            'NIK',
            'Date of Birth',
            'KTP',
            'NPWP',
            'BPJS',
            'PTKP',
            'REKENING',
            'EMAIL 1',
            'EMAIL 2',
            'MOBILE PHONE',
            'TELEPHONE 1',
            'TELEPHONE 2',
            'ADDRESS 1',
            'ADDRESS 2',
            'JOIN DATE',
            'Early Placement',
            'Position Now',
            'Permanent Date',
        ];
    }

    public function map($employee): array
    {
        return [
            $employee->firstname . ' ' . $employee->lastname,
            $employee->nik,
            Carbon::parse($employee->date_of_birth)->format('d/m/Y'),
            $employee->no_ktp,
            $employee->no_npwp,
            $employee->no_bpjs,
            $employee->ptkp_status,
            $employee->no_rek,
            $employee->email,
            $employee->email2,
            $employee->mobile,
            $employee->phone,
            $employee->phone_two,
            $employee->address,
            $employee->address_two,
            Carbon::parse($employee->hired_at)->format('d/m/Y'),
            $employee->branch_start,
            $employee->branch_now,
            Carbon::parse($employee->permanent_at)->format('d/m/Y'),
        ];
    }

    /**
     * Fetch rows via query.
     */
    public function query()
    {
        return $this->query;
    }
}
