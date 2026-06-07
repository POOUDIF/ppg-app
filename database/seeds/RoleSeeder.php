<?php

use App\Models\Role;
use Illuminate\Database\Seeder;

class RoleSeeder extends Seeder
{
    public function run()
    {
        $roles = [
            ['name' => 'Super Admin',          'slug' => 'super_admin',          'level' => 'system',   'is_system' => true],
            ['name' => 'Admin',                'slug' => 'admin',                'level' => 'system',   'is_system' => true],
            ['name' => 'Ketua Daerah',         'slug' => 'ketua_daerah',         'level' => 'daerah',   'is_system' => false],
            ['name' => 'Sekretaris Daerah',    'slug' => 'sekretaris_daerah',    'level' => 'daerah',   'is_system' => false],
            ['name' => 'Bendahara Daerah',     'slug' => 'bendahara_daerah',     'level' => 'daerah',   'is_system' => false],
            ['name' => 'Ketua Desa',           'slug' => 'ketua_desa',           'level' => 'desa',     'is_system' => false],
            ['name' => 'Sekretaris Desa',      'slug' => 'sekretaris_desa',      'level' => 'desa',     'is_system' => false],
            ['name' => 'Bendahara Desa',       'slug' => 'bendahara_desa',       'level' => 'desa',     'is_system' => false],
            ['name' => 'Ketua Kelompok',       'slug' => 'ketua_kelompok',       'level' => 'kelompok', 'is_system' => false],
            ['name' => 'Sekretaris Kelompok',  'slug' => 'sekretaris_kelompok',  'level' => 'kelompok', 'is_system' => false],
            ['name' => 'Anggota',              'slug' => 'anggota',              'level' => 'kelompok', 'is_system' => false],
        ];

        foreach ($roles as $role) {
            Role::updateOrCreate(['slug' => $role['slug']], $role);
        }
    }
}
