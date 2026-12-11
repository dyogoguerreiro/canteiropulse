<?php

namespace App\Notifications;

use Illuminate\Notifications\Channels\DatabaseChannel;
use Illuminate\Notifications\Notification;

/** Canal "database" que grava também a empresa da notificação (coluna notifications.organization_id). */
class OrganizationDatabaseChannel extends DatabaseChannel
{
    protected function buildPayload($notifiable, Notification $notification)
    {
        return [
            ...parent::buildPayload($notifiable, $notification),
            'organization_id' => $notification->organizationId,
        ];
    }
}
