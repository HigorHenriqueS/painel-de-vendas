<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('itens_compra', function (Blueprint $tabela) {
            $tabela->id();
            $tabela->foreignId('compra_id')->constrained('compras')->restrictOnDelete();
            $tabela->foreignId('produto_id')->constrained('produtos')->restrictOnDelete();
            $tabela->string('nome_produto');
            $tabela->integer('quantidade');
            $tabela->decimal('valor_unitario', 14, 2);
            $tabela->decimal('valor_total', 14, 2);
            $tabela->index('compra_id');
            $tabela->index(['produto_id', 'compra_id']);
            $tabela->timestamps();
        });

        DB::statement('ALTER TABLE itens_compra ADD CONSTRAINT itens_compra_valores_validos CHECK (quantidade > 0 AND valor_unitario >= 0 AND valor_total >= 0)');
    }

    public function down(): void
    {
        Schema::dropIfExists('itens_compra');
    }
};
