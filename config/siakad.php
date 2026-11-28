<?php

return [
    'materials' => [
        'allow_file_upload' => (bool) env('MATERIAL_FILE_UPLOAD', true),

        'max_files' => 2,
        'max_file_kb' => 5120,
    ],
];