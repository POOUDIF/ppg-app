<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class UpdateReqUpdateAttendancesAddComeInLateEarlyOutOvertimeFields extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::table('req_update_attendances', function (Blueprint $table) {
            $table->dateTime('check_in_datetime')->after('check_in')->nullable();
            $table->dateTime('check_out_datetime')->after('check_out')->nullable();
            $table->integer('late_in')->after('check_out_datetime')->nullable();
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
        Schema::table('req_update_attendances', function (Blueprint $table) {
            $table->dropColumn('check_in_datetime');
            $table->dropColumn('check_out_datetime');
            $table->dropColumn('late_in');
            $table->dropColumn('early_out');
            $table->dropColumn('overtime');
        });
    }
}
