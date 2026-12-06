<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class AddSoftDeletesToTickets extends Migration
{
    public function up()
    {
        Schema::table('tickets', function (Blueprint $table) { $table->softDeletes(); });
    }

    public function down()
    {
        Schema::table('tickets', function (Blueprint $table) { $table->dropSoftDeletes(); });
    }
}
