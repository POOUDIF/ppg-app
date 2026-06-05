<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class UpdateAppConfigForWl extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::table('app_configs', function (Blueprint $table) {
            $table->json('wl_exclude_employee')->after('agenda_position_rule')->nullable();
            $table->tinyInteger('wl_max_late_tolerance')->after('wl_exclude_employee')->default(15);
            $table->tinyInteger('attendance_foul_accumulate')->after('wl_max_late_tolerance')->default(5);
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
            $table->dropColumn(['wl_exclude_employee', 'wl_max_late_tolerance', 'attendance_foul_accumulate']);
        });
    }
}
