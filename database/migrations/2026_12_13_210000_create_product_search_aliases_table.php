<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateProductSearchAliasesTable extends Migration
{
    public function up()
    {
        Schema::create('product_search_aliases', function (Blueprint $table) {
            $table->id();
            $table->foreignId('product_id')->constrained()->cascadeOnDelete();
            $table->string('phrase', 120);
            $table->unique(['product_id', 'phrase']);
        });
    }

    public function down()
    {
        Schema::dropIfExists('product_search_aliases');
    }
}
