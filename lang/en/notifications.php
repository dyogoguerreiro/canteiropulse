<?php

// Área de notificações (ERS 10.1)
return [
    'title' => 'Notifications',
    'eyebrow' => 'Alerts',
    'intro' => 'Alerts about events in this company\'s projects that involve you.',
    'mark_all' => 'Mark all as read',
    'all_read' => 'All notifications were marked as read.',
    'empty_title' => 'No notifications',
    'empty_text' => 'You will be notified when you are assigned an activity or issue, when an issue you registered is resolved and when a budget you created is approved.',
    'unread' => 'unread',
    'open' => 'Open',
    'messages' => [
        'activity_assigned' => ':actor assigned you the activity ":name" in project :project.',
        'activity_overdue' => 'The activity ":name" in project :project is past its due date.',
        'issue_assigned' => ':actor assigned you the issue ":title" in project :project.',
        'issue_resolved' => ':actor resolved the issue ":title" you registered in project :project.',
        'budget_approved' => ':actor approved budget :code v:version of project :project.',
    ],
    'overdue_sent' => 'Overdue notices sent: :count.',
];
