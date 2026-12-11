<?php

return [
    'person_type' => [
        'PF' => 'Individual',
        'PJ' => 'Company',
    ],
    'project_status' => [
        'planning' => 'Planning',
        'in_progress' => 'In progress',
        'paused' => 'On hold',
        'completed' => 'Completed',
        'cancelled' => 'Cancelled',
    ],
    'activity_status' => [
        'not_started' => 'Not started',
        'in_progress' => 'In progress',
        'completed' => 'Completed',
        'cancelled' => 'Cancelled',
    ],
    'issue_status' => [
        'open' => 'Open',
        'in_progress' => 'In progress',
        'resolved' => 'Resolved',
        'cancelled' => 'Cancelled',
    ],
    'issue_priority' => [
        'low' => 'Low',
        'medium' => 'Medium',
        'high' => 'High',
        'critical' => 'Critical',
    ],
    'role' => [
        'admin' => 'Company administrator',
        'manager' => 'Project manager',
        'technical_lead' => 'Technical lead',
        'estimator' => 'Estimator or buyer',
        'collaborator' => 'Collaborator',
    ],
    'cost_type' => ['material' => 'Material', 'service' => 'Service', 'labor' => 'Labor', 'equipment' => 'Equipment', 'additional' => 'Additional expense'],
    'quotation_status' => ['draft' => 'Draft', 'awaiting_proposals' => 'Awaiting proposals', 'under_analysis' => 'Under analysis', 'approved' => 'Approved', 'closed' => 'Closed', 'cancelled' => 'Cancelled'],
    'proposal_status' => ['received' => 'Received', 'selected' => 'Selected', 'superseded' => 'Superseded'],
    'budget_status' => ['draft' => 'Draft', 'approved' => 'Approved', 'superseded' => 'Superseded'],
    'category_type' => ['material' => 'Material', 'service' => 'Service', 'supplier' => 'Supplier'],
];
