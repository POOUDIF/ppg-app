<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateDEmployeeAttendanceReviews extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::create('d_employee_attendance_reviews', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('id_employee');
            $table->integer('total_absent');
            $table->integer('total_late');
            $table->string('month_period', 8);
            $table->timestamps();

            // foreign key
            $table->foreign('id_employee')->references('id')->on('m_employees')->onDelete('cascade')->onUpdate('cascade');
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::dropIfExists('d_employee_attendance_reviews');
    }
}
