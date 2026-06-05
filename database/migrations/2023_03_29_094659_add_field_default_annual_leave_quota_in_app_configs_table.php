<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class AddFieldDefaultAnnualLeaveQuotaInAppConfigsTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::table('app_configs', function (Blueprint $table) {
            $table->tinyInteger('default_annual_leave_quota')->after('default_bl_quota')->default(12);
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::table('app_configs', function (Blueprint $table) {
            $table->dropColumn('default_annual_leave_quota');
        });
    }
}
