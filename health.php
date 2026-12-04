<?php
// Step 2 test page: shows whether the site can reach the database.
// Shelo deletes this file once the real pages are up.
require __DIR__ . '/config/db.php';
$ok = $pdo->query('SELECT 1')->fetchColumn() == 1;
echo $ok ? 'Database connected.' : 'Database not connected.';
