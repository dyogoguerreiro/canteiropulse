<?php

use App\Enums\OrganizationRole;
use App\Models\AuditLog;
use App\Models\User;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;

// Usuários, papéis e configurações da empresa (RF-011 a RF-018, RF-137 a RF-139, SEG-03)

test('RF-011 administrador convida usuário novo, que recebe o link para criar a senha', function () {
    Notification::fake();
    [$organization, $admin] = organizationWithUser();

    $this->actingAs($admin)->post(route('users.store'), [
        'name' => 'Paula Nunes', 'email' => 'PAULA@Exemplo.com', 'role' => OrganizationRole::Estimator->value,
    ])->assertRedirect(route('users.index'));

    $user = User::where('email', 'paula@exemplo.com')->sole();
    expect($organization->users()->whereKey($user->id)->exists())->toBeTrue();
    setPermissionsTeamId($organization->id);
    expect($user->fresh()->hasRole('estimator'))->toBeTrue();
    Notification::assertSentTo($user, ResetPassword::class);
});

test('RF-011 e-mail já cadastrado em outra empresa vincula a mesma conta', function () {
    Notification::fake();
    [$organization, $admin] = organizationWithUser();
    [, $existing] = organizationWithUser();

    $this->actingAs($admin)->post(route('users.store'), ['name' => 'Qualquer', 'email' => $existing->email, 'role' => 'collaborator'])
        ->assertSessionHasNoErrors();

    expect(User::where('email', $existing->email)->count())->toBe(1)
        ->and($existing->organizations()->count())->toBe(2);
});

test('RF-014 troca de papel e proteção do último administrador (RN-005)', function () {
    [$organization, $admin] = organizationWithUser();

    $this->actingAs($admin)->put(route('users.update', $admin), ['role' => 'manager'])
        ->assertSessionHas('error', __('users.last_admin'));

    $other = memberOf($organization, OrganizationRole::Collaborator);
    $this->actingAs($admin)->put(route('users.update', $other), ['role' => 'technical_lead'])->assertSessionHas('success');

    setPermissionsTeamId($organization->id);
    expect($other->fresh()->hasRole('technical_lead'))->toBeTrue()
        ->and($other->fresh()->hasRole('collaborator'))->toBeFalse()
        ->and(AuditLog::where('action', 'user.role_changed')->exists())->toBeTrue();
});

test('RF-016 usuário desativado perde o acesso na hora, mas continua no histórico (RN-004)', function () {
    [$organization, $admin] = organizationWithUser();
    $worker = memberOf($organization, OrganizationRole::Manager);

    $this->actingAs($worker)->get(route('projects.index'))->assertOk();

    $this->actingAs($admin)->post(route('users.toggle', $worker))->assertSessionHas('success');

    $this->actingAs($worker)->get(route('projects.index'))->assertRedirect(route('login'));
    expect(User::find($worker->id))->not->toBeNull(); // não foi apagado
});

test('RF-016 o administrador não desativa a si mesmo', function () {
    [, $admin] = organizationWithUser();

    $this->actingAs($admin)->post(route('users.toggle', $admin))->assertForbidden();
});

test('SEG-03 colaborador não acessa usuários nem configurações', function (string $route) {
    [, $user] = organizationWithUser(OrganizationRole::Collaborator);

    $this->actingAs($user)->get(route($route))->assertForbidden();
})->with(['users.index', 'users.create', 'settings.index', 'settings.roles', 'settings.audit']);

test('SEG-03 gerente consulta usuários, mas não convida nem altera configurações', function () {
    [, $user] = organizationWithUser(OrganizationRole::Manager);

    $this->actingAs($user)->get(route('users.index'))->assertOk();
    $this->actingAs($user)->get(route('users.create'))->assertForbidden();
    $this->actingAs($user)->put(route('settings.update'), ['name' => 'X'])->assertForbidden();
});

test('RF-008 / RF-138 administrador altera dados e preferências da empresa', function () {
    [$organization, $admin] = organizationWithUser();

    $this->actingAs($admin)->put(route('settings.update'), [
        'name' => 'Construtora Nova', 'person_type' => 'PJ', 'document' => '11.222.333/0001-44',
        'locale' => 'en', 'currency' => 'USD', 'theme' => 'light',
    ])->assertSessionHas('success');

    $organization->refresh();
    expect($organization->name)->toBe('Construtora Nova')
        ->and($organization->setting('locale'))->toBe('en')
        ->and($organization->setting('theme'))->toBe('light');

    // O CNPJ entra mascarado na auditoria
    $log = AuditLog::where('action', 'organization.updated')->sole();
    expect(json_encode($log->new_values))->not->toContain('11.222.333/0001-44');
});

test('RF-016 administrador envia o logotipo, guardado em pasta privada e servido só para a empresa', function () {
    Storage::fake('local');
    [$organization, $admin] = organizationWithUser();
    $data = ['name' => $organization->name, 'person_type' => 'PJ', 'locale' => 'pt_BR', 'currency' => 'BRL', 'theme' => 'dark', 'logo' => UploadedFile::fake()->image('logo.png', 120, 60)];

    $this->actingAs($admin)->put(route('settings.update'), $data)->assertSessionHas('success');

    $path = $organization->refresh()->setting('logo');
    expect($path)->toStartWith('organizations/'.$organization->id.'/logo/');
    Storage::disk('local')->assertExists($path);
    expect($organization->logoDataUri())->toStartWith('data:image/png;base64,');
    $this->actingAs($admin)->get(route('budgets.pdf', budgetWithItem($organization, $admin)))->assertOk();
    $this->actingAs($admin)->get(route('settings.logo'))->assertOk()->assertHeader('X-Content-Type-Options', 'nosniff');

    // Outra empresa não enxerga este logotipo: recebe o dela (inexistente)
    [, $stranger] = organizationWithUser();
    $this->actingAs($stranger)->get(route('settings.logo'))->assertNotFound();
});

test('RF-016 / SEG-04 logotipo que não é imagem é recusado', function () {
    Storage::fake('local');
    [$organization, $admin] = organizationWithUser();
    $fake = UploadedFile::fake()->createWithContent('logo.png', '<?php echo 1;');

    $this->actingAs($admin)->put(route('settings.update'), ['name' => $organization->name, 'person_type' => 'PJ', 'locale' => 'pt_BR', 'currency' => 'BRL', 'theme' => 'dark', 'logo' => $fake])
        ->assertSessionHasErrors('logo');
    expect($organization->refresh()->setting('logo'))->toBeNull();
});

test('RF-137 / RF-139 matriz de papéis e auditoria abrem para o administrador', function () {
    [, $admin] = organizationWithUser();

    $this->actingAs($admin)->get(route('settings.roles'))->assertOk()->assertSee(OrganizationRole::Estimator->label());
    $this->actingAs($admin)->get(route('settings.audit'))->assertOk();
});
