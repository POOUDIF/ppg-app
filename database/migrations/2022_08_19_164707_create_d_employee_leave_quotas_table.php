<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateDEmployeeLeaveQuotasTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::create('d_employee_leave_quotas', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('id_ref_annual_period');
            $table->unsignedBigInteger('id_employee');
            $table->integer('quota');
            $table->integer('bl_quota');
            $table->timestamps();

            // foreign key
            $table->foreign('id_ref_annual_period')->references('id')->on('ref_annual_periods')->onDelete('cascade')->onUpdate('cascade');
            $table->foreign('id_employee')->references('id')->on('m_employees')->onDelete('cascade')->onUpdate('cascade');
            $table->softDeletes();
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::dropIfExists('d_employee_leave_quotas');
    }
}
