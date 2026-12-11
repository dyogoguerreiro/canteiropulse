<?php

namespace App\Models;

use Database\Factories\UserFactory;
use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Spatie\Permission\Traits\HasRoles;

/**
 * Conta individual de acesso (Apêndice E, Quadro 33).
 * MustVerifyEmail: o cadastro exige confirmação do e-mail (OWASP A07).
 * HasRoles: papéis e permissões por organização (spatie, modo teams).
 */
class User extends Authenticatable implements MustVerifyEmail
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, HasRoles, Notifiable, SoftDeletes;

    // is_active não entra aqui: só o administrador altera, de forma explícita (proteção contra mass assignment)
    protected $fillable = ['name', 'email', 'password', 'phone', 'locale'];

    protected $hidden = ['password', 'remember_token'];

    // Mesmo padrão do banco, para o objeto recém-criado já saber que está ativo
    protected $attributes = ['is_active' => true];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'last_login_at' => 'datetime',
            'password' => 'hashed',
            'is_active' => 'boolean',
        ];
    }

    public function organizations(): BelongsToMany
    {
        return $this->belongsToMany(Organization::class, 'organization_users')
            ->withPivot(['is_active', 'joined_at'])
            ->withTimestamps();
    }

    /** Empresas em que o vínculo está ativo (RN-002). */
    public function activeOrganizations(): BelongsToMany
    {
        return $this->organizations()->wherePivot('is_active', true)->orderBy('organizations.name');
    }

    /** Iniciais para o avatar do cabeçalho. */
    public function initials(): string
    {
        $parts = preg_split('/\s+/', trim($this->name)) ?: [];
        $first = mb_substr($parts[0] ?? '', 0, 1);
        $last = count($parts) > 1 ? mb_substr(end($parts), 0, 1) : '';

        return mb_strtoupper($first.$last);
    }
}
