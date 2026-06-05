<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateDSubmissionAttachmentsTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::create('d_submission_attachments', function (Blueprint $table) {
            $table->id();
            $table->unsignedInteger('id_submission');
            $table->text('real_name');
            $table->text('name');
            $table->timestamps();

            // foreign key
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
        Schema::dropIfExists('d_submission_attachments');
    }
}
