<?php

use App\Models\WilayahDaerah;
use App\Models\WilayahDesa;
use App\Models\WilayahKelompok;
use Illuminate\Database\Seeder;

class WilayahSeeder extends Seeder
{
    public function run()
    {
        $daerah = WilayahDaerah::updateOrCreate(
            ['kode' => 'DAE-001'],
            ['nama' => 'Bekasi Barat', 'alamat' => 'Bekasi Barat, Kota Bekasi, Jawa Barat']
        );

        $desaData = [
            ['kode' => 'DES-001', 'nama' => 'Bintara',     'alamat' => 'Bintara, Bekasi Barat'],
            ['kode' => 'DES-002', 'nama' => 'Kranji',      'alamat' => 'Kranji, Bekasi Barat'],
            ['kode' => 'DES-003', 'nama' => 'Kota Baru',   'alamat' => 'Kota Baru, Bekasi Barat'],
            ['kode' => 'DES-004', 'nama' => 'Margahayu',   'alamat' => 'Margahayu, Bekasi Barat'],
            ['kode' => 'DES-005', 'nama' => 'Jakasampurna','alamat' => 'Jakasampurna, Bekasi Barat'],
        ];

        $kelompokData = [
            'DES-001' => [
                ['kode' => 'KEL-001', 'nama' => 'Kelompok Bintara 1'],
                ['kode' => 'KEL-002', 'nama' => 'Kelompok Bintara 2'],
            ],
            'DES-002' => [
                ['kode' => 'KEL-003', 'nama' => 'Kelompok Kranji 1'],
                ['kode' => 'KEL-004', 'nama' => 'Kelompok Kranji 2'],
            ],
            'DES-003' => [
                ['kode' => 'KEL-005', 'nama' => 'Kelompok Kota Baru 1'],
            ],
            'DES-004' => [
                ['kode' => 'KEL-006', 'nama' => 'Kelompok Margahayu 1'],
                ['kode' => 'KEL-007', 'nama' => 'Kelompok Margahayu 2'],
            ],
            'DES-005' => [
                ['kode' => 'KEL-008', 'nama' => 'Kelompok Jakasampurna 1'],
            ],
        ];

        foreach ($desaData as $d) {
            $desa = WilayahDesa::updateOrCreate(
                ['kode' => $d['kode']],
                array_merge($d, ['daerah_id' => $daerah->id])
            );

            foreach ($kelompokData[$d['kode']] ?? [] as $k) {
                WilayahKelompok::updateOrCreate(
                    ['kode' => $k['kode']],
                    array_merge($k, ['desa_id' => $desa->id])
                );
            }
        }
    }
}
