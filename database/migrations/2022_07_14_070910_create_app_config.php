<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateAppConfig extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::create('app_configs', function (Blueprint $table) {
            $table->id();
            $table->tinyInteger('leave_lvl');
            $table->tinyInteger('permit_lvl');
            $table->tinyInteger('outpatient_lvl');
            $table->char('leave_limit_anually')->default('05-01');
            $table->tinyInteger('limit_leave');
            $table->integer('attendance_location_radius');
            $table->tinyInteger('limit_device');
            $table->tinyInteger('default_bl_quota');
            $table->tinyInteger('limit_leave_maternity');
            $table->tinyInteger('leave_maternity_interlude_days');
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::dropIfExists('app_configs');
    }
}
