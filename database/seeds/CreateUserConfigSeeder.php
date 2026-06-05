<?php

use App\Models\UserConfig;
use Carbon\Carbon;
use Illuminate\Database\Seeder;

class CreateUserConfigSeeder extends Seeder
{
    /**
     * Run the database seeds.
     *
     * @return void
     */
    public function run()
    {
        $config = [
            'id_user' => 32,
            'limit_edit' => Carbon::now(),
        ];

        UserConfig::create($config);
    }
}
