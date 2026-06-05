<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateDEmployeeWlDetail extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::create('d_employee_wl_details', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('id_d_employee_wl');
            $table->unsignedBigInteger('id_d_employee_attendance')->nullable();
            $table->date('attendance_date');
            $table->text('violation_message');
            $table->timestamps();

            $table->foreign('id_d_employee_wl')->references('id')->on('d_employee_warning_letters')->cascadeOnDelete()->cascadeOnUpdate();
            $table->foreign('id_d_employee_attendance')->references('id')->on('d_employee_attendances')->nullOnDelete()->cascadeOnUpdate();
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::dropIfExists('d_employee_wl_details');
    }
}
