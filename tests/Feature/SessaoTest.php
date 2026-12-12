<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class SessaoTest extends TestCase
{
    use DatabaseTransactions;

    public function test_visitante_e_redirecionado_para_entrar(): void
    {
        $this->get('/')->assertRedirect('/entrar');
        $this->get('/entrar')->assertOk();
        $this->post('/sair')->assertRedirect('/entrar');
    }

    public function test_usuario_pode_entrar_e_sair(): void
    {
        $usuario = $this->criarUsuario();

        $this->assertTrue(Hash::check('Senha de teste 123!', $usuario->password));
        $this->post('/entrar', ['email' => 'OPERADOR@example.test', 'senha' => 'Senha de teste 123!'])
            ->assertRedirect('/');
        $this->assertAuthenticatedAs($usuario);
        $this->get('/')->assertOk();
        $this->get('/entrar')->assertRedirect('/');

        $this->post('/sair')->assertRedirect('/entrar');
        $this->assertGuest();
        $this->get('/')->assertRedirect('/entrar');
    }

    public function test_credenciais_invalidas_nao_abrem_sessao_nem_gravam_senha_na_entrada_anterior(): void
    {
        $this->criarUsuario();

        $this->from('/entrar')->post('/entrar', ['email' => 'operador@example.test', 'senha' => 'invalida'])
            ->assertRedirect('/entrar')
            ->assertSessionHasErrors(['email' => 'E-mail ou senha inválidos.'])
            ->assertSessionMissing('_old_input.senha');

        $this->assertGuest();
    }

    public function test_logout_da_interface_react_invalida_sessao_e_retorna_sem_conteudo(): void
    {
        $this->actingAs($this->criarUsuario());
        $this->get('/')->assertOk()->assertSee('name="nome-usuario" content="Operador de Teste"', false);
        $this->postJson('/sair')->assertNoContent();
        $this->assertGuest();
        $this->getJson('/consultas/indicadores')->assertUnauthorized();
    }

    public function test_login_limita_tentativas(): void
    {
        config(['cache.default' => 'array']);
        $this->withServerVariables(['REMOTE_ADDR' => '192.0.2.25']);

        for ($tentativa = 0; $tentativa < 8; $tentativa++) {
            $this->post('/entrar', ['email' => 'operador@example.test', 'senha' => 'invalida'])
                ->assertSessionHasErrors('email');
        }

        $this->post('/entrar', ['email' => 'operador@example.test', 'senha' => 'invalida'])
            ->assertTooManyRequests();
    }

    public function test_comando_cria_usuario_com_senha_protegida(): void
    {
        $this->artisan('usuarios:criar', ['email' => 'OPERADOR@example.test'])
            ->expectsQuestion('Nome', 'Operador de Teste')
            ->expectsQuestion('Senha (12 a 72 caracteres)', 'Senha de teste 123!')
            ->expectsQuestion('Confirme a senha', 'Senha de teste 123!')
            ->assertSuccessful();

        $usuario = User::where('email', 'operador@example.test')->firstOrFail();

        $this->assertSame('Operador de Teste', $usuario->nome);
        $this->assertTrue(Hash::check('Senha de teste 123!', $usuario->password));
        $this->assertArrayNotHasKey('password', $usuario->toArray());
    }

    public function test_senha_inserida_sem_hash_pode_ser_corrigida_sem_recriar_usuario(): void
    {
        $usuario = $this->criarUsuario();
        DB::table('usuarios')->where('id', $usuario->id)->update(['password' => 'valor-sem-hash']);

        $this->from('/entrar')->post('/entrar', [
            'email' => $usuario->email,
            'senha' => 'valor-sem-hash',
        ])->assertRedirect('/entrar')->assertSessionHasErrors('email');
        $this->assertGuest();

        $this->artisan('usuarios:criar', ['email' => $usuario->email, '--redefinir-senha' => true])
            ->expectsQuestion('Senha (12 a 72 caracteres)', 'Nova senha de teste 123!')
            ->expectsQuestion('Confirme a senha', 'Nova senha de teste 123!')
            ->assertSuccessful();

        $this->assertDatabaseCount('usuarios', 1);
        $this->post('/entrar', ['email' => $usuario->email, 'senha' => 'Nova senha de teste 123!'])
            ->assertRedirect('/');
        $this->assertAuthenticatedAs($usuario);
    }

    private function criarUsuario(): User
    {
        return User::create([
            'nome' => 'Operador de Teste',
            'email' => 'operador@example.test',
            'password' => 'Senha de teste 123!',
        ]);
    }
}
