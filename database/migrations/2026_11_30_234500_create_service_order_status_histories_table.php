<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('service_order_status_histories', function (Blueprint $table) {
            $table->id();
            $table->foreignId('service_order_id')->constrained()->cascadeOnDelete();
            $table->string('from_status')->nullable();
            $table->string('to_status');
            $table->foreignId('changed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->dateTime('changed_at');
            $table->dateTime('vehicle_exit_at')->nullable();
            $table->boolean('is_baseline')->default(false);
            $table->timestamps();
            $table->index(['service_order_id', 'changed_at']);
        });

        $baselineAt = now();

        DB::table('service_orders')
            ->select(['id', 'status'])
            ->orderBy('id')
            ->chunkById(500, function ($orders) use ($baselineAt) {
                $rows = $orders->map(fn ($order) => [
                    'service_order_id' => $order->id,
                    'from_status' => null,
                    'to_status' => $order->status ?: 'open',
                    'changed_by' => null,
                    'changed_at' => $baselineAt,
                    'vehicle_exit_at' => null,
                    'is_baseline' => true,
                    'created_at' => $baselineAt,
                    'updated_at' => $baselineAt,
                ])->all();

                DB::table('service_order_status_histories')->insert($rows);
            });
    }

    public function down(): void
    {
        Schema::dropIfExists('service_order_status_histories');
    }
};
