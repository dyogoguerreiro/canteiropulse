<?php

namespace App\Services\Audit;

use App\Models\AuditLog;
use App\Services\Organizations\CurrentOrganization;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;

/**
 * Grava as operações importantes em audit_logs (RNF-013, RF-139, OWASP A09).
 * Por LGPD, nunca grava senhas ou tokens e mascara CPF, CNPJ e e-mails (RNF-032 a RNF-034).
 */
class AuditLogger
{
    /** Campos que nunca podem ir para o log. */
    private const SECRET_KEYS = ['password', 'password_confirmation', 'current_password', 'remember_token', 'token', 'two_factor_secret'];

    /** Campos gravados mascarados. */
    private const MASKED_KEYS = ['document', 'cpf', 'cnpj', 'email'];

    public function __construct(private readonly CurrentOrganization $currentOrganization) {}

    public function log(
        string $action,
        ?Model $auditable = null,
        array $old = [],
        array $new = [],
        ?int $userId = null,
        ?int $organizationId = null,
    ): AuditLog {
        $request = request();

        return AuditLog::create([
            'organization_id' => $organizationId ?? $this->currentOrganization->id(),
            'user_id' => $userId ?? Auth::id(),
            'action' => $action,
            'auditable_type' => $auditable?->getMorphClass(),
            'auditable_id' => $auditable?->getKey(),
            'old_values' => $this->sanitize($old) ?: null,
            'new_values' => $this->sanitize($new) ?: null,
            'ip' => $request?->ip(),
            'user_agent' => mb_substr((string) $request?->userAgent(), 0, 255) ?: null,
        ]);
    }

    public function sanitize(array $values): array
    {
        $clean = [];
        foreach ($values as $key => $value) {
            if (in_array($key, self::SECRET_KEYS, true)) {
                continue;
            }
            $clean[$key] = in_array($key, self::MASKED_KEYS, true) && is_string($value)
                ? self::mask($value)
                : $value;
        }

        return $clean;
    }

    /** "joao@empresa.com" -> "jo***@empresa.com"; "12.345.678/0001-90" -> "***********-90". */
    public static function mask(string $value): string
    {
        if (str_contains($value, '@')) {
            [$local, $domain] = explode('@', $value, 2);

            return mb_substr($local, 0, 2).'***@'.$domain;
        }

        $visible = 2;

        return str_repeat('*', max(mb_strlen($value) - $visible, 0)).mb_substr($value, -$visible);
    }
}
