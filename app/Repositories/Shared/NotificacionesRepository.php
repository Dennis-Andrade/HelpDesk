<?php
declare(strict_types=1);

namespace App\Repositories\Shared;

use App\Repositories\BaseRepository;
use PDO;
use RuntimeException;

final class NotificacionesRepository extends BaseRepository
{
    private const MODULES = [
        'comercial',
        'contabilidad',
        'sistemas',
        'cumplimiento',
        'providencias',
        'rrhh',
        'redes',
        'gerencia',
    ];

    public function crear(int $usuarioId, string $tipo, string $titulo, string $mensaje, string $url): void
    {
        if ($usuarioId < 1) {
            return;
        }

        $sql = 'INSERT INTO public.notificaciones (usuario_id, tipo, titulo, mensaje, url, leido, created_at)'
            . ' VALUES (:usuario_id, :tipo, :titulo, :mensaje, :url, false, NOW())';

        $params = [
            ':usuario_id' => [$usuarioId, PDO::PARAM_INT],
            ':tipo' => [$tipo, PDO::PARAM_STR],
            ':titulo' => [$titulo, PDO::PARAM_STR],
            ':mensaje' => [$mensaje, PDO::PARAM_STR],
            ':url' => [$url, PDO::PARAM_STR],
        ];

        try {
            $this->db->execute($sql, $params);
        } catch (\Throwable $e) {
            throw new RuntimeException('No se pudo crear la notificacion.', 0, $e);
        }
    }

    public function crearSiNoExiste(int $usuarioId, string $tipo, string $titulo, string $mensaje, string $url, int $alertaId): void
    {
        if ($usuarioId < 1 || $alertaId < 1) {
            return;
        }

        $checkSql = 'SELECT id FROM public.notificaciones WHERE usuario_id = :usuario_id AND tipo = :tipo AND alerta_id = :alerta_id LIMIT 1';
        $exists = $this->db->fetch($checkSql, [
            ':usuario_id' => [$usuarioId, PDO::PARAM_INT],
            ':tipo' => [$tipo, PDO::PARAM_STR],
            ':alerta_id' => [$alertaId, PDO::PARAM_INT],
        ]);
        if ($exists) {
            return;
        }

        $sql = 'INSERT INTO public.notificaciones (usuario_id, tipo, titulo, mensaje, url, leido, alerta_id, created_at)'
            . ' VALUES (:usuario_id, :tipo, :titulo, :mensaje, :url, false, :alerta_id, NOW())';

        $params = [
            ':usuario_id' => [$usuarioId, PDO::PARAM_INT],
            ':tipo' => [$tipo, PDO::PARAM_STR],
            ':titulo' => [$titulo, PDO::PARAM_STR],
            ':mensaje' => [$mensaje, PDO::PARAM_STR],
            ':url' => [$url, PDO::PARAM_STR],
            ':alerta_id' => [$alertaId, PDO::PARAM_INT],
        ];

        try {
            $this->db->execute($sql, $params);
        } catch (\Throwable $e) {
            throw new RuntimeException('No se pudo crear la notificacion.', 0, $e);
        }
    }

