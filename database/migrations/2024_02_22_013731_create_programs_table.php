<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::connection('portal')->create('lbprograms', function (Blueprint $table) {
            $table->id('ProgramId');
            $table->string('ProgramName');
            $table->string('ProgramUrl');
            $table->string('Descrip');
            $table->string('Logo');
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::dropIfExists('lbprograms');
    }
};
