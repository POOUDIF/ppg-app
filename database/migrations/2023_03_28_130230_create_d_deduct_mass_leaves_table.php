<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateDDeductMassLeavesTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::create('d_deduct_mass_leaves', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('id_d_emp_leave_quota');
            $table->unsignedBigInteger('id_ref_holiday');
            $table->timestamps();

            $table->foreign('id_d_emp_leave_quota')->references('id')->on('d_employee_leave_quotas')->onDelete('cascade')->onUpdate('cascade');
            $table->foreign('id_ref_holiday')->references('id')->on('ref_holidays')->onDelete('cascade')->onUpdate('cascade');
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::dropIfExists('d_deduct_mass_leaves');
    }
}
