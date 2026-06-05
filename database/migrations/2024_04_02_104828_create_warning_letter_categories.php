<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateWarningLetterCategories extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::create('warning_letter_categories', function (Blueprint $table) {
            $table->id();
            $table->unsignedInteger('id_parent')->nullable();
            $table->string('name', 100);
            $table->integer('active_month');
            $table->timestamps();

            // foreign key
            $table->foreign('id_parent')->references('id')->on('warning_letter_categories')->nullOnDelete()->cascadeOnUpdate();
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
        Schema::dropIfExists('warning_letter_categories');
    }
}
