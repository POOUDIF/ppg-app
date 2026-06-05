<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateDEmployeeEducation extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::create('d_employee_education', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('id_employee');
            $table->enum('title', ['s3', 's2', 's1/d4', 'd3', 'sma', 'smp', 'sd']);
            $table->text('desc');
            $table->string('period', 255);
            $table->decimal('score', 4, 2);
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
        Schema::dropIfExists('d_employee_education');
    }
}
