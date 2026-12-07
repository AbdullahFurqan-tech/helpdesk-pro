<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Ticket attachments
    |--------------------------------------------------------------------------
    |
    | Files are written to a disk that is not reachable from the web root: every
    | download goes through a controller that checks the ticket policy first.
    | The limits here are shared by the web form, the Livewire composer and the
    | validation rules, so the interface and the server can never disagree.
    |
    */

    'attachments' => [
        'disk' => env('HELPDESK_ATTACHMENT_DISK', 'local'),

        'max_files' => 5,

        'max_kb' => 10240,

        'mimes' => [
            'jpg', 'jpeg', 'png', 'gif', 'webp',
            'pdf', 'txt', 'log', 'csv',
            'doc', 'docx', 'xls', 'xlsx',
            'zip',
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | Notifications and queues
    |--------------------------------------------------------------------------
    |
    | Ticket events fan out through jobs on their own queue, so a slow mail
    | server never holds up a request. Run a worker for it:
    |
    |   php artisan queue:work --queue=notifications,default
    |
    */

    'notifications' => [
        'queue' => env('HELPDESK_NOTIFICATION_QUEUE', 'notifications'),
    ],

    /*
    |--------------------------------------------------------------------------
    | SLA clocks
    |--------------------------------------------------------------------------
    |
    | A ticket becomes "at risk" when the time left on a running clock falls
    | inside the warning window: this percentage of the whole window, but never
    | less than the floor. The scheduled check (php artisan schedule:work) writes
    | the state to the ticket and escalates the first breach.
    |
    */

    'sla' => [
        'at_risk_percent' => (int) env('HELPDESK_SLA_AT_RISK_PERCENT', 25),

        'at_risk_min_minutes' => (int) env('HELPDESK_SLA_AT_RISK_MIN_MINUTES', 15),
    ],

];