    public function listarNoLeidas(int $usuarioId, int $limit = 8, ?string $module = null): array
    {
        if ($usuarioId < 1) {
            return [];
        }

        $where = 'n.usuario_id = :usuario_id AND n.leido = false';
        $params = [
            ':usuario_id' => [$usuarioId, PDO::PARAM_INT],
            ':limit' => [max(1, $limit), PDO::PARAM_INT],
        ];
        $moduleCondition = $this->buildModuleCondition($module, $params, 'n.url');
        if ($moduleCondition !== null) {
            $where .= ' AND ' . $moduleCondition;
        }

        $sql = 'SELECT n.id, n.tipo, n.titulo, n.mensaje, n.url, n.created_at, n.es_permanente, n.alerta_id,
                ac.fecha_alerta,
                CASE
                    WHEN ac.fecha_alerta IS NOT NULL THEN
                        CASE
                            WHEN DATE(ac.fecha_alerta) < CURRENT_DATE THEN \'vencida\'
                            WHEN DATE(ac.fecha_alerta) = CURRENT_DATE THEN \'hoy\'
                            WHEN DATE(ac.fecha_alerta) = CURRENT_DATE + INTERVAL \'1 day\' THEN \'manana\'
                            ELSE \'futura\'
                        END
                    ELSE \'normal\'
                END AS urgencia
            FROM public.notificaciones n
            LEFT JOIN public.alertas_comerciales ac ON ac.id = n.alerta_id
            WHERE ' . $where . '
            ORDER BY
                CASE
                    WHEN DATE(ac.fecha_alerta) < CURRENT_DATE THEN 1
                    WHEN DATE(ac.fecha_alerta) = CURRENT_DATE THEN 2
                    WHEN DATE(ac.fecha_alerta) = CURRENT_DATE + INTERVAL \'1 day\' THEN 3
                    ELSE 4
                END ASC,
                COALESCE(ac.fecha_alerta, n.created_at) DESC
            LIMIT :limit';

        try {
            return $this->db->fetchAll($sql, $params);
        } catch (\Throwable $e) {
            return [];
        }
    }

    public function contarNoLeidas(int $usuarioId, ?string $module = null): int
    {
        if ($usuarioId < 1) {
            return 0;
        }

        $params = [
            ':usuario_id' => [$usuarioId, PDO::PARAM_INT],
        ];
        $where = 'usuario_id = :usuario_id AND leido = false';
        $moduleCondition = $this->buildModuleCondition($module, $params, 'url');
        if ($moduleCondition !== null) {
            $where .= ' AND ' . $moduleCondition;
        }

        $sql = 'SELECT COUNT(*) AS total FROM public.notificaciones WHERE ' . $where;

        try {
            $row = $this->db->fetch($sql, $params);
        } catch (\Throwable $e) {
            return 0;
        }

        return $row ? (int)$row['total'] : 0;
    }

    public function marcarLeida(int $id, int $usuarioId): ?string
    {
        if ($id < 1 || $usuarioId < 1) {
            return null;
        }

        $sql = 'SELECT url, es_permanente FROM public.notificaciones WHERE id = :id AND usuario_id = :usuario_id LIMIT 1';

        try {
            $row = $this->db->fetch($sql, [':id' => [$id, PDO::PARAM_INT], ':usuario_id' => [$usuarioId, PDO::PARAM_INT]]);
        } catch (\Throwable $e) {
            return null;
        }

        if (!$row) {
            return null;
        }

        $updateSql = 'UPDATE public.notificaciones SET leido = true, leido_at = NOW() WHERE id = :id AND usuario_id = :usuario_id';
        $this->db->execute($updateSql, [':id' => [$id, PDO::PARAM_INT], ':usuario_id' => [$usuarioId, PDO::PARAM_INT]]);

        return isset($row['url']) ? (string)$row['url'] : null;
    }

    public function crearAlerta(int $usuarioId, string $titulo, string $mensaje, string $url, ?int $alertaId = null): void
    {
        if ($usuarioId < 1) {
            return;
        }

        $sql = 'INSERT INTO public.notificaciones (usuario_id, tipo, titulo, mensaje, url, leido, es_permanente, alerta_id, created_at)'
            . ' VALUES (:usuario_id, :tipo, :titulo, :mensaje, :url, false, true, :alerta_id, NOW())';

        $params = [
            ':usuario_id' => [$usuarioId, PDO::PARAM_INT],
            ':tipo' => ['alerta_comercial', PDO::PARAM_STR],
            ':titulo' => [$titulo, PDO::PARAM_STR],
            ':mensaje' => [$mensaje, PDO::PARAM_STR],
            ':url' => [$url, PDO::PARAM_STR],
            ':alerta_id' => $alertaId !== null ? [$alertaId, PDO::PARAM_INT] : [null, PDO::PARAM_NULL],
        ];

        try {
            $this->db->execute($sql, $params);
        } catch (\Throwable $e) {
            throw new RuntimeException('No se pudo crear la notificacion de alerta.', 0, $e);
        }
    }

