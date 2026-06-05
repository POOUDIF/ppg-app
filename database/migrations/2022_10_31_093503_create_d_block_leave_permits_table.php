<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateDBlockLeavePermitsTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::create('d_block_leave_permits', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('id_d_emp_leave_quota');
            $table->unsignedBigInteger('id_submission');
            $table->string('title', 100)->nullable();
            $table->text('reason');
            $table->integer('amount');
            $table->timestamps();

            $table->foreign('id_d_emp_leave_quota')->references('id')->on('d_employee_leave_quotas')->onDelete('cascade')->onUpdate('cascade');
            $table->foreign('id_submission')->references('id')->on('t_employee_submissions')->onDelete('cascade')->onUpdate('cascade');
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::dropIfExists('d_block_leave_permits');
    }
}
