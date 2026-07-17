<?php
declare(strict_types=1);

namespace App\Services\Shared;

use App\Repositories\Comercial\ContactoRepository as ComercialContactoRepository;
use App\Repositories\Cumplimiento\ContactoRepository as CumplimientoContactoRepository;

final class ContactoSyncService
{
    private ComercialContactoRepository $comercialRepo;
    private CumplimientoContactoRepository $cumplimientoRepo;

    public function __construct(
        ?ComercialContactoRepository $comercialRepo = null,
        ?CumplimientoContactoRepository $cumplimientoRepo = null
    ) {
        $this->comercialRepo = $comercialRepo ?? new ComercialContactoRepository();
        $this->cumplimientoRepo = $cumplimientoRepo ?? new CumplimientoContactoRepository();
    }

    public function esOficialDeCumplimiento(?string $titulo): bool
    {
        if ($titulo === null || trim($titulo) === '') {
            return false;
        }

        $tituloNormalizado = $this->normalizarTexto($titulo);

        $patrones = [
            'oficial de cumplimiento',
            'oficial cumplimiento',
            'oficial de',
            'oficial',
            'odc',
            'o.d.c.',
            'o.d.c',
        ];

        foreach ($patrones as $patron) {
            if (strpos($tituloNormalizado, $patron) !== false) {
                return true;
            }
        }

        return false;
    }

    public function sincronizarContactoDeProspecto(int $idCooperativa, array $contactData, ?int $userId = null): array
    {
        $resultado = [
            'comercial_id' => null,
            'cumplimiento_id' => null,
        ];

        if ($idCooperativa <= 0) {
            return $resultado;
        }

        $representante = trim((string)($contactData['representante_legal_nombre'] ?? ''));
        if ($representante !== '') {
            $telefono = trim((string)($contactData['representante_legal_celular'] ?? ''));
            $correo = trim((string)($contactData['representante_legal_correo'] ?? ''));

            $dataComercial = [
                'id_cooperativa' => $idCooperativa,
                'nombre' => $representante,
                'titulo' => 'Representante Legal',
                'cargo' => 'Representante Legal',
                'telefono_contacto' => $telefono !== '' ? $telefono : null,
                'oficial_correo' => $correo !== '' ? $correo : null,
                'nota' => 'Contacto sincronizado desde prospecto',
                'fecha_evento' => date('Y-m-d'),
                'creado_por' => $userId,
            ];

            try {
                $resultado['comercial_id'] = $this->comercialRepo->create($dataComercial);
            } catch (\Throwable $e) {
            }
        }

        $oficial = trim((string)($contactData['oficial_cumplimiento_nombre'] ?? ''));
        if ($oficial !== '') {
            $telefonoOficial = trim((string)($contactData['oficial_cumplimiento_celular'] ?? ''));
            $correoOficial = trim((string)($contactData['oficial_cumplimiento_correo'] ?? ''));

            $dataCumplimiento = [
                'id_cooperativa' => $idCooperativa,
                'nombre' => $oficial,
                'cargo' => 'Oficial de Cumplimiento',
                'telefono' => $telefonoOficial !== '' ? $telefonoOficial : null,
                'email' => $correoOficial !== '' ? $correoOficial : null,
                'canal' => null,
                'notas' => 'Contacto sincronizado desde prospecto',
                'activo' => true,
                'creado_por' => $userId,
            ];

            try {
                $resultado['cumplimiento_id'] = $this->cumplimientoRepo->create($dataCumplimiento);
            } catch (\Throwable $e) {
            }
        }

        return $resultado;
    }

    public function sincronizarACumplimientoSiAplica(int $idCooperativa, array $contactData, ?int $userId = null): ?int
    {
        $titulo = $contactData['titulo'] ?? ($contactData['cargo'] ?? ($contactData['contacto_titulo'] ?? null));

        if (!$this->esOficialDeCumplimiento($titulo)) {
            return null;
        }

        $nombre = trim((string)($contactData['nombre'] ?? ($contactData['contacto_nombre'] ?? '')));
        if ($nombre === '' || $idCooperativa <= 0) {
            return null;
        }

        $telefono = $contactData['telefono'] ?? ($contactData['telefono_contacto'] ?? $this->obtenerTelefono($contactData));
        $correo = $contactData['email'] ?? ($contactData['correo'] ?? ($contactData['oficial_correo'] ?? null));

        $data = [
            'id_cooperativa' => $idCooperativa,
            'nombre' => $nombre,
            'cargo' => $this->normalizarCargoOficial($titulo),
            'telefono' => $telefono,
            'email' => $correo,
            'canal' => null,
            'notas' => $contactData['notas'] ?? ($contactData['nota'] ?? null),
            'activo' => true,
            'creado_por' => $userId,
        ];

        try {
            return $this->cumplimientoRepo->create($data);
        } catch (\Throwable $e) {
            return null;
        }
    }

    private function normalizarTexto(string $texto): string
    {
        $texto = mb_strtolower(trim($texto), 'UTF-8');

        $reemplazos = [
            'á' => 'a', 'é' => 'e', 'í' => 'i', 'ó' => 'o', 'ú' => 'u',
            'à' => 'a', 'è' => 'e', 'ì' => 'i', 'ò' => 'o', 'ù' => 'u',
            'ä' => 'a', 'ë' => 'e', 'ï' => 'i', 'ö' => 'o', 'ü' => 'u',
            'ñ' => 'n',
        ];

        return strtr($texto, $reemplazos);
    }

    private function normalizarCargoOficial(?string $titulo): string
    {
        if ($titulo === null || trim($titulo) === '') {
            return 'Oficial de Cumplimiento';
        }

        $tituloLower = $this->normalizarTexto($titulo);

        if (strpos($tituloLower, 'oficial de cumplimiento') !== false) {
            return 'Oficial de Cumplimiento';
        }

        if (strpos($tituloLower, 'oficial cumplimiento') !== false) {
            return 'Oficial de Cumplimiento';
        }

        if (strpos($tituloLower, 'oficial de') !== false || strpos($tituloLower, 'oficial') !== false) {
            return 'Oficial de Cumplimiento';
        }

        return trim($titulo);
    }

    private function obtenerTelefono(array $data): ?string
    {
        $telefono = $data['telefono_movil'] ?? null;
        if ($telefono !== null && trim((string)$telefono) !== '') {
            return trim((string)$telefono);
        }

        $telefono = $data['telefono_fijo'] ?? null;
        if ($telefono !== null && trim((string)$telefono) !== '') {
            return trim((string)$telefono);
        }

        $telefono = $data['telefono'] ?? ($data['telefono_contacto'] ?? null);
        if ($telefono !== null && trim((string)$telefono) !== '') {
            return trim((string)$telefono);
        }

        return null;
    }
}
