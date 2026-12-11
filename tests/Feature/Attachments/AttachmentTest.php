<?php

use App\Enums\OrganizationRole;
use App\Models\Attachment;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

// Anexos privados (RN-052 a RN-054, SEG-04, LGPD)

beforeEach(fn () => Storage::fake('local'));

test('RN-053 foto válida é gravada fora da pasta pública com nome UUID', function () {
    [$organization, $user] = organizationWithUser();
    $project = projectFor($organization);

    $this->actingAs($user)->post(route('projects.attachments.store', $project), [
        'files' => [UploadedFile::fake()->image('Planta Baixa.png', 200, 200)],
    ])->assertSessionHasNoErrors();

    $attachment = Attachment::withoutGlobalScopes()->sole();
    expect($attachment->original_name)->toBe('Planta Baixa.png')
        ->and($attachment->mime)->toBe('image/png')
        ->and($attachment->path)->toMatch('#^organizations/'.$organization->id.'/[0-9a-f-]{36}\.png$#');
    Storage::disk('local')->assertExists($attachment->path);
});

test('SEG-04 arquivo recusado: tipo não permitido, acima de 10 MB ou PHP disfarçado de imagem', function (UploadedFile $file) {
    [$organization, $user] = organizationWithUser();

    $this->actingAs($user)->post(route('projects.attachments.store', projectFor($organization)), ['files' => [$file]])
        ->assertSessionHasErrors();

    expect(Attachment::withoutGlobalScopes()->count())->toBe(0);
})->with([
    'executável' => fn () => UploadedFile::fake()->create('programa.exe', 10, 'application/x-msdownload'),
    'acima de 10 MB' => fn () => UploadedFile::fake()->create('grande.pdf', 10241, 'application/pdf'),
    'PHP renomeado para .jpg' => fn () => UploadedFile::fake()->createWithContent('foto.jpg', '<?php system($_GET["c"]); ?>'),
    'SVG (pode ter script)' => fn () => UploadedFile::fake()->createWithContent('logo.svg', '<svg xmlns="http://www.w3.org/2000/svg"><script>alert(1)</script></svg>'),
]);

test('LGPD metadados EXIF (como a localização GPS) são removidos das fotos', function () {
    [$organization, $user] = organizationWithUser();
    $original = UploadedFile::fake()->image('foto.jpg', 120, 80); // a variável mantém o arquivo temporário vivo
    $jpeg = file_get_contents($original->getRealPath());
    // Segmento APP1 "Exif" logo depois do início do JPEG, com um texto que não pode sobreviver
    $payload = "Exif\0\0GPS-LATITUDE-SECRETA";
    $withExif = substr($jpeg, 0, 2)."\xFF\xE1".pack('n', strlen($payload) + 2).$payload.substr($jpeg, 2);

    $this->actingAs($user)->post(route('projects.attachments.store', projectFor($organization)), [
        'files' => [UploadedFile::fake()->createWithContent('foto.jpg', $withExif)],
    ])->assertSessionHasNoErrors();

    $stored = Storage::disk('local')->get(Attachment::withoutGlobalScopes()->sole()->path);
    expect($stored)->not->toContain('GPS-LATITUDE-SECRETA')
        ->and(substr($stored, 0, 2))->toBe("\xFF\xD8"); // continua sendo um JPEG válido
});

test('RN-054 o arquivo só sai pela rota protegida e respeita a permissão de ver a obra', function () {
    [$organization, $admin] = organizationWithUser();
    $project = projectFor($organization);
    $this->actingAs($admin)->post(route('projects.attachments.store', $project), ['files' => [UploadedFile::fake()->image('a.webp', 50, 50)]]);
    $attachment = Attachment::withoutGlobalScopes()->sole();

    $this->actingAs($admin)->get(route('attachments.show', $attachment))
        ->assertOk()
        ->assertHeader('X-Content-Type-Options', 'nosniff')
        ->assertHeader('Content-Type', 'image/webp');

    // Colaborador fora da equipe da obra não baixa
    $worker = memberOf($organization, OrganizationRole::Collaborator);
    $this->actingAs($worker)->get(route('attachments.show', $attachment))->assertForbidden();

    // Visitante vai para o login
    auth()->logout();
    $this->get(route('attachments.show', $attachment))->assertRedirect(route('login'));
});

test('RN-054 quem enviou foto de pendência perde o direito de excluí-la ao sair da equipe', function () {
    [$organization, $worker] = organizationWithUser(OrganizationRole::Collaborator);
    $project = projectFor($organization);
    addToTeam($project, $worker);
    $this->actingAs($worker)->post(route('issues.store', $project), [
        'title' => 'Fio exposto', 'description' => 'No corredor.', 'priority' => 'high',
        'photos' => [UploadedFile::fake()->image('fio.jpg', 50, 50)],
    ]);
    $attachment = Attachment::withoutGlobalScopes()->sole();

    $project->members()->detach($worker->id);

    $this->actingAs($worker)->delete(route('attachments.destroy', $attachment))->assertForbidden();
    expect(Attachment::withoutGlobalScopes()->count())->toBe(1);
});

test('RF-028 quem edita a obra exclui o anexo, e o arquivo some do disco', function () {
    [$organization, $admin] = organizationWithUser();
    $project = projectFor($organization);
    $this->actingAs($admin)->post(route('projects.attachments.store', $project), ['files' => [UploadedFile::fake()->image('a.jpg', 50, 50)]]);
    $attachment = Attachment::withoutGlobalScopes()->sole();

    $this->actingAs($admin)->delete(route('attachments.destroy', $attachment))->assertSessionHas('success');

    Storage::disk('local')->assertMissing($attachment->path);
    expect(Attachment::withoutGlobalScopes()->count())->toBe(0);
});
