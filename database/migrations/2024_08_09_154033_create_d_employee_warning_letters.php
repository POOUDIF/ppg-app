<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateDEmployeeWarningLetters extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::create('d_employee_warning_letters', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('id_employee');
            $table->unsignedBigInteger('id_warning_letter_category')->nullable();
            $table->string('doc_no', 20)->nullable();
            $table->date('active_from');
            $table->date('active_until');
            $table->json('warning_list');
            $table->boolean('is_active')->default(true);
            $table->timestamp('published_at')->nullable();
            $table->timestamps();

            // foreign key
            $table->foreign('id_warning_letter_category')->references('id')->on('warning_letter_categories')->nullOnDelete()->cascadeOnUpdate();
            $table->foreign('id_employee')->references('id')->on('m_employees')->cascadeOnDelete()->cascadeOnUpdate();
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
        Schema::dropIfExists('d_employee_warning_letters');
    }
}
