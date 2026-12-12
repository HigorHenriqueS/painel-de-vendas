<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;

class CriarUsuario extends Command
{
    protected $signature = 'usuarios:criar {email} {--redefinir-senha : Atualiza a senha de um usuário existente}';

    protected $description = 'Cria um usuário com acesso ao Painel de Vendas';

    public function handle(): int
    {
        $email = Str::lower(trim($this->argument('email')));
        $redefinir = $this->option('redefinir-senha');
        $usuario = $redefinir ? User::where('email', $email)->first() : null;

        if ($redefinir && $usuario === null) {
            $this->error('Usuário não encontrado.');

            return self::FAILURE;
        }

        $dados = [
            'nome' => $usuario ? $usuario->nome : $this->ask('Nome'),
            'email' => $email,
            'senha' => $this->secret('Senha (12 a 72 caracteres)', false),
            'senha_confirmation' => $this->secret('Confirme a senha', false),
        ];

        $validador = Validator::make($dados, [
            'nome' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', ...($usuario ? [] : ['unique:usuarios,email'])],
            'senha' => ['required', 'string', 'min:12', 'max:72', 'confirmed'],
        ], [
            'nome.required' => 'Informe o nome.',
            'nome.max' => 'O nome deve ter até 255 caracteres.',
            'email.required' => 'Informe o e-mail.',
            'email.email' => 'Informe um e-mail válido.',
            'email.max' => 'O e-mail deve ter até 255 caracteres.',
            'email.unique' => 'Já existe um usuário com esse e-mail.',
            'senha.required' => 'Informe a senha.',
            'senha.min' => 'A senha deve ter pelo menos 12 caracteres.',
            'senha.max' => 'A senha deve ter até 72 caracteres.',
            'senha.confirmed' => 'A confirmação da senha está diferente.',
        ]);

        if ($validador->fails()) {
            foreach ($validador->errors()->all() as $mensagem) {
                $this->error($mensagem);
            }

            return self::FAILURE;
        }

        if (strlen($dados['senha']) > 72) {
            $this->error('A senha deve ter até 72 bytes.');

            return self::FAILURE;
        }

        if ($usuario) {
            $usuario->update(['password' => $dados['senha']]);
            $this->info('Senha redefinida.');
        } else {
            User::create(['nome' => $dados['nome'], 'email' => $dados['email'], 'password' => $dados['senha']]);
            $this->info('Usuário criado.');
        }

        return self::SUCCESS;
    }
}
