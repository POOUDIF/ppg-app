<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class AddCustNmPromDtToDEmpSubAgendasTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::table('d_emp_sub_agendas', function (Blueprint $table) {
            // Customer name returned from HOPES selectCust, stored to avoid re-lookup on edit
            $table->string('cust_nm')->nullable()->after('cix_no');
            // Payment promise date — required by HOPES insertAHO when sub_cd = 100 (Janji Bayar)
            $table->date('prom_dt')->nullable()->after('sub_cd');
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::table('d_emp_sub_agendas', function (Blueprint $table) {
            $table->dropColumn(['cust_nm', 'prom_dt']);
        });
    }
}
