<?php

declare(strict_types=1);

require_once __DIR__ . '/../vendor/autoload.php';
require_once __DIR__ . '/../config/cnxn.php';

header('Content-Type: text/html; charset=UTF-8');
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Migración: Fix providencias_seguimientos</title>
    <style>
        body {
            font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif;
            max-width: 900px;
            margin: 30px auto;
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
        h2 {
            color: #1A2040;
            margin-top: 30px;
        }
        .success {
            background: #D4EDDA;
            border: 1px solid #C3E6CB;
            color: #155724;
            padding: 15px;
            border-radius: 8px;
            margin: 15px 0;
        }
        .error {
            background: #F8D7DA;
            border: 1px solid #F5C2C7;
            color: #842029;
            padding: 15px;
            border-radius: 8px;
            margin: 15px 0;
        }
        .info {
            background: #E7F3FF;
            border: 1px solid #B6D7FF;
            color: #0D6EFD;
            padding: 15px;
            border-radius: 8px;
            margin: 15px 0;
        }
        .warning {
            background: #FFF3CD;
            border: 1px solid #FFE69C;
            color: #856404;
            padding: 15px;
            border-radius: 8px;
            margin: 15px 0;
        }
        pre {
            background: #f8f9fa;
            padding: 15px;
            border-radius: 6px;
            overflow-x: auto;
            border-left: 4px solid #FF6600;
            font-size: 13px;
        }
        code {
            font-family: "Courier New", monospace;
        }
        table {
            width: 100%;
            border-collapse: collapse;
            margin: 15px 0;
        }
        th, td {
            padding: 10px;
            text-align: left;
            border-bottom: 1px solid #dee2e6;
        }
        th {
            background: #f8f9fa;
            font-weight: 600;
            color: #495057;
        }
    </style>
</head>
<body>
    <div class="container">
        <h1>🔧 Migración Completa: providencias_seguimientos</h1>

<?php
try {
    $pdo = \Config\db();

    echo '<div class="info">
        <strong>📊 Estado:</strong> Conectado a PostgreSQL correctamente<br>
        <strong>🗄️ Base de datos:</strong> helpdesk<br>
        <strong>📋 Tabla:</strong> public.providencias_seguimientos
    </div>';

    echo '<h2>1. Verificando estructura actual de la tabla...</h2>';

    $checkSql = "SELECT
        column_name,
        data_type,
        is_nullable,
        column_default
    FROM information_schema.columns
    WHERE table_schema = 'public'
    AND table_name = 'providencias_seguimientos'
    ORDER BY ordinal_position";

    $stmt = $pdo->query($checkSql);
    $columns = $stmt->fetchAll(PDO::FETCH_ASSOC);

    echo '<table>
        <thead>
            <tr>
                <th>Columna</th>
                <th>Tipo</th>
                <th>Permite NULL</th>
                <th>Valor por defecto</th>
            </tr>
        </thead>
        <tbody>';

    $problematicColumns = [];

    foreach ($columns as $col) {
        $isProblematic = false;

        if ($col['column_name'] === 'comentario' && $col['is_nullable'] === 'NO') {
            $isProblematic = true;
            $problematicColumns[] = 'comentario';
        }
        if ($col['column_name'] === 'id_usuario' && $col['is_nullable'] === 'NO') {
            $isProblematic = true;
            $problematicColumns[] = 'id_usuario';
        }
        if ($col['column_name'] === 'id_ticket' && $col['is_nullable'] === 'NO') {
            $isProblematic = true;
            $problematicColumns[] = 'id_ticket';
        }

        $rowStyle = $isProblematic ? 'style="background-color: #fff3cd;"' : '';

        echo '<tr ' . $rowStyle . '>
            <td><strong>' . htmlspecialchars($col['column_name']) . '</strong></td>
            <td>' . htmlspecialchars($col['data_type']) . '</td>
            <td>' . htmlspecialchars($col['is_nullable']) . '</td>
            <td>' . htmlspecialchars($col['column_default'] ?? 'ninguno') . '</td>
        </tr>';
    }

    echo '</tbody></table>';

    if (empty($problematicColumns)) {
        echo '<div class="success">
            <strong>✅ No se encontraron columnas problemáticas</strong><br>
            Todas las columnas necesarias ya permiten valores NULL.
        </div>';

        echo '<div class="warning">
            <strong>⚠️ Recomendación:</strong> Elimina este archivo por seguridad:<br>
            <code>rm /home/denis/helpdesk/public/fix_seguimientos_migration.php</code>
        </div>';

    } else {
        echo '<div class="warning">
            <strong>⚠️ Columnas problemáticas encontradas:</strong> ' . implode(', ', $problematicColumns) . '<br>
            Estas columnas tienen restricción NOT NULL pero el código PHP envía NULL.
        </div>';

        echo '<h2>2. Ejecutando migraciones...</h2>';

        $migrations = [];

        if (in_array('comentario', $problematicColumns)) {
            $migrations[] = [
                'name' => 'Permitir NULL en comentario',
                'sql' => 'ALTER TABLE public.providencias_seguimientos ALTER COLUMN comentario DROP NOT NULL'
            ];
        }

        if (in_array('id_usuario', $problematicColumns)) {
            $migrations[] = [
                'name' => 'Permitir NULL en id_usuario',
                'sql' => 'ALTER TABLE public.providencias_seguimientos ALTER COLUMN id_usuario DROP NOT NULL'
            ];
        }

        if (in_array('id_ticket', $problematicColumns)) {
            $migrations[] = [
                'name' => 'Permitir NULL en id_ticket',
                'sql' => 'ALTER TABLE public.providencias_seguimientos ALTER COLUMN id_ticket DROP NOT NULL'
            ];
        }

        foreach ($migrations as $migration) {
            echo '<h3>' . htmlspecialchars($migration['name']) . '</h3>';
            echo '<pre><code>' . htmlspecialchars($migration['sql']) . '</code></pre>';

            try {
                $pdo->exec($migration['sql']);
                echo '<div class="success">✅ Ejecutado correctamente</div>';
            } catch (Exception $e) {
                echo '<div class="error">❌ Error: ' . htmlspecialchars($e->getMessage()) . '</div>';
            }
        }

        echo '<h2>3. Verificando cambios...</h2>';

        $stmt = $pdo->query($checkSql);
        $columnsAfter = $stmt->fetchAll(PDO::FETCH_ASSOC);

        echo '<table>
            <thead>
                <tr>
                    <th>Columna</th>
                    <th>Tipo</th>
                    <th>Permite NULL</th>
                    <th>Estado</th>
                </tr>
            </thead>
            <tbody>';

        $allFixed = true;

        foreach ($columnsAfter as $col) {
            if (in_array($col['column_name'], ['comentario', 'id_usuario', 'id_ticket'])) {
                $isFixed = $col['is_nullable'] === 'YES';
                $status = $isFixed ? '✅ Corregido' : '❌ Aún con problema';
                $rowStyle = $isFixed ? 'style="background-color: #d4edda;"' : 'style="background-color: #f8d7da;"';

                if (!$isFixed) {
                    $allFixed = false;
                }

                echo '<tr ' . $rowStyle . '>
                    <td><strong>' . htmlspecialchars($col['column_name']) . '</strong></td>
                    <td>' . htmlspecialchars($col['data_type']) . '</td>
                    <td>' . htmlspecialchars($col['is_nullable']) . '</td>
                    <td>' . $status . '</td>
                </tr>';
            }
        }

        echo '</tbody></table>';

        if ($allFixed) {
            echo '<div class="success">
                <strong>✅ MIGRACIÓN COMPLETADA EXITOSAMENTE</strong><br>
                Todas las columnas ahora permiten valores NULL correctamente.
            </div>';

            echo '<div class="info">
                <strong>📝 Próximos pasos:</strong><br>
                1. Elimina este archivo de migración inmediatamente<br>
                2. Ve a <strong>Providencias → Seguimiento → Registrar gestión</strong><br>
                3. Crea un nuevo seguimiento:<br>
                   &nbsp;&nbsp;• Entidad: Selecciona una cooperativa<br>
                   &nbsp;&nbsp;• Tipo: <strong>Seguimiento de archivo</strong> (específico de providencias)<br>
                   &nbsp;&nbsp;• Responsable: Usuario actual<br>
                   &nbsp;&nbsp;• Canal: Presencial o Correo<br>
                   &nbsp;&nbsp;• Descripción: "Seguimiento de documentación presentada"<br>
                   &nbsp;&nbsp;• Agregados: <strong>Sin agregados</strong> (sin ticket)<br>
                4. El registro debería guardarse correctamente sin errores
            </div>';

            echo '<div class="warning">
                <strong>⚠️ ELIMINA ESTE ARCHIVO AHORA:</strong><br>
                <code>rm /home/denis/helpdesk/public/fix_seguimientos_migration.php</code>
            </div>';

        } else {
            echo '<div class="error">
                <strong>❌ Algunas columnas aún tienen problemas</strong><br>
                Puede haber un problema de permisos en la base de datos.
            </div>';
        }
    }

} catch (Exception $e) {
    echo '<div class="error">
        <strong>❌ Error al ejecutar la migración:</strong><br>
        ' . htmlspecialchars($e->getMessage()) . '
    </div>';

    echo '<h3>Stack Trace:</h3>';
    echo '<pre><code>' . htmlspecialchars($e->getTraceAsString()) . '</code></pre>';
}
?>

    </div>
</body>
</html>
