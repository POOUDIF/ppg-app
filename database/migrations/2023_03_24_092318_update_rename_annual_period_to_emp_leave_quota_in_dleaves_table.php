<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class UpdateRenameAnnualPeriodToEmpLeaveQuotaInDleavesTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::table('d_leaves', function (Blueprint $table) {
            $table->dropForeign(['id_ref_annual_period']);
            $table->renameColumn('id_ref_annual_period', 'id_d_emp_leave_quota');
            $table->foreign('id_d_emp_leave_quota')->references('id')->on('d_employee_leave_quotas')->onDelete('cascade')->onUpdate('cascade');
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::table('d_leaves', function (Blueprint $table) {
            $table->dropForeign(['id_d_emp_leave_quota']);
            $table->renameColumn('id_d_emp_leave_quota', 'id_ref_annual_period');
            $table->foreign('id_ref_annual_period')->references('id')->on('ref_annual_periods')->onDelete('cascade')->onUpdate('cascade');
        });
    }
}
