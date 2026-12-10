<?php

return [
    'sidebar_show_all' => (bool) env('SIDEBAR_SHOW_ALL', false),
    'materials' => [
        'allow_file_upload' => (bool) env('MATERIAL_FILE_UPLOAD', true),

        'max_files' => 2,
        'max_file_kb' => 5120,
    ],

    'cbt' => [
        'warning_limit' => 5,
        'long_exam_hours' => 4,
        'token_length' => 6,
        'submit_grace_seconds' => 30,
        'autosave_interval_seconds' => 60,
    ],
];