    public function listarTodas(int $usuarioId, int $limit = 20, int $offset = 0, ?string $filtro = null, ?string $module = null): array
    {
        if ($usuarioId < 1) {
            return [];
        }

        $where = 'n.usuario_id = :usuario_id';
        if ($filtro === 'leidas') {
            $where .= ' AND n.leido = true';
        } elseif ($filtro === 'no_leidas') {
            $where .= ' AND n.leido = false';
        }
        $params = [
            ':usuario_id' => [$usuarioId, PDO::PARAM_INT],
            ':limit' => [max(1, $limit), PDO::PARAM_INT],
            ':offset' => [max(0, $offset), PDO::PARAM_INT],
        ];
        $moduleCondition = $this->buildModuleCondition($module, $params, 'n.url');
        if ($moduleCondition !== null) {
            $where .= ' AND ' . $moduleCondition;
        }

        $sql = 'SELECT n.id, n.tipo, n.titulo, n.mensaje, n.url, n.leido, n.es_permanente, n.created_at, n.alerta_id,
                ac.fecha_alerta,
                CASE
                    WHEN ac.fecha_alerta IS NOT NULL THEN
                        CASE
                            WHEN DATE(ac.fecha_alerta) < CURRENT_DATE THEN \'vencida\'
                            WHEN DATE(ac.fecha_alerta) = CURRENT_DATE THEN \'hoy\'
                            WHEN DATE(ac.fecha_alerta) = CURRENT_DATE + INTERVAL \'1 day\' THEN \'manana\'
                            ELSE \'futura\'
                        END
                    ELSE \'normal\'
                END AS urgencia
            FROM public.notificaciones n
            LEFT JOIN public.alertas_comerciales ac ON ac.id = n.alerta_id
            WHERE ' . $where . '
            ORDER BY
                CASE
                    WHEN n.leido = false THEN
                        CASE
                            WHEN DATE(ac.fecha_alerta) < CURRENT_DATE THEN 1
                            WHEN DATE(ac.fecha_alerta) = CURRENT_DATE THEN 2
                            WHEN DATE(ac.fecha_alerta) = CURRENT_DATE + INTERVAL \'1 day\' THEN 3
                            ELSE 4
                        END
                    ELSE 5
                END ASC,
                COALESCE(ac.fecha_alerta, n.created_at) DESC
            LIMIT :limit OFFSET :offset';

        try {
            return $this->db->fetchAll($sql, $params);
        } catch (\Throwable $e) {
            return [];
        }
    }

    public function contarAlertas(int $usuarioId, ?string $module = null): int
    {
        if ($usuarioId < 1 || $this->normalizeModule($module) !== 'comercial') {
            return 0;
        }

        $sql = 'SELECT COUNT(*) AS total FROM public.notificaciones'
            . ' WHERE usuario_id = :usuario_id AND tipo = :tipo AND leido = false';

        try {
            $row = $this->db->fetch($sql, [
                ':usuario_id' => [$usuarioId, PDO::PARAM_INT],
                ':tipo' => ['alerta_comercial', PDO::PARAM_STR],
            ]);
        } catch (\Throwable $e) {
            return 0;
        }

        return $row ? (int)$row['total'] : 0;
    }

    public function contarAlertasUrgentes(int $usuarioId, ?string $module = null): int
    {
        if ($usuarioId < 1 || $this->normalizeModule($module) !== 'comercial') {
            return 0;
        }

        $sql = 'SELECT COUNT(*) AS total
            FROM public.notificaciones n
            JOIN public.alertas_comerciales ac ON ac.id = n.alerta_id
            WHERE n.usuario_id = :usuario_id
              AND n.tipo = :tipo
              AND n.leido = false
              AND DATE(ac.fecha_alerta) <= CURRENT_DATE';

        try {
            $row = $this->db->fetch($sql, [
                ':usuario_id' => [$usuarioId, PDO::PARAM_INT],
                ':tipo' => ['alerta_comercial', PDO::PARAM_STR],
            ]);
        } catch (\Throwable $e) {
            return 0;
        }

        return $row ? (int)$row['total'] : 0;
    }

