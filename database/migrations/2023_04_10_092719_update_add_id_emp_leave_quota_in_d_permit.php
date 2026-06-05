<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class UpdateAddIdEmpLeaveQuotaInDPermit extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::table('d_permits', function (Blueprint $table) {
            $table->unsignedBigInteger('id_d_emp_leave_quota')->after('is_cut_leave')->nullable();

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
        Schema::table('d_permits', function (Blueprint $table) {
            $table->dropForeign(['id_d_emp_leave_quota']);
            $table->dropColumn('id_d_emp_leave_quota');
        });
    }
}
