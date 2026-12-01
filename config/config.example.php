<?php

/**
 * Application configuration file.
 *
 * This file stores the main database connection parameters and basic
 * application settings used across VocLab.
 *
 * For production deployments, database credentials and the application URL
 * should be adapted to the target server environment.
 */

return [
    'db_host' => 'localhost',
    'db_name' => 'voclab',
    'db_user' => 'voclab_user',
    'db_pass' => 'CHANGE_ME',
    'db_charset' => 'utf8mb4',

    'app_name' => 'VocLab',
    'app_url' => 'https://example.org/voclab',

    'mail_from' => 'admin@example.org',
    'mail_from_name' => 'VocLab'
];
