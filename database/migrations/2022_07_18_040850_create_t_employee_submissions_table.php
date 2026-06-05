<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateTEmployeeSubmissionsTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::create('t_employee_submissions', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('id_submission_type');
            $table->unsignedBigInteger('id_employee');
            $table->enum('status', ['submit', 'edit', 'reject', 'approve', 'revisi']);
            $table->date('payment_at')->nullable();
            $table->timestamps();

            // foreign key
            $table->foreign('id_submission_type')->references('id')->on('ref_submission_type')->onDelete('cascade')->onUpdate('cascade');
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::dropIfExists('t_employee_submissions');
    }
}
