<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('accounts_payable', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_id')->constrained()->cascadeOnDelete();
            // Fornecedor opcional (despesas avulsas como energia, água ou impostos podem não ter fornecedor cadastrado)
            $table->foreignId('supplier_id')->nullable()->constrained()->restrictOnDelete();
            // Vínculo opcional caso tenha tabela de pedidos de compra / entrada de peças
            $table->foreignId('purchase_order_id')->nullable()->unique()->constrained()->nullOnDelete();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();

            // Categoria ajuda no DRE da oficina (ex: 'parts', 'utilities', 'rent', 'payroll', 'taxes', 'other')
            $table->string('category', 50)->default('other');
            $table->string('document_number', 60)->nullable(); // Nº da Nota Fiscal ou Boleto
            $table->string('description');
            $table->date('issue_date');
            $table->decimal('total', 12, 2);

            $table->string('status', 30)->default('pending'); // pending, partially_paid, paid, canceled
            $table->text('notes')->nullable();

            $table->timestamps();
            $table->softDeletes();

            $table->index(['company_id', 'status', 'issue_date']);
            $table->index(['company_id', 'category']);
        });

        Schema::create('payable_installments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('account_payable_id')->constrained('accounts_payable')->cascadeOnDelete();
            $table->foreignId('paid_by')->nullable()->constrained('users')->nullOnDelete();

            $table->unsignedSmallInteger('number');
            $table->date('due_date');
            $table->decimal('amount', 12, 2);
            $table->decimal('discount', 12, 2)->default(0);
            $table->decimal('interest_fine', 12, 2)->default(0); // Juros + multa por atraso
            $table->decimal('paid_amount', 12, 2)->default(0);

            $table->string('status', 30)->default('pending'); // pending, paid, canceled
            $table->string('payment_method', 30)->nullable(); // cash, pix, boleto, card, transfer
            $table->string('barcode', 100)->nullable(); // Linha digitável do boleto para facilitar o pagamento
            $table->timestamp('paid_at')->nullable();
            $table->text('notes')->nullable();

            $table->timestamps();
            $table->softDeletes();

            $table->unique(['account_payable_id', 'number']);
            $table->index(['status', 'due_date']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('payable_installments');
        Schema::dropIfExists('accounts_payable');
    }
};