    public function limpiarTodas(int $usuarioId, ?string $module = null): int
    {
        if ($usuarioId < 1) {
            return 0;
        }

        $params = [
            ':usuario_id' => [$usuarioId, PDO::PARAM_INT],
        ];
        $where = 'usuario_id = :usuario_id AND es_permanente = false';
        $moduleCondition = $this->buildModuleCondition($module, $params, 'url');
        if ($moduleCondition !== null) {
            $where .= ' AND ' . $moduleCondition;
        }

        $sql = 'DELETE FROM public.notificaciones WHERE ' . $where;

        try {
            $this->db->execute($sql, $params);
            return 1;
        } catch (\Throwable $e) {
            return 0;
        }
    }

    public function limpiarAlerta(int $id, int $usuarioId): bool
    {
        if ($id < 1 || $usuarioId < 1) {
            return false;
        }

        $sql = 'DELETE FROM public.notificaciones WHERE id = :id AND usuario_id = :usuario_id';

        try {
            $this->db->execute($sql, [
                ':id' => [$id, PDO::PARAM_INT],
                ':usuario_id' => [$usuarioId, PDO::PARAM_INT],
            ]);
            return true;
        } catch (\Throwable $e) {
            return false;
        }
    }

    public function eliminarPorAlertas(int $usuarioId, array $alertaIds): void
    {
        if ($usuarioId < 1 || empty($alertaIds)) {
            return;
        }

        $params = [
            ':usuario_id' => [$usuarioId, PDO::PARAM_INT],
        ];
        $placeholders = [];
        $index = 0;
        foreach ($alertaIds as $alertaId) {
            $id = (int)$alertaId;
            if ($id < 1) {
                continue;
            }
            $key = ':alerta_' . $index;
            $placeholders[] = $key;
            $params[$key] = [$id, PDO::PARAM_INT];
            $index += 1;
        }

        if (!$placeholders) {
            return;
        }

        $sql = 'DELETE FROM public.notificaciones WHERE usuario_id = :usuario_id AND alerta_id IN (' . implode(',', $placeholders) . ')';

        try {
            $this->db->execute($sql, $params);
        } catch (\Throwable $e) {
        }
    }

    public function marcarTodasLeidas(int $usuarioId, ?string $module = null): void
    {
        if ($usuarioId < 1) {
            return;
        }

        $params = [
            ':usuario_id' => [$usuarioId, PDO::PARAM_INT],
        ];
        $where = 'usuario_id = :usuario_id AND leido = false';
        $moduleCondition = $this->buildModuleCondition($module, $params, 'url');
        if ($moduleCondition !== null) {
            $where .= ' AND ' . $moduleCondition;
        }

        $sql = 'UPDATE public.notificaciones SET leido = true, leido_at = NOW() WHERE ' . $where;
        $this->db->execute($sql, $params);
    }

    private function normalizeModule(?string $module): ?string
    {
        if ($module === null) {
            return null;
        }

        $module = strtolower(trim($module));
        if ($module === '' || !in_array($module, self::MODULES, true)) {
            return null;
        }

        return $module;
    }

    private function buildModuleCondition(?string $module, array &$params, string $urlField): ?string
    {
        $module = $this->normalizeModule($module);
        if ($module === null) {
            return null;
        }

        $params[':module_url_prefix'] = ['/' . $module . '/%', PDO::PARAM_STR];
        $params[':module_tickets_prefix'] = ['/tickets/ver?modulo=' . $module . '%', PDO::PARAM_STR];
        $params[':module_gestion_prefix'] = ['/gestion/ver?modulo=' . $module . '%', PDO::PARAM_STR];

        return '('
            . $urlField . ' LIKE :module_url_prefix'
            . ' OR ' . $urlField . ' LIKE :module_tickets_prefix'
            . ' OR ' . $urlField . ' LIKE :module_gestion_prefix'
            . ')';
    }
}
