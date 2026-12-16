<?php

use Illuminate\Contracts\Console\Kernel;

require __DIR__.'/../vendor/autoload.php';
$app = require_once __DIR__.'/../bootstrap/app.php';
$kernel = $app->make(Kernel::class);
$kernel->bootstrap();

// Get all BASE TABLES (not views)
$tables = DB::select("SHOW FULL TABLES WHERE Table_type = 'BASE TABLE'");
$tableNames = [];
foreach ($tables as $t) {
    $tableNames[] = array_values((array) $t)[0];
}

$output = 'SET FOREIGN_KEY_CHECKS = 0;'.PHP_EOL.PHP_EOL;

foreach ($tableNames as $tableName) {
    // Get CREATE TABLE statement
    $createTable = DB::select("SHOW CREATE TABLE `{$tableName}`");
    $createSql = $createTable[0]->{'Create Table'}.';'.PHP_EOL.PHP_EOL;
    $output .= $createSql;
}

$output .= 'SET FOREIGN_KEY_CHECKS = 1;'.PHP_EOL;
file_put_contents('D:/School/Sir Rich/Final Project/02_Entity_Relationship_Diagram/database_schema.sql', $output);
echo 'Schema exported successfully! Tables: '.implode(', ', $tableNames);
