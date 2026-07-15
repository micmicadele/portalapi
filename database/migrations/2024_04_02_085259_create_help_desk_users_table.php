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
        Schema::connection('system')->create('lb_helpdesk_users', function (Blueprint $table) {
            $table->id('uid');
            $table->string('emp_id');
            $table->string('role');
            $table->string('created_by');
            $table->tinyInteger('isAdmin')->nullable()->default(0);
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::dropIfExists('lb_helpdesk_users');
    }
};
