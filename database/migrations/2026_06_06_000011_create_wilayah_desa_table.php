<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateWilayahDesaTable extends Migration
{
    public function up()
    {
        Schema::create('wilayah_desa', function (Blueprint $table) {
            $table->id();
            $table->foreignId('daerah_id')->constrained('wilayah_daerah')->cascadeOnDelete();
            $table->string('kode', 20)->unique();
            $table->string('nama');
            $table->text('alamat')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });
    }

    public function down()
    {
        Schema::dropIfExists('wilayah_desa');
    }
}
