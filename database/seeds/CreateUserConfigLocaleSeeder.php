<?php

use App\Models\Employee;
use App\Models\UserConfig;
use Carbon\Carbon;
use Illuminate\Database\Seeder;

class CreateUserConfigLocaleSeeder extends Seeder
{
    /**
     * Run the database seeds.
     *
     * @return void
     */
    public function run()
    {
        $employees = Employee::whereNull('terminated_at')->with('user:id,id_employee,email')->get();
        $employees->each(function ($employee, $key) {
            if ($employee->user) {
                dump($employee->id);
                UserConfig::updateOrInsert(
                    ['id_user' => $employee->user['id']],
                    [
                        'id_user'       => $employee->user['id'],
                        'locale'        => "en",
                        'created_at'    => Carbon::now(),
                        'updated_at'    => Carbon::now(),
                    ]
                );
            }
        });
    }
}
