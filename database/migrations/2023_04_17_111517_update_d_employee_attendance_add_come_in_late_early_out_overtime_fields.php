<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class UpdateDEmployeeAttendanceAddComeInLateEarlyOutOvertimeFields extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::table('d_employee_attendances', function (Blueprint $table) {
            $table->integer('late_in')->after('file_out')->nullable();
            $table->integer('early_out')->after('late_in')->nullable();
            $table->integer('overtime')->after('early_out')->nullable();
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
            $table->dropColumn('late_in');
            $table->dropColumn('early_out');
            $table->dropColumn('overtime');
        });
    }
}
