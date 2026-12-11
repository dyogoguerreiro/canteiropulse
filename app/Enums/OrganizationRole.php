<?php

namespace App\Enums;

/**
 * Papéis iniciais de cada organização e suas permissões (ERS seção 5 / TCC Quadro 3).
 *
 * A matriz é implementada por permissões específicas ("modulo.acao"), e não por nome de cargo,
 * para que cada empresa possa ajustar os acessos depois (RF-137).
 * Legenda do quadro: A/E = view + manage; C = view; P = permissões "_assigned" (só o que foi atribuído).
 */
enum OrganizationRole: string
{
    case Admin = 'admin';
    case Manager = 'manager';
    case TechnicalLead = 'technical_lead';
    case Estimator = 'estimator';
    case Collaborator = 'collaborator';

    /** Módulos que recebem as permissões "view" e "manage". */
    public const MODULES = [
        'organization', 'users', 'projects', 'teams', 'activities', 'issues',
        'materials', 'suppliers', 'quotations', 'expenses', 'budgets', 'measurements', 'daily_logs', 'reports', 'settings',
    ];

    /** Permissões parciais do colaborador (P no quadro). */
    public const PARTIAL = [
        'projects.view_assigned', 'activities.view_assigned', 'activities.update_assigned',
        'issues.view_assigned', 'issues.create',
    ];

    public function label(): string
    {
        return __('enums.role.'.$this->value);
    }

    /** @return list<string> */
    public static function allPermissions(): array
    {
        $all = [];
        foreach (self::MODULES as $module) {
            $all[] = "$module.view";
            $all[] = "$module.manage";
        }

        return [...$all, ...self::PARTIAL];
    }

    /** @return list<string> */
    public function permissions(): array
    {
        $edit = fn (string ...$modules) => array_merge(...array_map(fn ($m) => ["$m.view", "$m.manage"], $modules));
        $view = fn (string ...$modules) => array_map(fn ($m) => "$m.view", $modules);

        return match ($this) {
            self::Admin => self::allPermissions(),
            self::Manager => [
                ...$view('organization', 'users'),
                ...$edit('projects', 'teams', 'activities', 'issues', 'materials', 'suppliers', 'quotations', 'expenses', 'budgets', 'measurements', 'daily_logs', 'reports'),
            ],
            self::TechnicalLead => [
                ...$view('projects', 'teams', 'materials', 'suppliers', 'quotations', 'expenses', 'budgets', 'reports'),
                ...$edit('activities', 'issues', 'measurements', 'daily_logs'),
            ],
            self::Estimator => [
                ...$view('projects', 'activities', 'issues', 'budgets', 'measurements', 'daily_logs', 'reports'),
                ...$edit('materials', 'suppliers', 'quotations', 'expenses'),
            ],
            self::Collaborator => self::PARTIAL,
        };
    }
}
