<?php

// Área de notificações (ERS 10.1)
return [
    'title' => 'Notificações',
    'eyebrow' => 'Avisos',
    'intro' => 'Avisos dos eventos das obras desta empresa que envolvem você.',
    'mark_all' => 'Marcar todas como lidas',
    'all_read' => 'Todas as notificações foram marcadas como lidas.',
    'empty_title' => 'Nenhuma notificação',
    'empty_text' => 'Você será avisado quando receber uma atividade ou pendência, quando uma pendência sua for resolvida e quando um orçamento seu for aprovado.',
    'unread' => 'não lida',
    'open' => 'Abrir',
    'messages' => [
        'activity_assigned' => ':actor atribuiu a você a atividade ":name" da obra :project.',
        'activity_overdue' => 'A atividade ":name" da obra :project passou do prazo.',
        'issue_assigned' => ':actor atribuiu a você a pendência ":title" da obra :project.',
        'issue_resolved' => ':actor resolveu a pendência ":title" que você registrou na obra :project.',
        'budget_approved' => ':actor aprovou o orçamento :code v:version da obra :project.',
    ],
    'overdue_sent' => 'Avisos de atraso enviados: :count.',
];
