<?php

declare(strict_types=1);

require_once __DIR__ . '/../vendor/autoload.php';
require_once __DIR__ . '/../config/cnxn.php';

header('Content-Type: text/html; charset=UTF-8');

echo '<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Migración: Fix id_ticket NOT NULL</title>
    <style>
        body {
            font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif;
            max-width: 800px;
            margin: 50px auto;
            padding: 20px;
            background: #f5f5f5;
        }
        .container {
            background: white;
            padding: 30px;
            border-radius: 12px;
            box-shadow: 0 4px 12px rgba(0,0,0,0.1);
        }
        h1 {
            color: #1A2040;
            border-bottom: 3px solid #FF6600;
            padding-bottom: 10px;
        }
        .success {
            background: #D4EDDA;
            border: 1px solid #C3E6CB;
            color: #155724;
            padding: 15px;
            border-radius: 8px;
            margin: 20px 0;
        }
        .error {
            background: #F8D7DA;
            border: 1px solid #F5C2C7;
            color: #842029;
            padding: 15px;
            border-radius: 8px;
            margin: 20px 0;
        }
        .info {
            background: #E7F3FF;
            border: 1px solid #B6D7FF;
            color: #0D6EFD;
            padding: 15px;
            border-radius: 8px;
            margin: 20px 0;
        }
        .warning {
            background: #FFF3CD;
            border: 1px solid #FFE69C;
            color: #856404;
            padding: 15px;
            border-radius: 8px;
            margin: 20px 0;
        }
        pre {
            background: #f8f9fa;
            padding: 15px;
            border-radius: 6px;
            overflow-x: auto;
            border-left: 4px solid #FF6600;
        }
        code {
            font-family: "Courier New", monospace;
            font-size: 14px;
        }
    </style>
</head>
<body>
    <div class="container">
        <h1>🔧 Migración: Corregir restricción NOT NULL en id_ticket</h1>';

try {
    $pdo = \Config\db();

    echo '<div class="info">
        <strong>📊 Estado:</strong> Conectado a PostgreSQL correctamente<br>
        <strong>🗄️ Base de datos:</strong> helpdesk<br>
        <strong>📋 Tabla:</strong> public.providencias_seguimientos<br>
        <strong>🔧 Columna:</strong> id_ticket
    </div>';

    echo '<h2>1. Verificando estado actual de la columna...</h2>';

    $checkSql = "SELECT
        column_name,
        data_type,
        is_nullable,
        column_default
    FROM information_schema.columns
    WHERE table_schema = 'public'
    AND table_name = 'providencias_seguimientos'
    AND column_name = 'id_ticket'";

    $stmt = $pdo->query($checkSql);
    $columnInfo = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$columnInfo) {
        throw new Exception('No se encontró la columna id_ticket en la tabla providencias_seguimientos');
    }

    echo '<pre><code>';
    echo 'Columna: ' . htmlspecialchars($columnInfo['column_name']) . "\n";
    echo 'Tipo: ' . htmlspecialchars($columnInfo['data_type']) . "\n";
    echo 'Permite NULL: ' . htmlspecialchars($columnInfo['is_nullable']) . "\n";
    echo 'Valor por defecto: ' . htmlspecialchars($columnInfo['column_default'] ?? 'ninguno') . "\n";
    echo '</code></pre>';

    if ($columnInfo['is_nullable'] === 'YES') {
        echo '<div class="success">
            <strong>✅ La columna id_ticket ya permite valores NULL</strong><br>
            No es necesario ejecutar la migración. El problema debe estar en otro lugar.
        </div>';

        echo '<div class="warning">
            <strong>⚠️ Recomendación:</strong> Elimina este archivo por seguridad:<br>
            <code>rm /home/denis/helpdesk/public/fix_id_ticket_migration.php</code>
        </div>';

    } else {
        echo '<h2>2. Ejecutando migración...</h2>';

        $alterSql = 'ALTER TABLE public.providencias_seguimientos
                     ALTER COLUMN id_ticket DROP NOT NULL';

        echo '<pre><code>' . htmlspecialchars($alterSql) . '</code></pre>';

        $pdo->exec($alterSql);

        echo '<div class="success">
            <strong>✅ Migración ejecutada correctamente</strong><br>
            La columna id_ticket ahora permite valores NULL.
        </div>';

        echo '<h2>3. Verificando cambios...</h2>';

        $stmt = $pdo->query($checkSql);
        $columnInfoAfter = $stmt->fetch(PDO::FETCH_ASSOC);

        echo '<pre><code>';
        echo 'Columna: ' . htmlspecialchars($columnInfoAfter['column_name']) . "\n";
        echo 'Tipo: ' . htmlspecialchars($columnInfoAfter['data_type']) . "\n";
        echo 'Permite NULL: ' . htmlspecialchars($columnInfoAfter['is_nullable']) . "\n";
        echo 'Valor por defecto: ' . htmlspecialchars($columnInfoAfter['column_default'] ?? 'ninguno') . "\n";
        echo '</code></pre>';

        if ($columnInfoAfter['is_nullable'] === 'YES') {
            echo '<div class="success">
                <strong>✅ Verificación exitosa:</strong> La columna ahora acepta valores NULL correctamente.
            </div>';
        } else {
            echo '<div class="error">
                <strong>❌ Error:</strong> La columna aún no acepta valores NULL. Puede haber un problema de permisos.
            </div>';
        }

        echo '<div class="warning">
            <strong>⚠️ IMPORTANTE:</strong> Elimina este archivo inmediatamente por seguridad:<br>
            <code>rm /home/denis/helpdesk/public/fix_id_ticket_migration.php</code>
        </div>';

        echo '<div class="info">
            <strong>📝 Próximos pasos:</strong><br>
            1. Elimina este archivo de migración<br>
            2. Intenta crear un nuevo seguimiento sin ticket<br>
            3. Debería funcionar correctamente ahora
        </div>';
    }

} catch (Exception $e) {
    echo '<div class="error">
        <strong>❌ Error al ejecutar la migración:</strong><br>
        ' . htmlspecialchars($e->getMessage()) . '
    </div>';

    echo '<pre><code>' . htmlspecialchars($e->getTraceAsString()) . '</code></pre>';
}

echo '    </div>
</body>
</html>';
