<?php

// Rótulos das situações, tipos e papéis (Enums do PHP)
return [
    'person_type' => [
        'PF' => 'Pessoa física',
        'PJ' => 'Pessoa jurídica',
    ],
    'project_status' => [
        'planning' => 'Em planejamento',
        'in_progress' => 'Em andamento',
        'paused' => 'Paralisada',
        'completed' => 'Concluída',
        'cancelled' => 'Cancelada',
    ],
    'activity_status' => [
        'not_started' => 'Não iniciada',
        'in_progress' => 'Em andamento',
        'completed' => 'Concluída',
        'cancelled' => 'Cancelada',
    ],
    'issue_status' => [
        'open' => 'Aberta',
        'in_progress' => 'Em tratamento',
        'resolved' => 'Resolvida',
        'cancelled' => 'Cancelada',
    ],
    'issue_priority' => [
        'low' => 'Baixa',
        'medium' => 'Média',
        'high' => 'Alta',
        'critical' => 'Crítica',
    ],
    'role' => [
        'admin' => 'Administrador da organização',
        'manager' => 'Gerente de obras',
        'technical_lead' => 'Responsável técnico',
        'estimator' => 'Orçamentista ou comprador',
        'collaborator' => 'Colaborador',
    ],
    'cost_type' => ['material' => 'Material', 'service' => 'Serviço', 'labor' => 'Mão de obra', 'equipment' => 'Equipamento', 'additional' => 'Despesa adicional'],
    'quotation_status' => ['draft' => 'Em elaboração', 'awaiting_proposals' => 'Aguardando propostas', 'under_analysis' => 'Em análise', 'approved' => 'Aprovada', 'closed' => 'Encerrada', 'cancelled' => 'Cancelada'],
    'proposal_status' => ['received' => 'Recebida', 'selected' => 'Escolhida', 'superseded' => 'Substituída'],
    'budget_status' => ['draft' => 'Rascunho', 'approved' => 'Aprovado', 'superseded' => 'Substituído'],
    'category_type' => ['material' => 'Material', 'service' => 'Serviço', 'supplier' => 'Fornecedor'],
];
