<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

class CreateCustomerClassesTable extends Migration
{
    public function up()
    {
        Schema::create('customer_classes', function (Blueprint $table) {
            $table->id();
            $table->string('name', 100)->unique();
            $table->string('slug', 100)->unique();
            $table->unsignedInteger('minimum_orders')->unique();
            $table->timestamps();
        });
        foreach (\App\Models\CustomerClass::DEFAULTS as $row) {
            DB::table('customer_classes')->insert($row + ['created_at' => now(), 'updated_at' => now()]);
        }
    }
    public function down() { Schema::dropIfExists('customer_classes'); }
}
