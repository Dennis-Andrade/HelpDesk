<?php
declare(strict_types=1);

namespace App\Repositories\Shared;

use App\Repositories\BaseRepository;
use PDO;
use RuntimeException;

final class RedRepository extends BaseRepository
{
    private const TABLE = 'public.red';

    public function listado(): array
    {
        try {
            $rows = $this->db->fetchAll('SELECT codigo, nombre FROM ' . self::TABLE . ' ORDER BY nombre ASC');
        } catch (\Throwable $e) {
            throw new RuntimeException('No se pudieron obtener las redes.', 0, $e);
        }

        $items = [];
        foreach ($rows as $row) {
            if (!isset($row['codigo'])) {
                continue;
            }
            $items[] = [
                'codigo' => (string)$row['codigo'],
                'nombre' => isset($row['nombre']) ? (string)$row['nombre'] : (string)$row['codigo'],
            ];
        }

        return $items;
    }

    public function create(string $codigo, string $nombre): array
    {
        $codigo = strtoupper(trim($codigo));
        $nombre = trim($nombre);

        if ($codigo === '' || $nombre === '') {
            throw new RuntimeException('Código y nombre son obligatorios.');
        }

        $sql = 'INSERT INTO ' . self::TABLE . ' (codigo, nombre)
                VALUES (:codigo, :nombre)
                ON CONFLICT (codigo) DO UPDATE SET nombre = EXCLUDED.nombre
                RETURNING codigo, nombre';

        try {
            $row = $this->db->fetch($sql, [
                ':codigo' => [$codigo, PDO::PARAM_STR],
                ':nombre' => [$nombre, PDO::PARAM_STR],
            ]);
        } catch (\Throwable $e) {
            throw new RuntimeException('No se pudo registrar la red.', 0, $e);
        }

        if (!$row) {
            throw new RuntimeException('No se pudo registrar la red.');
        }

        return [
            'codigo' => (string)$row['codigo'],
            'nombre' => (string)$row['nombre'],
        ];
    }

    public function delete(string $codigo): void
    {
        $codigo = strtoupper(trim($codigo));
        if ($codigo === '') {
            throw new RuntimeException('Código inválido.');
        }

        $checks = [
            ['table' => 'public.cooperativas', 'column' => 'red'],
            ['table' => 'public.comercial_prospectos', 'column' => 'red'],
            ['table' => 'public.contrataciones_servicios', 'column' => 'codigo_red'],
            ['table' => 'public.cooperativa_red', 'column' => 'codigo_red'],
        ];

        foreach ($checks as $check) {
            $existsRow = $this->db->fetch('SELECT to_regclass(:tbl) AS reg', [
                ':tbl' => [$check['table'], PDO::PARAM_STR],
            ]);
            if (!$existsRow || empty($existsRow['reg'])) {
                continue;
            }
            $sqlCheck = 'SELECT COUNT(*) AS total FROM ' . $check['table'] . ' WHERE ' . $check['column'] . ' = :codigo';
            try {
                $row = $this->db->fetch($sqlCheck, [':codigo' => [$codigo, PDO::PARAM_STR]]);
            } catch (\Throwable $e) {
                throw new RuntimeException('No se pudo validar la red.', 0, $e);
            }
            $total = $row && isset($row['total']) ? (int)$row['total'] : 0;
            if ($total > 0) {
                throw new RuntimeException('No se puede eliminar: la red está en uso.');
            }
        }

        $sql = 'DELETE FROM ' . self::TABLE . ' WHERE codigo = :codigo';

        try {
            $this->db->execute($sql, [
                ':codigo' => [$codigo, PDO::PARAM_STR],
            ]);
        } catch (\Throwable $e) {
            throw new RuntimeException('No se pudo eliminar la red.', 0, $e);
        }
    }
}
