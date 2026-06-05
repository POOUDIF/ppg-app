<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateDEmployeeAttendancesTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::create('d_employee_attendances', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('id_employee');
            $table->unsignedBigInteger('id_ref_working_hour')->nullable();
            $table->unsignedBigInteger('id_type')->nullable();
            $table->unsignedBigInteger('id_submission')->nullable();
            $table->unsignedBigInteger('id_ref_branch_location')->nullable();
            $table->date('attendance_date');
            $table->time('check_in')->nullable();
            $table->time('check_out')->nullable();
            $table->double('lat_in', 10, 8)->nullable();
            $table->double('lng_in', 11, 8)->nullable();
            $table->double('lat_out', 10, 8)->nullable();
            $table->double('lng_out', 11, 8)->nullable();
            $table->mediumText('file_in')->nullable();
            $table->mediumText('file_out')->nullable();
            $table->timestamps();

            $table->foreign('id_employee')->references('id')->on('m_employee')->onDelete('cascade')->onUpdate('cascade');
            $table->foreign('id_ref_working_hour')->references('id')->on('ref_working_hours')->onDelete('cascade')->onUpdate('cascade');
            $table->foreign('id_type')->references('id')->on('ref_attendance_types')->onDelete('cascade')->onUpdate('cascade');
            $table->foreign('id_submission')->references('id')->on('t_employee_submissions');
            $table->foreign('id_ref_branch_location')->references('id')->on('ref_branch_locations');
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::dropIfExists('d_employee_attendances');
    }
}
