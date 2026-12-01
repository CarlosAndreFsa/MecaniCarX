<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('service_orders', function (Blueprint $table) {
            $table->foreignId('mechanic_id')->nullable()->constrained('users')->nullOnDelete();
            $table->text('parts_request')->nullable();
            $table->time('entry_time')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('service_orders', function (Blueprint $table) {
            $table->dropForeign(['mechanic_id']);
            $table->dropColumn(['mechanic_id', 'parts_request', 'entry_time']);
        });
    }
};
