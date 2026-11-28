<?php

use App\Http\Controllers\EstudioController;
use App\Http\Controllers\OpinionController;
use App\Http\Controllers\PdfViewerController;
use App\Http\Controllers\WebController;
use Illuminate\Routing\RouteGroup;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Route;

Route::get('/debug/config-clear', function () {
    Artisan::call('config:clear');
    Artisan::call('cache:clear');
    Artisan::call('route:clear');
    Artisan::call('view:clear');
    Artisan::call('optimize:clear');
    Artisan::call('route:list');

    return 'Config y cache limpiados';
})->name('debug.config-clear');

Route::get('/link-storage', function () {
    Artisan::call('storage:link');
    return 'Storage link created';
})->name('link.storage');

Route::domain('petrillilab.com.ar')->group(function () {
    Route::get('/', [WebController::class, 'index'])->name('web.inicio');
    Route::get('/nosotros', [WebController::class, 'nosotros'])->name('web.nosotros');
    Route::get('/instructivos', [WebController::class, 'instructivos'])->name('web.instructivos');
    Route::get('/actualidad', [WebController::class, 'actualidad'])->name('web.actualidad');
    Route::get('/contacto', [WebController::class, 'contacto'])->name('web.contacto');
    Route::get('/noticia/{id}', [WebController::class, 'noticia'])->name('web.noticia');
    Route::get('/turnos', [WebController::class, 'turnos'])->name('web.turnos');
    Route::post('/turnos/reservar', [WebController::class, 'reservarTurno'])->name('web.turnos.reservar');

    // Rutas públicas por token (sin autenticación)
    Route::get('/estudios/{token}/pdf', [webController::class, 'verPdfPublic'])->name('public.estudios.pdf');
});

Route::domain(config('app.opiniones_domain'))->name('opiniones.')->group(function () {
    Route::get('/', [OpinionController::class, 'index'])->name('index');
    Route::post('/enviar', [OpinionController::class, 'store'])
        ->middleware('throttle:5,1')
        ->name('store');
    Route::get('/gracias', [OpinionController::class, 'gracias'])->name('gracias');
});

Route::domain('pacientes.petrillilab.com.ar')->group(function () {
    Route::get('/', \App\Filament\Pacientes\Pages\Auth\Login::class)->name('filament.pacientes.auth.login');
    Route::get('/pacientes/estudios/{id}/pdf', [EstudioController::class, 'verPdf'])
    ->middleware('auth:paciente')
    ->name('pacientes.estudios.pdf');

    Route::get('/pacientes/visor-pdf/{id}', [PdfViewerController::class, 'show'])
    ->middleware('auth:paciente')
    ->name('pacientes.visor.pdf');
});

Route::get('/migrar-estudios', [EstudioController::class, 'migrar_estudios']);

Route::get('/estudios/{id}/pdf', [EstudioController::class, 'verPdf'])
    ->middleware('auth')
    ->name('estudios.pdf');

Route::get('/visor-pdf/{id}', [PdfViewerController::class, 'show'])
    ->middleware('auth')
    ->name('visor.pdf');
