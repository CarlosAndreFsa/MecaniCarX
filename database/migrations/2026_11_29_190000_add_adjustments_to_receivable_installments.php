<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('receivable_installments', function (Blueprint $table) {
            $table->decimal('interest', 12, 2)->default(0)->after('amount');
            $table->decimal('fine', 12, 2)->default(0)->after('interest');
            $table->decimal('discount', 12, 2)->default(0)->after('fine');
        });
    }

    public function down(): void
    {
        Schema::table('receivable_installments', function (Blueprint $table) {
            $table->dropColumn(['interest', 'fine', 'discount']);
        });
    }
};
