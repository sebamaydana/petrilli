@extends('opiniones.layout')

@section('contenido')
    <article class="card gracias">
        <img class="logo" src="{{ asset('images/logo.png') }}" alt="Petrilli Laboratorio">
        <div class="check-wrap">
            <svg class="check" viewBox="0 0 72 72" role="img" aria-label="Opinión enviada">
                <circle class="check-circulo" cx="36" cy="36" r="32"></circle>
                <path class="check-tilde" d="M22 38.5 31.5 48 51 26"></path>
            </svg>
        </div>
        <h1>¡Gracias por ayudarnos a mejorar!</h1>
        <p class="subtitulo">Comprometidos con la excelencia y calidad.</p>
        <div class="acciones">
            <a class="btn secundario" href="https://petrillilab.com.ar">Ir a petrillilab.com.ar</a>
            <a class="btn primario" href="{{ route('opiniones.index') }}">Dejar otra opinión</a>
        </div>
    </article>
@endsection
