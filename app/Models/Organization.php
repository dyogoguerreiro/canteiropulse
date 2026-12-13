<?php

namespace App\Models;

use App\Enums\PersonType;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Support\Facades\Storage;

/** Empresa ou profissional que usa a plataforma: raiz de todos os dados (TCC 4.3). */
class Organization extends Model
{
    use HasFactory;

    /** Valores padrão de organizations.settings (RF-138, RF-145). */
    public const DEFAULT_SETTINGS = ['locale' => 'pt_BR', 'currency' => 'BRL', 'theme' => 'dark'];

    protected $fillable = ['name', 'person_type', 'document', 'email', 'phone', 'address', 'settings'];

    protected function casts(): array
    {
        return [
            'person_type' => PersonType::class,
            'settings' => 'array',
        ];
    }

    public function users(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'organization_users')
            ->withPivot(['is_active', 'joined_at'])
            ->withTimestamps();
    }

    /** Pessoas com vínculo ativo: as únicas que podem ser responsáveis ou entrar em equipes (RN-008). */
    public function activeUsers(): BelongsToMany
    {
        return $this->users()->wherePivot('is_active', true)->orderBy('users.name');
    }

    /** Lê uma preferência, com o valor padrão quando não foi configurada. */
    public function setting(string $key): mixed
    {
        return $this->settings[$key] ?? self::DEFAULT_SETTINGS[$key] ?? null;
    }

    /** RF-016: logotipo embutido nos PDFs (data URI), sem expor o arquivo privado. */
    public function logoDataUri(): ?string
    {
        $path = $this->setting('logo');
        if (! $path || ! Storage::disk(config('filesystems.files'))->exists($path)) {
            return null;
        }

        return 'data:'.Storage::disk(config('filesystems.files'))->mimeType($path).';base64,'.base64_encode(Storage::disk(config('filesystems.files'))->get($path));
    }
}
