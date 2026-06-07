<?php

namespace App\Imports;

use App\Models\Santri;
use App\Models\WilayahKelompok;
use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\ToCollection;
use Maatwebsite\Excel\Concerns\WithHeadingRow;
use Maatwebsite\Excel\Concerns\WithValidation;

class SantriImport implements ToCollection, WithHeadingRow, WithValidation
{
    private $createdBy;

    public function __construct(int $createdBy)
    {
        $this->createdBy = $createdBy;
    }

    public function collection(Collection $rows)
    {
        foreach ($rows as $row) {
            $kelompok = WilayahKelompok::where('nama', $row['kelompok'])->first();
            if (!$kelompok) continue;

            Santri::updateOrCreate(
                ['nik' => $row['nik'] ?: null],
                [
                    'no_anggota'    => Santri::generateNoAnggota(),
                    'nik'           => $row['nik'] ?: null,
                    'nama'          => $row['nama_lengkap'],
                    'tempat_lahir'  => $row['tempat_lahir'] ?? null,
                    'tgl_lahir'     => $this->parseDate($row['tanggal_lahir'] ?? null),
                    'jenis_kelamin' => strtoupper(substr($row['jenis_kelamin'] ?? 'L', 0, 1)) === 'P' ? 'P' : 'L',
                    'alamat'        => $row['alamat'] ?? null,
                    'no_hp'         => $row['no_hp'] ?? null,
                    'status'        => 'aktif',
                    'kelompok_id'   => $kelompok->id,
                    'tgl_bergabung' => $this->parseDate($row['tgl_bergabung'] ?? null),
                    'catatan'       => $row['catatan'] ?? null,
                    'created_by'    => $this->createdBy,
                    'updated_by'    => $this->createdBy,
                ]
            );
        }
    }

    public function rules(): array
    {
        return [
            'nama_lengkap' => 'required|string',
            'kelompok'     => 'required|string',
        ];
    }

    private function parseDate($value)
    {
        if (!$value) return null;
        try {
            return \Carbon\Carbon::parse($value)->toDateString();
        } catch (\Exception $e) {
            return null;
        }
    }
}
