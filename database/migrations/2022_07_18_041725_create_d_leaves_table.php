<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateDLeavesTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::create('d_leaves', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('id_submission');
            $table->unsignedBigInteger('id_ref_leave_type');
            $table->string('code', 20)->nullable();
            $table->unsignedBigInteger('handover')->nullable();
            $table->unsignedBigInteger('id_ref_annual_period')->nullable();
            $table->boolean('approve_handover')->default(false);
            $table->date('from');
            $table->date('until');
            $table->text('reason');
            $table->text('others')->nullable();
            $table->integer('use');
            $table->boolean('status_bl')->default(false);
            $table->timestamps();

            // foreign key
            $table->foreign('id_submission')->references('id')->on('t_employee_submissions')->onDelete('cascade')->onUpdate('cascade');
            $table->foreign('id_ref_leave_type')->references('id')->on('ref_leave_types')->onDelete('cascade')->onUpdate('cascade');
            $table->foreign('handover')->references('id')->on('m_employees')->onDelete('cascade')->onUpdate('cascade');
            $table->foreign('id_ref_annual_period')->references('id')->on('ref_annual_periods')->onDelete('cascade')->onUpdate('cascade');
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::dropIfExists('d_leaves');
    }
}
