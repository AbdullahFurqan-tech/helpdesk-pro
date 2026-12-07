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

];
