<?php

// Área de notificações (ERS 10.1)
return [
    'title' => 'Notificaciones',
    'eyebrow' => 'Avisos',
    'intro' => 'Avisos de los eventos de las obras de esta empresa que le involucran.',
    'mark_all' => 'Marcar todas como leídas',
    'all_read' => 'Todas las notificaciones se marcaron como leídas.',
    'empty_title' => 'Ninguna notificación',
    'empty_text' => 'Recibirá un aviso cuando le asignen una actividad o un pendiente, cuando se resuelva un pendiente que registró y cuando se apruebe un presupuesto suyo.',
    'unread' => 'no leída',
    'open' => 'Abrir',
    'messages' => [
        'activity_assigned' => ':actor le asignó la actividad ":name" de la obra :project.',
        'activity_overdue' => 'La actividad ":name" de la obra :project superó el plazo.',
        'issue_assigned' => ':actor le asignó el pendiente ":title" de la obra :project.',
        'issue_resolved' => ':actor resolvió el pendiente ":title" que usted registró en la obra :project.',
        'budget_approved' => ':actor aprobó el presupuesto :code v:version de la obra :project.',
    ],
    'overdue_sent' => 'Avisos de atraso enviados: :count.',
];
