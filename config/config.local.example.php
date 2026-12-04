<?php
// Copy this file, rename the copy to config.local.php, and fill in the DEV database login
// that Shelo sends you (Supabase > bookshop-dev > Connect > Session pooler).
// config.local.php is in .gitignore, so it is never pushed.
return [
    'host'     => 'aws-0-ap-southeast-1.pooler.supabase.com',
    'port'     => '5432',
    'name'     => 'postgres',
    'user'     => 'postgres.your-project-ref',
    'pass'     => 'your-database-password',
    'sslmode'  => 'require',
    'base_url' => '/librarium',
];
