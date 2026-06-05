<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class UpdateAppConfigsAddDefaultSpecialLeaveQuota extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::table('app_configs', function (Blueprint $table) {
            $table->smallInteger('default_special_leave_quota')->after('default_annual_leave_quota_bod')->default(22);
            $table->smallInteger('default_special_leave_year_appear')->after('default_special_leave_quota')->default(5);
            $table->smallInteger('default_special_leave_year_expired')->after('default_special_leave_year_appear')->default(2);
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
            $table->dropColumn('default_special_leave_quota');
            $table->dropColumn('default_special_leave_year_appear');
            $table->dropColumn('default_special_leave_year_expired');
        });
    }
}
