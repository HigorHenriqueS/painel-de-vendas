<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('clientes', function (Blueprint $tabela) {
            $tabela->id();
            $tabela->string('cpf', 11)->unique();
            $tabela->string('nome');
            $tabela->string('email');
            $tabela->timestamps();
        });

        DB::statement("ALTER TABLE clientes ADD CONSTRAINT clientes_cpf_formato CHECK (cpf ~ '^[0-9]{11}$')");
    }

    public function down(): void
    {
        Schema::dropIfExists('clientes');
    }
};
