<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateRefHolidaysTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::create('ref_holidays', function (Blueprint $table) {
            $table->id();
            $table->date('date');
            $table->string('event');
            $table->year('year');
            $table->boolean('is_leave')->default(false);
            $table->unsignedBigInteger('leave_period')->nullable();
            $table->softDeletes();
            $table->timestamps();

            $table->foreign('leave_period')->references('id')->on('ref_annual_periods')->onDelete('cascade')->onUpdate('cascade');
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::dropIfExists('ref_holidays');
    }
}
