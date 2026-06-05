<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateReqUpdateAttendancesTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::create('req_update_attendances', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('id_employee_attendance');
            $table->date('attendance_date');
            $table->time('check_in')->nullable();
            $table->time('check_out')->nullable();
            $table->text('description');
            $table->enum('status', ['submit', 'approve', 'reject'])->default('submit');
            $table->boolean('is_active')->nullable();
            $table->text('attachment')->nullable();
            $table->timestamps();

            $table->foreign('id_employee_attendance')->references('id')->on('d_employee_attendances')->onDelete('cascade')->onUpdate('cascade');
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::dropIfExists('req_update_attendances');
    }
}
