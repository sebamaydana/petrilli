<?php

namespace App\Http\Controllers;

use App\Enums\EstadoOpinion;
use App\Http\Requests\StoreOpinionRequest;
use App\Models\Opinion;
use App\Models\OpinionCalificacion;
use App\Models\OpinionCriterio;
use App\Models\Sucursal;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class OpinionController extends Controller
{
    public function index(): View
    {
        return view('opiniones.index', [
            'sucursales' => Sucursal::activas()->get(['id', 'nombre', 'direccion', 'color']),
            'criterios' => OpinionCriterio::activos()->get(['id', 'nombre', 'descripcion']),
        ]);
    }

    public function store(StoreOpinionRequest $request): JsonResponse|RedirectResponse
    {
        DB::transaction(function () use ($request) {
            $calificaciones = $request->validated('calificaciones');

            $criterios = OpinionCriterio::activos()
                ->whereIn('id', array_keys($calificaciones))
                ->get()
                ->keyBy('id');

            $opinion = Opinion::create([
                'sucursal_id' => $request->integer('sucursal_id'),
                'satisfaccion' => $request->integer('satisfaccion'),
                'nombre' => $request->input('nombre'),
                'apellido' => $request->input('apellido'),
                'telefono' => $request->input('telefono'),
                'correo' => $request->input('correo'),
                'resena' => $request->input('resena'),
                'estado' => EstadoOpinion::Nueva,
            ]);

            $opinion->ip = $request->ip();
            $opinion->user_agent = mb_substr((string) $request->userAgent(), 0, 255);
            $opinion->save();

            foreach ($calificaciones as $criterioId => $puntaje) {
                $criterio = $criterios->get((int) $criterioId);

                OpinionCalificacion::create([
                    'opinion_id' => $opinion->id,
                    'opinion_criterio_id' => $criterio->id,
                    'criterio_nombre' => $criterio->nombre,
                    'puntaje' => (int) $puntaje,
                ]);
            }
        });

        $request->session()->put('opinion_enviada', true);

        if ($request->expectsJson()) {
            return response()->json([
                'ok' => true,
                'redirect' => route('opiniones.gracias'),
            ]);
        }

        return redirect()->route('opiniones.gracias');
    }

    public function gracias(): View|RedirectResponse
    {
        if (! session('opinion_enviada')) {
            return redirect()->route('opiniones.index');
        }

        return view('opiniones.gracias');
    }
}
