<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateDEmployeeDepedent extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::create('d_employee_depedent', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('id_employee');
            $table->string('name', 100);
            $table->enum('rel', ['ayah', 'ibu', 'suami/istri', 'anak', 'saudara', 'lain']);
            $table->date('date_birth')->default('1900-01-01');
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
        Schema::dropIfExists('d_employee_depedent');
    }
}
