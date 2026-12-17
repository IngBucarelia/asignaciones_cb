<?php

namespace App\Http\Controllers;

use App\Models\RegistroCosecha;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class CosechaController extends Controller
{
    /**
     * Panel consolidado de registros (admin y consulta de báscula).
     */
    public function index(Request $request): View
    {
        return view('admin.index', $this->datosPanel($request));
    }

    /**
     * Bloque dinámico del panel (totales, carros y paginación) para
     * actualizarlo en sitio sin recargar la pantalla completa.
     */
    public function panel(Request $request): JsonResponse
    {
        $datos = $this->datosPanel($request);

        return response()->json([
            'huella' => $datos['huella'],
            'html' => view('admin._panel', $datos)->render(),
        ]);
    }

    /**
     * Huella de los registros: cambia cuando entra o se completa una tarjeta.
     * El panel la consulta para saber si debe refrescar su contenido.
     */
    public function estado(): JsonResponse
    {
        return response()->json([
            'huella' => $this->huellaRegistros(),
        ]);
    }

    /**
     * Datos compartidos por la vista completa y por la actualización parcial.
     *
     * @return array<string, mixed>
     */
    private function datosPanel(Request $request): array
    {
        $porPagina = (int) $request->input('por_pagina', 100);

        if (! in_array($porPagina, [15, 30, 50, 100, 200], true)) {
            $porPagina = 100;
        }

        // Por defecto se muestra SOLO HOY. Con periodo=todos se ven todos
        // los días; con periodo=personalizado mandan Desde/Hasta del form.
        $periodo = $request->input('periodo', 'hoy');
        if (! in_array($periodo, ['hoy', 'todos', 'personalizado'], true)) {
            $periodo = 'hoy';
        }

        if ($periodo === 'hoy') {
            $hoy = now()->toDateString();
            $request->merge(['fecha_desde' => $hoy, 'fecha_hasta' => $hoy]);
        } elseif ($periodo === 'todos') {
            $request->merge(['fecha_desde' => null, 'fecha_hasta' => null]);
        }

        // Orden: primero la placa (un carro junto), dentro de cada carro
        // la tarjeta más reciente primero.
        $registros = $this->filteredQuery($request)
            ->with(['supervisor:id,name', 'conductor:id,name,placa'])
            ->orderByRaw("CASE WHEN placa IS NULL OR TRIM(placa) = '' THEN 1 ELSE 0 END")
            ->orderByRaw('UPPER(TRIM(placa))')
            ->orderByDesc('fecha_hora_supervisor')
            ->orderByDesc('id')
            ->paginate($porPagina)
            ->withQueryString();

        $totales = $this->filteredQuery($request)
            ->selectRaw('COUNT(*) as total_registros')
            ->selectRaw('COALESCE(SUM(peso), 0) as peso_total')
            ->selectRaw('COALESCE(SUM(numero_racimos), 0) as racimos_total')
            ->selectRaw('COALESCE(SUM(numero_timbos), 0) as timbos_total')
            ->selectRaw('COALESCE(SUM(CASE WHEN fecha_hora_conductor IS NULL THEN 1 ELSE 0 END), 0) as pendientes_total')
            ->selectRaw('COALESCE(SUM(CASE WHEN fecha_hora_conductor IS NOT NULL THEN 1 ELSE 0 END), 0) as completados_total')
            ->first();

        // Resumen de todos los registros filtrados, aunque estén en otra página.
        // Un supervisor puede generar muchas asignaciones por día.
        $resumenSupervisores = $this->filteredQuery($request)
            ->select('supervisor_id')
            ->selectRaw('COUNT(*) as total_registros')
            ->selectRaw('COALESCE(SUM(CASE WHEN fecha_hora_conductor IS NULL THEN 1 ELSE 0 END), 0) as pendientes_total')
            ->selectRaw('COALESCE(SUM(CASE WHEN fecha_hora_conductor IS NOT NULL THEN 1 ELSE 0 END), 0) as completados_total')
            ->selectRaw('COALESCE(SUM(numero_racimos), 0) as racimos_total')
            ->selectRaw('COALESCE(SUM(numero_timbos), 0) as timbos_total')
            ->selectRaw('COALESCE(SUM(peso), 0) as peso_total')
            ->groupBy('supervisor_id')
            ->orderByDesc('total_registros')
            ->get();

        // Resumen por placa (carro) de todos los registros filtrados:
        // es la unidad que se copia al otro sistema.
        $resumenPlacasCrudo = $this->filteredQuery($request)
            ->select('placa')
            ->selectRaw('COUNT(*) as total_registros')
            ->selectRaw('COALESCE(SUM(CASE WHEN fecha_hora_conductor IS NULL THEN 1 ELSE 0 END), 0) as pendientes_total')
            ->selectRaw('COALESCE(SUM(CASE WHEN fecha_hora_conductor IS NOT NULL THEN 1 ELSE 0 END), 0) as completados_total')
            ->selectRaw('COALESCE(SUM(numero_racimos), 0) as racimos_total')
            ->selectRaw('COALESCE(SUM(numero_timbos), 0) as timbos_total')
            ->selectRaw('COALESCE(SUM(peso), 0) as peso_total')
            ->selectRaw('MAX(fecha_hora_supervisor) as ultima_fecha')
            ->groupBy('placa')
            ->get();

        // La normalización (mayúsculas/sin espacios) se hace en PHP:
        // agrupar por la expresión en SQL dispara el error 1055 de
        // ONLY_FULL_GROUP_BY en este MySQL. Aquí además se fusionan
        // variantes de la misma placa ('abc123' y 'ABC123').
        $porPlaca = collect();
        foreach ($resumenPlacasCrudo as $grupoPlaca) {
            $clavePlaca = strtoupper(trim((string) ($grupoPlaca->placa ?? ''))) ?: null;

            if (! $porPlaca->has($clavePlaca)) {
                $grupoPlaca->placa = $clavePlaca;
                $porPlaca->put($clavePlaca, $grupoPlaca);
                continue;
            }

            $destino = $porPlaca->get($clavePlaca);
            $destino->total_registros = (int) $destino->total_registros + (int) $grupoPlaca->total_registros;
            $destino->pendientes_total = (int) $destino->pendientes_total + (int) $grupoPlaca->pendientes_total;
            $destino->completados_total = (int) $destino->completados_total + (int) $grupoPlaca->completados_total;
            $destino->racimos_total = (int) $destino->racimos_total + (int) $grupoPlaca->racimos_total;
            $destino->timbos_total = (int) $destino->timbos_total + (int) $grupoPlaca->timbos_total;
            $destino->peso_total = (float) $destino->peso_total + (float) $grupoPlaca->peso_total;
            if ($grupoPlaca->ultima_fecha > $destino->ultima_fecha) {
                $destino->ultima_fecha = $grupoPlaca->ultima_fecha;
            }
        }

        $resumenPlacas = $porPlaca->values()
            ->sort(function ($a, $b) {
                $aSinPlaca = empty($a->placa);
                $bSinPlaca = empty($b->placa);

                if ($aSinPlaca !== $bSinPlaca) {
                    return $aSinPlaca ? 1 : -1;
                }

                // Más reciente primero (según la última tarjeta del carro).
                $porFecha = $b->ultima_fecha <=> $a->ultima_fecha;
                if ($porFecha !== 0) {
                    return $porFecha;
                }

                return strcmp((string) $a->placa, (string) $b->placa);
            })
            ->values();

        $nombresSupervisores = User::query()
            ->whereIn('id', $resumenSupervisores->pluck('supervisor_id'))
            ->pluck('name', 'id');

        $supervisores = User::query()
            ->where('role', User::ROLE_SUPERVISOR)
            ->orderBy('name')
            ->get(['id', 'name']);

        $conductores = User::query()
            ->where('role', User::ROLE_CONDUCTOR)
            ->orderBy('name')
            ->get(['id', 'name', 'placa']);

        return [
            'registros' => $registros,
            'totales' => $totales,
            'supervisores' => $supervisores,
            'conductores' => $conductores,
            'resumenSupervisores' => $resumenSupervisores,
            'resumenPlacas' => $resumenPlacas,
            'nombresSupervisores' => $nombresSupervisores,
            'porPagina' => $porPagina,
            'periodo' => $periodo,
            'huella' => $this->huellaRegistros(),
        ];
    }

    /**
     * Huella estable para detectar cambios en los registros de cosecha.
     */
    private function huellaRegistros(): string
    {
        $datos = RegistroCosecha::query()
            ->selectRaw('COUNT(*) as total')
            ->selectRaw('MAX(id) as ultimo_id')
            ->selectRaw('MAX(updated_at) as ultima_actualizacion')
            ->selectRaw('COALESCE(SUM(numero_racimos), 0) as total_racimos')
            ->selectRaw('COALESCE(SUM(numero_timbos), 0) as total_timbos')
            ->selectRaw('COALESCE(SUM(peso), 0) as total_peso')
            ->selectRaw('COALESCE(SUM(CASE WHEN fecha_hora_conductor IS NOT NULL THEN 1 ELSE 0 END), 0) as completados')
            ->first();

        return hash('sha256', implode('|', [
            (int) ($datos->total ?? 0),
            (int) ($datos->ultimo_id ?? 0),
            (string) ($datos->ultima_actualizacion ?? ''),
            (int) ($datos->total_racimos ?? 0),
            (int) ($datos->total_timbos ?? 0),
            number_format((float) ($datos->total_peso ?? 0), 2, '.', ''),
            (int) ($datos->completados ?? 0),
        ]));
    }

    /**
     * Registro de Etapa 1 enviado por el supervisor.
     *
     * La tarjeta NFC sigue siendo la fuente principal de los datos. Este
     * endpoint permite que el panel administrativo muestre la información
     * capturada por el supervisor como registro pendiente, antes de que
     * báscula complete la Etapa 3.
     */
    public function registrarSupervisorApi(Request $request): JsonResponse
    {
        $data = $request->validate([
            'batch_uuid' => ['required', 'uuid'],
            'supervisor_id' => [
                'required',
                'integer',
                Rule::exists('users', 'id')->where(fn ($query) => $query->where('role', User::ROLE_SUPERVISOR)),
            ],
            'numero_cuadrilla' => ['required', 'string', 'max:50'],
            'numero_lote' => ['required', 'string', 'max:50'],
            'fecha_hora_supervisor' => ['required', 'date'],
            'cedulas_cortadores' => ['required', 'array', 'min:1'],
            'cedulas_cortadores.*' => ['required', 'string', 'max:30'],
        ]);

        if ((int) $data['supervisor_id'] !== (int) $request->user()->id) {
            return response()->json([
                'ok' => false,
                'message' => 'Solo puede registrar datos de su propio usuario supervisor.',
            ], 403);
        }

        $registro = RegistroCosecha::query()->firstOrCreate(
            ['batch_uuid' => $data['batch_uuid']],
            $data
        );

        return response()->json([
            'ok' => true,
            'duplicado' => ! $registro->wasRecentlyCreated,
            'registro' => $registro,
        ], $registro->wasRecentlyCreated ? 201 : 200);
    }

    /**
     * Registro idempotente enviado desde la Etapa 3 (báscula).
     * batch_uuid se usa como clave única: reintentos no duplican filas.
     */
    public function registrarApi(Request $request): JsonResponse
    {
        $data = $request->validate([
            'batch_uuid' => ['required', 'uuid'],
            'supervisor_id' => [
                'required',
                'integer',
                Rule::exists('users', 'id')->where(fn ($query) => $query->where('role', User::ROLE_SUPERVISOR)),
            ],
            'numero_cuadrilla' => ['required', 'string', 'max:50'],
            'numero_lote' => ['required', 'string', 'max:50'],
            'fecha_hora_supervisor' => ['required', 'date'],
            'cedulas_cortadores' => ['required', 'array', 'min:1'],
            'cedulas_cortadores.*' => ['required', 'string', 'max:30'],
            'conductor_id' => [
                'required',
                'integer',
                Rule::exists('users', 'id')->where(fn ($query) => $query->where('role', User::ROLE_CONDUCTOR)),
            ],
            'tipo' => ['nullable', Rule::in(['malla', 'timbo'])],
            'numero_racimos' => ['required', 'integer', 'min:0'],
            'numero_timbos' => ['nullable', 'integer', 'min:0'],
            'peso' => ['required', 'numeric', 'min:0'],
            'placa' => ['nullable', 'string', 'max:50'],
            'fecha_hora_conductor' => ['required', 'date'],
        ]);

        return $this->upsertRegistro($data);
    }

    /**
     * Registro idempotente enviado desde la Etapa 2 (conductor).
     *
     * El conductor ya tiene, en la tarjeta, los datos del supervisor; al
     * registrar racimos, peso y placa puede sincronizar el registro completo
     * al panel igual que báscula. Como batch_uuid es la clave única, si
     * báscula procesa después la tarjeta la operación no duplica filas.
     */
    public function registrarConductorApi(Request $request): JsonResponse
    {
        $data = $request->validate([
            'batch_uuid' => ['required', 'uuid'],
            'supervisor_id' => [
                'required',
                'integer',
                Rule::exists('users', 'id')->where(fn ($query) => $query->where('role', User::ROLE_SUPERVISOR)),
            ],
            'numero_cuadrilla' => ['required', 'string', 'max:50'],
            'numero_lote' => ['required', 'string', 'max:50'],
            'fecha_hora_supervisor' => ['required', 'date'],
            'cedulas_cortadores' => ['required', 'array', 'min:1'],
            'cedulas_cortadores.*' => ['required', 'string', 'max:30'],
            'conductor_id' => [
                'required',
                'integer',
                Rule::exists('users', 'id')->where(fn ($query) => $query->where('role', User::ROLE_CONDUCTOR)),
            ],
            'tipo' => ['nullable', Rule::in(['malla', 'timbo'])],
            'numero_racimos' => ['required', 'integer', 'min:0'],
            'numero_timbos' => ['nullable', 'integer', 'min:0'],
            'peso' => ['required', 'numeric', 'min:0'],
            'placa' => ['nullable', 'string', 'max:50'],
            'fecha_hora_conductor' => ['required', 'date'],
        ]);

        // Un conductor solo puede sincronizar sus propios registros.
        if ((int) $data['conductor_id'] !== (int) $request->user()->id) {
            return response()->json([
                'ok' => false,
                'message' => 'Solo puede registrar datos de su propio usuario conductor.',
            ], 403);
        }

        return $this->upsertRegistro($data);
    }

    /**
     * Inserta o completa un registro usando batch_uuid como clave única.
     * Compartido por los registros de báscula (Etapa 3) y conductor (Etapa 2).
     */
    private function upsertRegistro(array $data): JsonResponse
    {
        // Tipo por defecto (malla) para registros antiguos o tarjetas
        // escritas antes del selector malla/timbos.
        $data['tipo'] = $data['tipo'] ?? 'malla';
        $data['numero_timbos'] = $data['numero_timbos'] ?? 0;

        $registro = RegistroCosecha::query()->firstOrNew([
            'batch_uuid' => $data['batch_uuid'],
        ]);

        // Si el registro ya está completo se considera duplicado y no se
        // modifican sus datos. Si existe como pendiente (Etapa 1 ya enviada
        // desde el supervisor), solo se completan los datos del conductor.
        $duplicado = $registro->exists && $registro->fecha_hora_conductor !== null;

        if (! $duplicado) {
            if ($registro->exists) {
                $registro->fill([
                    'conductor_id' => $data['conductor_id'],
                    'tipo' => $data['tipo'],
                    'numero_racimos' => $data['numero_racimos'],
                    'numero_timbos' => $data['numero_timbos'],
                    'peso' => $data['peso'],
                    'placa' => $data['placa'] ?? null,
                    'fecha_hora_conductor' => $data['fecha_hora_conductor'],
                ]);
            } else {
                $registro->fill($data);
            }

            $registro->save();

            // Actualizar la placa en el perfil del conductor si se proporcionó.
            if (! empty($data['placa'])) {
                $conductor = User::find($data['conductor_id']);

                if ($conductor && $conductor->isConductor()) {
                    $conductor->update(['placa' => $data['placa']]);
                }
            }
        }

        return response()->json([
            'ok' => true,
            'duplicado' => $duplicado,
            'registro' => $registro->load([
                'supervisor:id,name',
                'conductor:id,name',
            ]),
        ], $registro->wasRecentlyCreated ? 201 : 200);
    }

    /**
     * Aplica los filtros del panel administrativo.
     */
    private function filteredQuery(Request $request): Builder
    {
        return RegistroCosecha::query()
            ->when(
                $request->filled('fecha_desde'),
                fn (Builder $query) => $query->whereDate('fecha_hora_supervisor', '>=', $request->input('fecha_desde'))
            )
            ->when(
                $request->filled('fecha_hasta'),
                fn (Builder $query) => $query->whereDate('fecha_hora_supervisor', '<=', $request->input('fecha_hasta'))
            )
            ->when(
                $request->filled('numero_lote'),
                fn (Builder $query) => $query->where('numero_lote', 'like', '%'.$request->input('numero_lote').'%')
            )
            ->when(
                $request->filled('placa'),
                fn (Builder $query) => $query->where('placa', 'like', '%'.trim((string) $request->input('placa')).'%')
            )
            ->when(
                $request->filled('numero_cuadrilla'),
                fn (Builder $query) => $query->where('numero_cuadrilla', 'like', '%'.$request->input('numero_cuadrilla').'%')
            )
            ->when(
                $request->filled('supervisor_id'),
                fn (Builder $query) => $query->where('supervisor_id', $request->integer('supervisor_id'))
            )
            ->when(
                $request->filled('conductor_id'),
                fn (Builder $query) => $query->where('conductor_id', $request->integer('conductor_id'))
            )
            ->when(
                $request->input('estado') === 'pendiente',
                fn (Builder $query) => $query->whereNull('fecha_hora_conductor')
            )
            ->when(
                $request->input('estado') === 'completado',
                fn (Builder $query) => $query->whereNotNull('fecha_hora_conductor')
            );
    }
}
