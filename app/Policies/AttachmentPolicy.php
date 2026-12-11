<?php

namespace App\Policies;

use App\Models\Activity;
use App\Models\ActivityUpdate;
use App\Models\Attachment;
use App\Models\DailyLog;
use App\Models\Expense;
use App\Models\Issue;
use App\Models\Project;
use App\Models\User;

/**
 * Um anexo herda a permissão do registro a que pertence (RN-053): quem pode ver a obra, a atividade
 * ou a pendência pode baixar o arquivo. A empresa já foi conferida pelo filtro global.
 */
class AttachmentPolicy
{
    public function view(User $user, Attachment $attachment): bool
    {
        $owner = $this->owner($attachment);

        return $owner !== null && $user->can('view', $owner);
    }

    public function delete(User $user, Attachment $attachment): bool
    {
        $owner = $this->owner($attachment);

        return match (true) {
            $owner instanceof Project => $user->can('update', $owner),
            // Quem enviou a foto também pode excluí-la, mas só enquanto ainda puder anexar na pendência
            $owner instanceof Issue => $user->can('update', $owner) || ($attachment->uploaded_by === $user->id && $user->can('attach', $owner)),
            $owner instanceof Activity, $owner instanceof Expense, $owner instanceof DailyLog => $user->can('update', $owner),
            default => false,
        };
    }

    /** Para atualizações de atividade, a permissão é a da própria atividade. */
    private function owner(Attachment $attachment): Project|Issue|Activity|Expense|DailyLog|null
    {
        $owner = $attachment->attachable;

        return $owner instanceof ActivityUpdate ? $owner->activity : $owner;
    }
}
