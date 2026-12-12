<?php

use App\Models\User;
use Illuminate\Database\Migrations\Migration;

return new class extends Migration
{
    public function up(): void
    {
        if (! app()->environment('local') || ! config('demonstracao.login')) {
            return;
        }

        User::firstOrCreate(
            ['email' => config('demonstracao.email')],
            ['nome' => 'Conta de exemplo', 'password' => config('demonstracao.senha')],
        );
    }

    public function down(): void
    {
        // Preserva a conta caso a senha tenha sido alterada depois da instalação.
    }
};
