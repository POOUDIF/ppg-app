<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class UpdateAddStartExpiredDateToDEmployeeLeaveQuotasTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::table('d_employee_leave_quotas', function (Blueprint $table) {
            $table->dropColumn('id_ref_annual_period');
            $table->date('start_date')->after('bl_quota')->default('1970-01-01');
            $table->date('expired_date')->after('start_date')->default('1970-01-01');
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::table('d_employee_leave_quotas', function (Blueprint $table) {
            $table->unsignedBigInteger('id_ref_annual_period');
            $table->dropColumn('start_date');
            $table->dropColumn('expired_date');
            $table->foreign('id_ref_annual_period')->references('id')->on('ref_annual_periods')->onDelete('cascade')->onUpdate('cascade');
        });
    }
}
