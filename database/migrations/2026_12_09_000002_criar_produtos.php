<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('produtos', function (Blueprint $tabela) {
            $tabela->id();
            $tabela->string('origem', 32);
            $tabela->string('codigo_catalogo');
            $tabela->string('nome');
            $tabela->unique(['origem', 'codigo_catalogo']);
            $tabela->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('produtos');
    }
};
