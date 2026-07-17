<?php
declare(strict_types=1);

namespace App\Services\Shared;

use DateTimeImmutable;
use DateTimeInterface;

final class ValidationService
{
    public function validarEntidad(array $in): array
    {
        $digits = static function ($value): string {
            $filtered = preg_replace('/\D+/', '', (string)$value);
            return $filtered ?? '';
        };

        $intOrNull = static function ($value): ?int {
            if ($value === '' || $value === null) {
                return null;
            }
            if (is_numeric($value)) {
                return (int)$value;
            }
            return null;
        };

        $email = trim((string)($in['email'] ?? ''));
        $tipoEntidad = trim((string)($in['tipo_entidad'] ?? ''));
        $red = trim((string)($in['red'] ?? ''));
        if ($tipoEntidad === '') {
            $base = trim((string)($in['tipo_entidad_base'] ?? 'sujeto_financiero'));
            if ($base === 'sujeto_no_financiero') {
                $tipoEntidad = trim((string)($in['tipo_entidad_no_financiero'] ?? 'caja_ahorros'));
            } else {
                $tipoEntidad = trim((string)($in['tipo_entidad_financiero'] ?? 'cooperativa'));
            }
        }

        $entornoInstalacion = trim((string)($in['entorno_instalacion'] ?? ''));
        $red = trim((string)($in['red'] ?? ''));

        $activa = true;
        if (array_key_exists('activa', $in)) {
            $activa = (bool)$in['activa'];
        } elseif (isset($in['estado'])) {
            $activa = ((string)$in['estado']) === 'activo';
        }

        $coreFinancieroActual = trim((string)($in['core_financiero_actual'] ?? ''));

        $data = [
            'nombre'          => trim((string)($in['nombre'] ?? '')),
            'ruc'             => $digits($in['nit'] ?? $in['ruc'] ?? ''),
            'telefono_fijo'   => $digits($in['telefono_fijo'] ?? $in['tfijo'] ?? ''),
            'telefono_movil'  => $digits($in['telefono_movil'] ?? $in['tmov'] ?? ''),
            'email'           => $email,
            'provincia_id'    => $intOrNull($in['provincia_id'] ?? null),
            'canton_id'       => $intOrNull($in['canton_id'] ?? null),
            'tipo_entidad'    => $tipoEntidad !== '' ? $tipoEntidad : 'cooperativa',
            'id_segmento'     => $intOrNull($in['id_segmento'] ?? null),
            'grupo_entidad'   => $intOrNull($in['grupo_entidad'] ?? null),
            'notas'           => trim((string)($in['notas'] ?? '')),
            'direccion_calle' => trim((string)($in['direccion_calle'] ?? $in['calle_principal'] ?? '')),
            'direccion_interseccion' => trim((string)($in['direccion_interseccion'] ?? $in['interseccion'] ?? '')),
            'entorno_instalacion' => $entornoInstalacion !== '' ? $entornoInstalacion : null,
            'red'             => $red !== '' ? $red : null,
            'core_financiero_actual' => $coreFinancieroActual !== '' ? $coreFinancieroActual : null,
            'activa'          => $activa,
        ];

        $data['nit'] = $data['ruc'];

        $servicios = $in['servicios'] ?? ($in['productos_ofertados'] ?? []);
        if (!is_array($servicios)) {
            $servicios = [$servicios];
        }
        $data['servicios'] = array_values(array_unique(array_map(
            static fn($value) => (int)$value,
            array_filter($servicios, static fn($value) => is_numeric($value))
        )));

        $errors = [];

        if ($data['nombre'] === '') {
            $errors['nombre'] = 'El nombre es obligatorio';
        }

        if ($data['ruc'] === '') {
            $errors['ruc'] = 'El RUC es obligatorio';
        } elseif (strlen($data['ruc']) < 10 || strlen($data['ruc']) > 13) {
            $errors['ruc'] = 'La cédula/RUC debe tener entre 10 y 13 dígitos';
        }

        if ($data['telefono_fijo'] !== '' && strlen($data['telefono_fijo']) !== 7) {
            $errors['telefono_fijo'] = 'El teléfono fijo debe tener 7 dígitos';
        }

        if ($data['telefono_movil'] !== '' && strlen($data['telefono_movil']) !== 10) {
            $errors['telefono_movil'] = 'El celular debe tener 10 dígitos';
        }

        if ($data['email'] !== '' && !filter_var($data['email'], FILTER_VALIDATE_EMAIL)) {
            $errors['email'] = 'El correo debe tener un formato válido';
        }

        if ($data['direccion_calle'] !== '' && mb_strlen($data['direccion_calle']) > 255) {
            $errors['direccion_calle'] = 'La calle no puede exceder 255 caracteres';
        }

        if ($data['direccion_interseccion'] !== '' && mb_strlen($data['direccion_interseccion']) > 255) {
            $errors['direccion_interseccion'] = 'La intersección no puede exceder 255 caracteres';
        }

        if ($data['core_financiero_actual'] !== null && mb_strlen($data['core_financiero_actual']) > 150) {
            $errors['core_financiero_actual'] = 'El core financiero no puede exceder 150 caracteres';
        }

        $permitidos = ['cooperativa', 'mutualista', 'caja_ahorros', 'casa_valores', 'banca_segundo_piso', 'sujeto_no_financiero', 'sujeto_financiero'];
        if (!in_array($data['tipo_entidad'], $permitidos, true)) {
            $data['tipo_entidad'] = 'cooperativa';
        }
        if ($data['tipo_entidad'] === 'sujeto_financiero') {
            $data['tipo_entidad'] = 'cooperativa';
        }
        if ($data['tipo_entidad'] === 'sujeto_no_financiero') {
            $data['tipo_entidad'] = 'caja_ahorros';
        }

        if ($data['tipo_entidad'] !== 'cooperativa') {
            $data['id_segmento'] = null;
        }

        $grupoPermitidos = [];
        if ($data['tipo_entidad'] === 'caja_ahorros') {
            $grupoPermitidos = [1, 2, 3];
        } elseif ($data['tipo_entidad'] === 'casa_valores') {
            $grupoPermitidos = [1];
        } elseif ($data['tipo_entidad'] === 'banca_segundo_piso') {
            $grupoPermitidos = [1, 2];
        }

        if (empty($grupoPermitidos)) {
            $data['grupo_entidad'] = null;
        } elseif ($data['grupo_entidad'] === null) {
            $data['grupo_entidad'] = $grupoPermitidos[0];
        } elseif (!in_array($data['grupo_entidad'], $grupoPermitidos, true)) {
            $errors['grupo_entidad'] = 'Seleccione un grupo válido';
        }

        $entornosPermitidos = ['servidores', 'computadora', 'maquina_virtual'];
        if ($data['entorno_instalacion'] !== null && !in_array($data['entorno_instalacion'], $entornosPermitidos, true)) {
            $errors['entorno_instalacion'] = 'Seleccione un entorno válido';
        }

        if ($data['red'] !== null) {
            $data['red'] = strtoupper($data['red']);
        }
        if ($data['tipo_entidad'] !== 'cooperativa' && $data['red'] !== null) {
            $data['red'] = null;
        }

        return [
            'ok'     => empty($errors),
            'errors' => $errors,
            'data'   => $data,
        ];
    }

