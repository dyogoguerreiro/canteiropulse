<?php

return [
    'person_type' => [
        'PF' => 'Persona física',
        'PJ' => 'Persona jurídica',
    ],
    'project_status' => [
        'planning' => 'En planificación',
        'in_progress' => 'En ejecución',
        'paused' => 'Paralizada',
        'completed' => 'Concluida',
        'cancelled' => 'Cancelada',
    ],
    'activity_status' => [
        'not_started' => 'No iniciada',
        'in_progress' => 'En ejecución',
        'completed' => 'Concluida',
        'cancelled' => 'Cancelada',
    ],
    'issue_status' => [
        'open' => 'Abierta',
        'in_progress' => 'En tratamiento',
        'resolved' => 'Resuelta',
        'cancelled' => 'Cancelada',
    ],
    'issue_priority' => [
        'low' => 'Baja',
        'medium' => 'Media',
        'high' => 'Alta',
        'critical' => 'Crítica',
    ],
    'role' => [
        'admin' => 'Administrador de la organización',
        'manager' => 'Gerente de obras',
        'technical_lead' => 'Responsable técnico',
        'estimator' => 'Presupuestista o comprador',
        'collaborator' => 'Colaborador',
    ],
    'cost_type' => ['material' => 'Material', 'service' => 'Servicio', 'labor' => 'Mano de obra', 'equipment' => 'Equipo', 'additional' => 'Gasto adicional'],
    'quotation_status' => ['draft' => 'En elaboración', 'awaiting_proposals' => 'Esperando propuestas', 'under_analysis' => 'En análisis', 'approved' => 'Aprobada', 'closed' => 'Cerrada', 'cancelled' => 'Cancelada'],
    'proposal_status' => ['received' => 'Recibida', 'selected' => 'Elegida', 'superseded' => 'Sustituida'],
    'budget_status' => ['draft' => 'Borrador', 'approved' => 'Aprobado', 'superseded' => 'Sustituido'],
    'category_type' => ['material' => 'Material', 'service' => 'Servicio', 'supplier' => 'Proveedor'],
];
