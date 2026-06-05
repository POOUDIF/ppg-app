<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class UpdateDEmployeeAttendanceAddCheckinoutDatetimeField extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::table('d_employee_attendances', function (Blueprint $table) {
            $table->dateTime('check_in_datetime')->after('check_in')->nullable();
            $table->dateTime('check_out_datetime')->after('check_out')->nullable();
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::table('d_employee_attendances', function (Blueprint $table) {
            $table->dropColumn('check_in_datetime');
            $table->dropColumn('check_out_datetime');
        });
    }
}