    public function validarProspecto(array $in): array
    {
        $digits = static function ($value): string {
            $filtered = preg_replace('/\D+/', '', (string)$value);
            return $filtered ?? '';
        };

        $intOrNull = static function ($value): ?int {
            if ($value === '' || $value === null) {
                return null;
            }
            if (is_numeric($value)) {
                return (int)$value;
            }
            return null;
        };

        $tipoEntidad = trim((string)($in['tipo_entidad'] ?? ''));
        if ($tipoEntidad === '') {
            $base = trim((string)($in['tipo_entidad_base'] ?? 'sujeto_financiero'));
            if ($base === 'cajas') {
                $tipoEntidad = trim((string)($in['tipo_entidad_caja'] ?? 'casa_valores'));
            } elseif ($base === 'sujeto_no_financiero') {
                $tipoEntidad = trim((string)($in['tipo_entidad_no_financiero'] ?? 'sujeto_natural'));
            } else {
                $tipoEntidad = trim((string)($in['tipo_entidad_financiero'] ?? 'cooperativa'));
            }
        }
        $correoEmpresarial = trim((string)($in['correo_empresarial'] ?? ''));
        $actividadNueva = trim((string)($in['actividad_economica_nueva'] ?? ''));
        $red = trim((string)($in['red'] ?? ''));
        $coreFinancieroActual = trim((string)($in['core_financiero_actual'] ?? ''));
        $propuestaPeriodo = strtolower(trim((string)($in['propuesta_periodo'] ?? '')));
        if ($propuestaPeriodo !== 'mensual' && $propuestaPeriodo !== 'anual') {
            $propuestaPeriodo = 'mensual';
        }
        $productosInput = $in['productos_ofertados'] ?? [];
        if (!is_array($productosInput)) {
            $productosInput = [$productosInput];
        }
        $productos = [];
        foreach ($productosInput as $entry) {
            if ($entry === '' || $entry === null) {
                continue;
            }
            $id = (int)$entry;
            if ($id > 0 && !in_array($id, $productos, true)) {
                $productos[] = $id;
            }
        }

        $data = [
            'nombre' => trim((string)($in['nombre'] ?? '')),
            'tipo_entidad' => $tipoEntidad !== '' ? $tipoEntidad : 'cooperativa',
            'segmento_id' => $intOrNull($in['segmento_id'] ?? null),
            'grupo_entidad' => $intOrNull($in['grupo_entidad'] ?? null),
            'actividad_economica_id' => $intOrNull($in['actividad_economica_id'] ?? null),
            'actividad_economica_nueva' => $actividadNueva !== '' ? $actividadNueva : null,
            'productos_ofertados' => $productos,
            'ruc' => $digits($in['ruc'] ?? $in['cedula'] ?? $in['nit'] ?? ''),
            'representante_legal_nombre' => trim((string)($in['representante_legal_nombre'] ?? '')),
            'representante_legal_cedula' => $digits($in['representante_legal_cedula'] ?? ''),
            'representante_legal_correo' => trim((string)($in['representante_legal_correo'] ?? '')),
            'representante_legal_celular' => $digits($in['representante_legal_celular'] ?? ''),
            'oficial_cumplimiento_nombre' => trim((string)($in['oficial_cumplimiento_nombre'] ?? '')),
            'oficial_cumplimiento_cedula' => $digits($in['oficial_cumplimiento_cedula'] ?? ''),
            'oficial_cumplimiento_correo' => trim((string)($in['oficial_cumplimiento_correo'] ?? '')),
            'oficial_cumplimiento_celular' => $digits($in['oficial_cumplimiento_celular'] ?? ''),
            'telefono_fijo' => $digits($in['telefono_fijo'] ?? ''),
            'telefono_movil' => $digits($in['telefono_movil'] ?? ''),
            'correo_empresarial' => $correoEmpresarial,
            'provincia_id' => $intOrNull($in['provincia_id'] ?? null),
            'canton_id' => $intOrNull($in['canton_id'] ?? null),
            'direccion' => trim((string)($in['direccion'] ?? '')),
            'core_financiero' => trim((string)($in['core_financiero'] ?? '')),
            'red' => $red !== '' ? $red : null,
            'observaciones_propuesta' => trim((string)($in['observaciones_propuesta'] ?? '')),
            'matrix_precio' => $this->parseDecimal($in['matrix_precio'] ?? null),
            'pj_precio' => $this->parseDecimal($in['pj_precio'] ?? null),
            'sic_licencias_gratuitas' => $intOrNull($in['sic_licencias_gratuitas'] ?? null),
            'sic_licencias_pago' => $intOrNull($in['sic_licencias_pago'] ?? null),
            'sic_licencias_pago_precio' => $this->parseDecimal($in['sic_licencias_pago_precio'] ?? null),
            'sic_licencias_core' => trim((string)($in['sic_licencias_core'] ?? '')),
            'sic_core_precio' => $this->parseDecimal($in['sic_core_precio'] ?? null),
            'sispla_listas_automaticas' => trim((string)($in['sispla_listas_automaticas'] ?? '')),
            'sispla_precio' => $this->parseDecimal($in['sispla_precio'] ?? null),
            'sispla_sa_precio' => $this->parseDecimal($in['sispla_sa_precio'] ?? null),
            'corefin_precio' => $this->parseDecimal($in['corefin_precio'] ?? null),
            'riesgos_precio' => $this->parseDecimal($in['riesgos_precio'] ?? null),
            'protecdatos_precio' => $this->parseDecimal($in['protecdatos_precio'] ?? null),
            'descuento_porcentaje' => $this->parseDecimal($in['descuento_porcentaje'] ?? null),
            'valor_propuesta' => $this->parseDecimal($in['valor_propuesta'] ?? null),
            'precio_venta' => $this->parseDecimal($in['precio_venta'] ?? null),
            'iva_porcentaje' => $this->parseDecimal($in['iva_porcentaje'] ?? null),
            'iva_valor' => $this->parseDecimal($in['iva_valor'] ?? null),
            'total_propuesta' => $this->parseDecimal($in['total_propuesta'] ?? null),
            'core_financiero_actual' => $coreFinancieroActual !== '' ? $coreFinancieroActual : null,
            'propuesta_periodo' => $propuestaPeriodo,
        ];

        if ($data['precio_venta'] === null && $data['valor_propuesta'] !== null) {
            $data['precio_venta'] = $data['valor_propuesta'];
        }

        $basePropuesta = $data['precio_venta'] !== null ? $data['precio_venta'] : $data['valor_propuesta'];
        if ($basePropuesta !== null && $data['iva_porcentaje'] !== null && $data['iva_valor'] === null) {
            $data['iva_valor'] = round($basePropuesta * ($data['iva_porcentaje'] / 100), 2);
        }
        if ($basePropuesta !== null && $data['iva_valor'] !== null && $data['total_propuesta'] === null) {
            $data['total_propuesta'] = $basePropuesta + $data['iva_valor'];
        }

        if ($data['nombre'] !== '') {
            $data['nombre'] = mb_strtoupper($data['nombre'], 'UTF-8');
        }

        $errors = [];

        if ($data['nombre'] === '') {
            $errors['nombre'] = 'El nombre es obligatorio';
        }

        if ($data['ruc'] !== '' && (strlen($data['ruc']) < 10 || strlen($data['ruc']) > 13)) {
            $errors['ruc'] = 'La cédula/RUC debe tener entre 10 y 13 dígitos';
        }

        if ($data['representante_legal_nombre'] === '') {
            $errors['representante_legal_nombre'] = 'El representante legal es obligatorio';
        }

        if ($data['representante_legal_cedula'] === '') {
            $errors['representante_legal_cedula'] = 'La cédula/RUC del representante es obligatoria';
        } elseif (strlen($data['representante_legal_cedula']) < 10 || strlen($data['representante_legal_cedula']) > 13) {
            $errors['representante_legal_cedula'] = 'La cédula/RUC del representante debe tener entre 10 y 13 dígitos';
        }

        if ($data['representante_legal_celular'] === '') {
            $errors['representante_legal_celular'] = 'El celular del representante es obligatorio';
        } elseif (strlen($data['representante_legal_celular']) !== 10) {
            $errors['representante_legal_celular'] = 'El celular del representante debe tener 10 dígitos';
        }

        if ($data['representante_legal_correo'] === '') {
            $errors['representante_legal_correo'] = 'El correo del representante es obligatorio';
        } elseif (!filter_var($data['representante_legal_correo'], FILTER_VALIDATE_EMAIL)) {
            $errors['representante_legal_correo'] = 'El correo del representante debe tener un formato válido';
        }

        if ($data['oficial_cumplimiento_cedula'] !== '' && (strlen($data['oficial_cumplimiento_cedula']) < 10 || strlen($data['oficial_cumplimiento_cedula']) > 13)) {
            $errors['oficial_cumplimiento_cedula'] = 'La cédula/RUC del oficial debe tener entre 10 y 13 dígitos';
        }

        if ($data['oficial_cumplimiento_celular'] !== '' && strlen($data['oficial_cumplimiento_celular']) !== 10) {
            $errors['oficial_cumplimiento_celular'] = 'El celular del oficial debe tener 10 dígitos';
        }

        if ($data['oficial_cumplimiento_correo'] !== '' && !filter_var($data['oficial_cumplimiento_correo'], FILTER_VALIDATE_EMAIL)) {
            $errors['oficial_cumplimiento_correo'] = 'El correo del oficial debe tener un formato válido';
        }

        if ($data['telefono_fijo'] === '') {
            $errors['telefono_fijo'] = 'El teléfono fijo es obligatorio';
        } elseif (strlen($data['telefono_fijo']) < 7 || strlen($data['telefono_fijo']) > 10) {
            $errors['telefono_fijo'] = 'El teléfono fijo debe tener entre 7 y 10 dígitos';
        }

        if ($data['telefono_movil'] === '') {
            $errors['telefono_movil'] = 'El celular es obligatorio';
        } elseif (strlen($data['telefono_movil']) !== 10) {
            $errors['telefono_movil'] = 'El celular debe tener 10 dígitos';
        }

        if ($data['correo_empresarial'] === '') {
            $errors['correo_empresarial'] = 'El correo empresarial es obligatorio';
        } elseif (!filter_var($data['correo_empresarial'], FILTER_VALIDATE_EMAIL)) {
            $errors['correo_empresarial'] = 'El correo empresarial debe tener un formato válido';
        }

        if ($data['provincia_id'] === null) {
            $errors['provincia_id'] = 'Selecciona una provincia';
        }

        if ($data['canton_id'] === null) {
            $errors['canton_id'] = 'Selecciona un cantón';
        }

        if ($data['direccion'] !== '' && mb_strlen($data['direccion']) > 240) {
            $errors['direccion'] = 'La dirección no puede exceder 240 caracteres';
        }

        if ($data['core_financiero'] !== '' && mb_strlen($data['core_financiero']) > 240) {
            $errors['core_financiero'] = 'El core financiero no puede exceder 240 caracteres';
        }
        if ($data['core_financiero_actual'] !== null && mb_strlen($data['core_financiero_actual']) > 150) {
            $errors['core_financiero_actual'] = 'El core financiero actual no puede exceder 150 caracteres';
        }

        if ($data['observaciones_propuesta'] !== '' && mb_strlen($data['observaciones_propuesta']) > 240) {
            $errors['observaciones_propuesta'] = 'Las observaciones no pueden exceder 240 caracteres';
        }

        $permitidos = ['cooperativa', 'mutualista', 'caja_ahorros', 'casa_valores', 'banca_segundo_piso', 'sujeto_natural', 'sujeto_juridico', 'sujeto_no_financiero', 'sujeto_financiero'];
        if (!in_array($data['tipo_entidad'], $permitidos, true)) {
            $data['tipo_entidad'] = 'cooperativa';
        }
        if ($data['tipo_entidad'] === 'sujeto_financiero') {
            $data['tipo_entidad'] = 'cooperativa';
        }
        if ($data['tipo_entidad'] === 'sujeto_no_financiero') {
            $data['tipo_entidad'] = 'sujeto_natural';
        }

        if ($data['tipo_entidad'] !== 'cooperativa') {
            $data['segmento_id'] = null;
        }

        if ($data['tipo_entidad'] !== 'cooperativa') {
            $data['red'] = null;
        } elseif ($data['red'] !== null) {
            $data['red'] = strtoupper($data['red']);
        }

        $grupoPermitidos = [];
        if ($data['tipo_entidad'] === 'caja_ahorros') {
            $grupoPermitidos = [1, 2, 3];
        } elseif ($data['tipo_entidad'] === 'casa_valores') {
            $grupoPermitidos = [1];
        } elseif ($data['tipo_entidad'] === 'banca_segundo_piso') {
            $grupoPermitidos = [1, 2];
        } elseif ($data['tipo_entidad'] === 'sujeto_juridico') {
            $grupoPermitidos = [1, 2, 3];
        }

        if (empty($grupoPermitidos)) {
            $data['grupo_entidad'] = null;
        } elseif ($data['grupo_entidad'] !== null && !in_array($data['grupo_entidad'], $grupoPermitidos, true)) {
            $errors['grupo_entidad'] = 'Seleccione un grupo válido';
        }

        if ($data['tipo_entidad'] !== 'sujeto_juridico') {
            $data['actividad_economica_id'] = null;
            $data['actividad_economica_nueva'] = null;
        } elseif ($data['actividad_economica_id'] === null && $actividadNueva === '') {
            $errors['actividad_economica_id'] = 'Seleccione o agregue una actividad económica';
        }

        if ($data['ruc'] === '') {
            $data['ruc'] = null;
        }

        if ($data['representante_legal_nombre'] === '') {
            $data['representante_legal_nombre'] = null;
        }

        if ($data['representante_legal_cedula'] === '') {
            $data['representante_legal_cedula'] = null;
        }

        if ($data['representante_legal_correo'] === '') {
            $data['representante_legal_correo'] = null;
        }

        if ($data['representante_legal_celular'] === '') {
            $data['representante_legal_celular'] = null;
        }

        if ($data['oficial_cumplimiento_nombre'] === '') {
            $data['oficial_cumplimiento_nombre'] = null;
        }

        if ($data['oficial_cumplimiento_cedula'] === '') {
            $data['oficial_cumplimiento_cedula'] = null;
        }

        if ($data['oficial_cumplimiento_correo'] === '') {
            $data['oficial_cumplimiento_correo'] = null;
        }

        if ($data['oficial_cumplimiento_celular'] === '') {
            $data['oficial_cumplimiento_celular'] = null;
        }

        if ($data['telefono_fijo'] === '') {
            $data['telefono_fijo'] = null;
        }

        if ($data['correo_empresarial'] === '') {
            $data['correo_empresarial'] = null;
        }

        if ($data['direccion'] === '') {
            $data['direccion'] = null;
        }

        if ($data['core_financiero'] === '') {
            $data['core_financiero'] = null;
        }
        if ($data['core_financiero_actual'] === '') {
            $data['core_financiero_actual'] = null;
        }

        if ($data['observaciones_propuesta'] === '') {
            $data['observaciones_propuesta'] = null;
        }

        if ($data['sic_licencias_core'] === '') {
            $data['sic_licencias_core'] = null;
        }

        if ($data['sispla_listas_automaticas'] === '') {
            $data['sispla_listas_automaticas'] = null;
        }

        return [
            'ok' => empty($errors),
            'errors' => $errors,
            'data' => $data,
        ];
    }

