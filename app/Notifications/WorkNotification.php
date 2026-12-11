<?php

namespace App\Notifications;

use Illuminate\Notifications\Notification;

/**
 * Aviso de um evento da obra, gravado no banco e exibido no sino do cabeçalho.
 * Guarda só a chave da mensagem e os parâmetros: o texto é traduzido na hora de exibir (RF-145).
 */
class WorkNotification extends Notification
{
    /**
     * @param  string  $key  chave em lang/<idioma>/notifications.php (messages.<key>)
     * @param  array<string, string|int>  $params
     * @param  string  $url  caminho interno (começa com "/") aberto ao clicar
     */
    public function __construct(
        public readonly int $organizationId,
        public readonly string $key,
        public readonly array $params,
        public readonly string $url,
    ) {}

    public function via(object $notifiable): array
    {
        return [OrganizationDatabaseChannel::class];
    }

    public function toDatabase(object $notifiable): array
    {
        return ['key' => $this->key, 'params' => $this->params, 'url' => $this->url];
    }
}
