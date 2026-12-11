<?php

namespace App\Support;

use App\Models\User;
use Illuminate\Support\Facades\Route;

/**
 * Itens do menu lateral, na ordem da ERS (seção 10.2).
 * Cada item só aparece para quem tem alguma das permissões indicadas (RN-003).
 * Itens cujo módulo ainda não foi construído aparecem desativados até a fase correspondente.
 */
class Navigation
{
    private const ITEMS = [
        ['key' => 'dashboard', 'icon' => 'bi-grid-1x2', 'route' => 'dashboard', 'can' => []],
        ['key' => 'projects', 'icon' => 'bi-buildings', 'route' => 'projects.index', 'can' => ['projects.view', 'projects.view_assigned']],
        ['key' => 'activities', 'icon' => 'bi-list-check', 'route' => 'activities.index', 'can' => ['activities.view', 'activities.view_assigned']],
        ['key' => 'issues', 'icon' => 'bi-exclamation-triangle', 'route' => 'issues.index', 'can' => ['issues.view', 'issues.view_assigned']],
        ['key' => 'catalog', 'icon' => 'bi-box-seam', 'route' => 'catalog.index', 'can' => ['materials.view']],
        ['key' => 'suppliers', 'icon' => 'bi-truck', 'route' => 'suppliers.index', 'can' => ['suppliers.view']],
        ['key' => 'quotations', 'icon' => 'bi-cart3', 'route' => 'quotations.index', 'can' => ['quotations.view']],
        ['key' => 'budgets', 'icon' => 'bi-calculator', 'route' => 'budgets.index', 'can' => ['budgets.view']],
        ['key' => 'reports', 'icon' => 'bi-file-earmark-bar-graph', 'route' => 'reports.index', 'can' => ['reports.view']],
        ['key' => 'users', 'icon' => 'bi-people', 'route' => 'users.index', 'can' => ['users.view']],
        ['key' => 'settings', 'icon' => 'bi-gear', 'route' => 'settings.index', 'can' => ['settings.manage']],
    ];

    /** @return list<array{key: string, icon: string, url: ?string, active: bool}> */
    public static function for(User $user): array
    {
        $items = [];
        foreach (self::ITEMS as $item) {
            if ($item['can'] && ! $user->canAny($item['can'])) {
                continue;
            }

            $exists = Route::has($item['route']);
            $prefix = str($item['route'])->beforeLast('.')->toString();

            $items[] = [
                'key' => $item['key'],
                'icon' => $item['icon'],
                'url' => $exists ? route($item['route']) : null,
                'active' => $exists && request()->routeIs($prefix === $item['route'] ? $prefix : "$prefix.*"),
            ];
        }

        return $items;
    }
}
