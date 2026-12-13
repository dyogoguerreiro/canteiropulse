<?php

namespace App\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Artisan;

/**
 * Tarefas diárias chamadas por um agendador externo (GitHub Actions), porque o plano
 * gratuito do Render não tem cron. Protegida por token no cabeçalho (comparação em tempo constante).
 */
class CronController extends Controller
{
    public const COMMANDS = ['canteiropulse:notify-overdue', 'canteiropulse:site-alerts'];

    public function __invoke(Request $request): JsonResponse
    {
        $token = (string) config('services.cron.token');
        abort_if($token === '' || ! hash_equals($token, (string) $request->header('X-Cron-Token')), 404);

        $ran = [];
        foreach (self::COMMANDS as $command) {
            $ran[$command] = Artisan::call($command);
        }

        return response()->json(['ran' => $ran]);
    }
}
