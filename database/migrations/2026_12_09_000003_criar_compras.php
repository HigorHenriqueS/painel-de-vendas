<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('compras', function (Blueprint $tabela) {
            $tabela->id();
            $tabela->foreignId('cliente_id')->constrained('clientes')->restrictOnDelete();
            $tabela->string('codigo_referencia')->unique();
            $tabela->string('nome_cliente');
            $tabela->string('email_cliente');
            $tabela->decimal('valor_total', 14, 2);
            $tabela->decimal('desconto', 14, 2)->default(0);
            $tabela->timestampTz('data_compra');
            $tabela->text('observacoes')->nullable();
            $tabela->index(['data_compra', 'id']);
            $tabela->index(['cliente_id', 'data_compra']);
            $tabela->index('valor_total');
            $tabela->index('email_cliente');
            $tabela->timestamps();
        });

        DB::statement('ALTER TABLE compras ADD CONSTRAINT compras_valores_validos CHECK (valor_total >= 0 AND desconto >= 0)');
    }

    public function down(): void
    {
        Schema::dropIfExists('compras');
    }
};
