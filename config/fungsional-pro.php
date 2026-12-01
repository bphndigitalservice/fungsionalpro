<?php

return [
    // file upload section
    'max_upload_file_size' => 750, // in KB,
    'max_media_file_size' => 750,
    'accepted_media_type' => ['image/jpeg', 'image/png'],
    'accepted_document_type' => ['application/pdf'],

    //cache section
    'cache' => [
        'point_remember' => 60 * 3, // three minutes
    ],

    //S3 Config
    's3' => [
        'visibility' => 'private',
        'directory' => [
            'pak_files' => 'pak-files',
        ],
    ],

    // Client menu verification gate: c_role_id values that may open
    // verified-only menus without clients.is_verified. Empty = all roles need verify.
    'client_menu' => [
        'skip_verification_c_role_ids' => [2],
    ],
];
