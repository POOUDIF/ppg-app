<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateRefWorkingHoursTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::create('ref_working_hours', function (Blueprint $table) {
            $table->id();
            $table->string('name', 50);
            $table->time('time_in');
            $table->time('time_out');
            $table->boolean('holiday_rule')->default(false);
            $table->json('working_days');
            $table->unsignedBigInteger('id_wh_opt')->nullable();
            $table->json('selected_for')->nullable();
            $table->softDeletes();
            $table->timestamps();

            $table->foreign('id_wh_opt')->references('id')->on('ref_working_hour_opts')->onDelete('cascade')->onUpdate('cascade');
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::dropIfExists('ref_working_hours');
    }
}
