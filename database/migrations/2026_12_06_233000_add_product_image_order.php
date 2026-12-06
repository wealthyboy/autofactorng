<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class AddProductImageOrder extends Migration
{
    public function up()
    {
        Schema::table('images', function (Blueprint $table) {
            $table->unsignedInteger('sort_order')->default(0);
            $table->boolean('is_default')->default(false);
        });
    }
    public function down()
    {
        Schema::table('images', function (Blueprint $table) { $table->dropColumn(['sort_order', 'is_default']); });
    }
}
