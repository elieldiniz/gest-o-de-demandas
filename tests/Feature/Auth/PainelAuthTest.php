<?php

use App\Models\User;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;

// ---- US-1.1 Criar conta ---------------------------------------------------

test('visitante cria conta e entra logado no painel', function () {
    $response = $this->post('/register', [
        'name' => 'Ana Costa',
        'email' => 'ana@example.com',
        'password' => 'senha-segura-1',
        'password_confirmation' => 'senha-segura-1',
    ]);

    $this->assertAuthenticated();
    $response->assertRedirect('/demandas');
    expect(User::where('email', 'ana@example.com')->exists())->toBeTrue();
});

test('registro rejeita e-mail já cadastrado sem criar conta', function () {
    User::factory()->create(['email' => 'ana@example.com']);

    $this->post('/register', [
        'name' => 'Outra Ana',
        'email' => 'ana@example.com',
        'password' => 'senha-segura-1',
        'password_confirmation' => 'senha-segura-1',
    ])->assertSessionHasErrors('email');

    expect(User::where('email', 'ana@example.com')->count())->toBe(1);
    $this->assertGuest();
});

test('registro exige senha com no mínimo 8 caracteres', function () {
    $this->post('/register', [
        'name' => 'Ana',
        'email' => 'ana@example.com',
        'password' => 'curta7!',
        'password_confirmation' => 'curta7!',
    ])->assertSessionHasErrors('password');

    expect(User::count())->toBe(0);
});

test('registro exige confirmação de senha igual', function () {
    $this->post('/register', [
        'name' => 'Ana',
        'email' => 'ana@example.com',
        'password' => 'senha-segura-1',
        'password_confirmation' => 'diferente-123',
    ])->assertSessionHasErrors('password');

    expect(User::count())->toBe(0);
});

test('registro exige nome e e-mail válido', function () {
    $this->post('/register', [
        'name' => '',
        'email' => 'nao-e-email',
        'password' => 'senha-segura-1',
        'password_confirmation' => 'senha-segura-1',
    ])->assertSessionHasErrors(['name', 'email']);
});

test('senha é gravada somente com hash', function () {
    $this->post('/register', [
        'name' => 'Ana',
        'email' => 'ana@example.com',
        'password' => 'senha-segura-1',
        'password_confirmation' => 'senha-segura-1',
    ]);

    $user = User::firstWhere('email', 'ana@example.com');
    expect($user->password)->not->toBe('senha-segura-1')
        ->and(Hash::check('senha-segura-1', $user->password))->toBeTrue();
});

// ---- US-1.2 Entrar e sair -------------------------------------------------

test('credenciais válidas iniciam a sessão e levam ao painel', function () {
    $user = User::factory()->create();

    $this->post('/login', ['email' => $user->email, 'password' => 'password'])
        ->assertRedirect('/demandas');

    $this->assertAuthenticatedAs($user);
});

test('credenciais inválidas mostram mensagem genérica', function () {
    $user = User::factory()->create();

    $senhaErrada = $this->post('/login', ['email' => $user->email, 'password' => 'errada']);
    $emailInexistente = $this->post('/login', ['email' => 'nao@existe.com', 'password' => 'errada']);

    $senhaErrada->assertSessionHasErrors('email');
    $emailInexistente->assertSessionHasErrors('email');
    expect(session('errors')->first('email'))->toBe('E-mail ou senha incorretos.');
    $this->assertGuest();
});

test('login é bloqueado temporariamente após 5 falhas seguidas', function () {
    $user = User::factory()->create();
    RateLimiter::clear(strtolower($user->email).'|127.0.0.1');

    foreach (range(1, 5) as $_) {
        $this->post('/login', ['email' => $user->email, 'password' => 'errada']);
    }

    // Sexta tentativa, agora com a senha certa, continua bloqueada.
    $this->post('/login', ['email' => $user->email, 'password' => 'password'])
        ->assertSessionHasErrors('email');

    expect(session('errors')->first('email'))->toContain('Muitas tentativas');
    $this->assertGuest();
});

test('sair encerra a sessão e volta ao login', function () {
    $this->actingAs(User::factory()->create());

    $this->post('/logout')->assertRedirect('/login');

    $this->assertGuest();
});

// ---- US-1.3 Proteção das rotas -------------------------------------------

test('visitante é redirecionado ao login nas rotas do painel', function () {
    $this->get('/demandas')->assertRedirect('/login');
    $this->get('/')->assertRedirect('/demandas');
});

test('requisição JSON sem sessão recebe 401', function () {
    $this->getJson('/demandas')->assertUnauthorized();
});

test('usuário autenticado abre o painel e a raiz leva a ele', function () {
    $this->actingAs(User::factory()->create());

    $this->get('/demandas')->assertOk();
    $this->get('/')->assertRedirect('/demandas');
});

test('usuário autenticado em login ou registro vai ao painel', function () {
    $this->actingAs(User::factory()->create());

    $this->get('/login')->assertRedirect('/demandas');
    $this->get('/register')->assertRedirect('/demandas');
});
