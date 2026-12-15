<?php

use Illuminate\Contracts\Console\Kernel;

require __DIR__.'/../vendor/autoload.php';
$app = require_once __DIR__.'/../bootstrap/app.php';
$kernel = $app->make(Kernel::class);
$kernel->bootstrap();

// Get all BASE TABLES
$tables = DB::select("SHOW FULL TABLES WHERE Table_type = 'BASE TABLE'");
$tableNames = [];
foreach ($tables as $t) {
    $tableNames[] = array_values((array) $t)[0];
}

$mermaid = 'erDiagram'.PHP_EOL;

// Collect table info
$tableInfo = [];
foreach ($tableNames as $tableName) {
    $columns = DB::select("DESCRIBE `{$tableName}`");
    $foreignKeys = DB::select('
        SELECT 
            kcu.COLUMN_NAME,
            kcu.REFERENCED_TABLE_NAME,
            kcu.REFERENCED_COLUMN_NAME,
            kcu.CONSTRAINT_NAME
        FROM information_schema.KEY_COLUMN_USAGE kcu
        WHERE kcu.TABLE_SCHEMA = DATABASE()
        AND kcu.TABLE_NAME = ?
        AND kcu.REFERENCED_TABLE_NAME IS NOT NULL
    ', [$tableName]);

    $tableInfo[$tableName] = [
        'columns' => $columns,
        'foreignKeys' => $foreignKeys,
    ];
}

// Output entities - simplified for Mermaid ERD syntax
foreach ($tableInfo as $tableName => $info) {
    $mermaid .= "    {$tableName} {".PHP_EOL;
    foreach ($info['columns'] as $col) {
        // Simplify type for mermaid
        $type = strtolower($col->Type);
        // Remove length specifications
        $type = preg_replace('/\([^)]+\)/', '', $type);
        // Remove unsigned/zerofill
        $type = str_replace([' unsigned', ' zerofill'], '', $type);
        $mermaid .= "        {$type} {$col->Field}".PHP_EOL;
    }
    $mermaid .= '    }'.PHP_EOL;
}

// Output relationships
foreach ($tableInfo as $tableName => $info) {
    foreach ($info['foreignKeys'] as $fk) {
        $mermaid .= "    {$tableName} ||--o{ {$fk->REFERENCED_TABLE_NAME} : \"{$fk->COLUMN_NAME}\"".PHP_EOL;
    }
}

file_put_contents('D:/School/Sir Rich/Final Project/02_Entity_Relationship_Diagram/ERD_ThesisHub.mmd', $mermaid);
echo 'Mermaid ERD generated successfully!';
