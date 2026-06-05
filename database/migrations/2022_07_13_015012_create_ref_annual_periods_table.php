<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateRefAnnualPeriodsTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::create('ref_annual_periods', function (Blueprint $table) {
            $table->id();
            $table->text('name');
            $table->year('year');
            $table->integer('quota');
            $table->integer('bl_quota');
            $table->date('start_date')->nullable();
            $table->date('expired_date')->nullable();
            $table->boolean('leave_deduction')->default(false);
            $table->softDeletes();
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
        Schema::dropIfExists('ref_annual_periods');
    }
}
