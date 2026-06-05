<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateDSubmissionApprovalsTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::create('d_submission_approvals', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('id_submission');
            $table->unsignedBigInteger('id_employee');
            $table->integer('idx');
            $table->text('msg')->nullable();
            $table->enum('status', ['submit', 'edit', 'reject', 'approve', 'revisi']);
            $table->timestamps();

            // foreign key
            $table->foreign('id_submission')->references('id')->on('t_employee_submissions')->onDelete('cascade')->onUpdate('cascade');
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
        Schema::dropIfExists('d_submission_approvals');
    }
}
