<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Http\Response;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use RuntimeException;

class SessaoController extends Controller
{
    public function create(): Response
    {
        $demonstracao = null;

        if (app()->environment('local') && config('demonstracao.login')) {
            try {
                $email = config('demonstracao.email');
                $senha = config('demonstracao.senha');
                $avaliador = User::where('email', $email)->first();

                if ($avaliador && password_verify($senha, $avaliador->password)) {
                    $demonstracao = ['email' => $email, 'senha' => $senha];
                }
            } catch (QueryException) {
                // A tela de entrada também pode abrir antes da criação das tabelas.
            }
        }

        return response()->view('inicio', ['demonstracao' => $demonstracao])
            ->header('Cache-Control', 'no-store');
    }

    public function store(Request $requisicao): RedirectResponse
    {
        $dados = $requisicao->validate([
            'email' => ['required', 'email', 'max:255'],
            'senha' => ['required', 'string', 'max:72'],
        ], [
            'email.required' => 'Informe o e-mail.',
            'email.email' => 'Informe um e-mail válido.',
            'email.max' => 'O e-mail deve ter até 255 caracteres.',
            'senha.required' => 'Informe a senha.',
            'senha.string' => 'Informe uma senha válida.',
            'senha.max' => 'A senha deve ter até 72 caracteres.',
        ]);

        if (strlen($dados['senha']) > 72 || ! $this->autenticar(Str::lower($dados['email']), $dados['senha'])) {
            throw ValidationException::withMessages(['email' => 'E-mail ou senha inválidos.']);
        }

        $requisicao->session()->regenerate();

        return redirect()->intended(route('inicio'));
    }

    private function autenticar(string $email, string $senha): bool
    {
        try {
            return Auth::attempt(['email' => $email, 'password' => $senha]);
        } catch (RuntimeException $excecao) {
            if ($excecao->getMessage() !== 'This password does not use the Bcrypt algorithm.') {
                throw $excecao;
            }
            return false;
        }
    }

    public function destroy(Request $requisicao): RedirectResponse|Response
    {
        Auth::logout();
        $requisicao->session()->invalidate();
        $requisicao->session()->regenerateToken();

        if ($requisicao->expectsJson()) {
            return response()->noContent();
        }

        return redirect()->route('login');
    }
}