    private function parseDecimal($value): ?float
    {
        if ($value === '' || $value === null) {
            return null;
        }
        if (is_numeric($value)) {
            $parsed = (float)$value;
            return $parsed >= 0 ? $parsed : null;
        }
        return null;
    }

    public function stringLength(string $value, int $min, int $max): bool
    {
        $length = mb_strlen($value);
        return $length >= $min && $length <= $max;
    }

    public function regex(string $value, string $pattern): bool
    {
        return (bool)preg_match($pattern, $value);
    }

    public function dateTimeValid(string $value, string $format = DateTimeInterface::ATOM): bool
    {
        $dateTime = DateTimeImmutable::createFromFormat($format, $value);
        if ($dateTime === false) {
            return false;
        }

        return $dateTime->format($format) === $value;
    }

    public function dateTimeFuture(string $value, string $format = DateTimeInterface::ATOM): bool
    {
        if (!$this->dateTimeValid($value, $format)) {
            return false;
        }

        $dateTime = DateTimeImmutable::createFromFormat($format, $value);
        if ($dateTime === false) {
            return false;
        }

        return $dateTime > new DateTimeImmutable();
    }

    public function digits(string $value, int $minLength, int $maxLength): bool
    {
        if ($value === '') {
            return false;
        }

        if (!preg_match('/^\d+$/', $value)) {
            return false;
        }

        $length = strlen($value);
        return $length >= $minLength && $length <= $maxLength;
    }
}
