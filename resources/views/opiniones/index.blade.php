@extends('opiniones.layout')

@section('contenido')
    @if ($sucursales->isEmpty() || $criterios->isEmpty())
        <article class="card">
            <img class="logo" src="{{ asset('images/logo.png') }}" alt="Petrilli Laboratorio">
            <p class="no-disponible" role="status">La encuesta no está disponible en este momento.</p>
        </article>
    @else
        @php
            $encuesta = [
                'sucursales' => $sucursales->map(fn ($sucursal) => [
                    'id' => $sucursal->id,
                    'nombre' => $sucursal->nombre,
                    'direccion' => $sucursal->direccion,
                    'color' => $sucursal->color,
                ])->values(),
                'criterios' => $criterios->map(fn ($criterio) => [
                    'id' => $criterio->id,
                    'nombre' => $criterio->nombre,
                    'descripcion' => $criterio->descripcion,
                ])->values(),
                'urlEnviar' => route('opiniones.store'),
            ];
        @endphp

        <div
            class="envoltorio wizard"
            x-data="encuesta({!! \Illuminate\Support\Js::from($encuesta) !!})"
            x-cloak
            :class="{ listo: listo, adelante: direccion > 0, atras: direccion < 0 }"
        >
            <nav class="progreso" aria-label="Progreso">
                <ol class="pasos-nav">
                    <template x-for="(etiqueta, indice) in etiquetas" :key="etiqueta">
                        <li
                            :class="{ actual: paso === indice + 1, hecho: paso > indice + 1 }"
                            :aria-current="paso === indice + 1 ? 'step' : null"
                        >
                            <span x-text="etiqueta"></span>
                        </li>
                    </template>
                </ol>
                <div
                    class="barra"
                    role="progressbar"
                    aria-valuemin="1"
                    aria-valuemax="4"
                    :aria-valuenow="paso"
                    :aria-valuetext="etiquetas[paso - 1]"
                >
                    <span class="relleno" :style="'width: ' + (paso * 25) + '%'"></span>
                </div>
            </nav>

            <article class="card">
                <img class="logo" src="{{ asset('images/logo.png') }}" alt="Petrilli Laboratorio">

                <div class="pasos">
                    <section
                        class="paso"
                        x-show="paso === 1"
                        x-transition:enter="paso-tx"
                        x-transition:enter-start="paso-desde"
                        x-transition:enter-end="paso-hacia"
                        x-transition:leave="paso-tx"
                        x-transition:leave-start="paso-hacia"
                        x-transition:leave-end="paso-sale"
                    >
                        <h1>¿En qué sucursal te atendimos?</h1>
                        <div class="sucursales" role="radiogroup" aria-label="Sucursal" @keydown="teclaGrupo($event)">
                            <template x-for="sucursal in sucursales" :key="sucursal.id">
                                <button
                                    type="button"
                                    class="sucursal"
                                    :class="{ elegida: sucursalId === sucursal.id }"
                                    :style="estiloSucursal(sucursal.color)"
                                    :aria-pressed="sucursalId === sucursal.id"
                                    @click="elegirSucursal(sucursal.id)"
                                >
                                    <span class="sucursal-texto">
                                        <span class="sucursal-nombre" x-text="sucursal.nombre"></span>
                                        <span class="sucursal-direccion" x-show="sucursal.direccion" x-text="sucursal.direccion"></span>
                                    </span>
                                    <span class="tilde-hueco" aria-hidden="true">
                                    <svg class="tilde" viewBox="0 0 24 24" x-show="sucursalId === sucursal.id" x-cloak>
                                        <path d="M5 12.5 9.2 17 19 7" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"/>
                                    </svg>
                                    </span>
                                </button>
                            </template>
                        </div>
                        <p class="error" role="alert" x-show="errorDe('sucursal_id')" x-text="errorDe('sucursal_id')"></p>
                    </section>

                    <section
                        class="paso"
                        x-show="paso === 2"
                        x-transition:enter="paso-tx"
                        x-transition:enter-start="paso-desde"
                        x-transition:enter-end="paso-hacia"
                        x-transition:leave="paso-tx"
                        x-transition:leave-start="paso-hacia"
                        x-transition:leave-end="paso-sale"
                    >
                        <h1>¿Cómo fue tu experiencia?</h1>
                        <div class="caritas" role="radiogroup" aria-label="¿Cómo fue tu experiencia?" @keydown="teclaGrupo($event)">
                            <template x-for="cara in caritas" :key="cara.valor">
                                <button
                                    type="button"
                                    class="carita"
                                    :class="[cara.clase, { elegida: satisfaccion === cara.valor }]"
                                    :aria-pressed="satisfaccion === cara.valor"
                                    @click="elegirSatisfaccion(cara.valor)"
                                >
                                    <svg viewBox="0 0 64 64" aria-hidden="true">
                                        <circle class="fondo" cx="32" cy="32" r="28"></circle>
                                        <circle class="contorno" cx="32" cy="32" r="28"></circle>
                                        <circle class="ojo" cx="23" cy="26" r="3"></circle>
                                        <circle class="ojo" cx="41" cy="26" r="3"></circle>
                                        <path class="boca" :d="cara.boca"></path>
                                    </svg>
                                    <span x-text="cara.etiqueta"></span>
                                </button>
                            </template>
                        </div>
                        <p class="error" role="alert" x-show="errorDe('satisfaccion')" x-text="errorDe('satisfaccion')"></p>
                        <div class="acciones">
                            <button type="button" class="btn fantasma" @click="volver">Volver</button>
                        </div>
                    </section>

                    <section
                        class="paso"
                        x-show="paso === 3"
                        x-transition:enter="paso-tx"
                        x-transition:enter-start="paso-desde"
                        x-transition:enter-end="paso-hacia"
                        x-transition:leave="paso-tx"
                        x-transition:leave-start="paso-hacia"
                        x-transition:leave-end="paso-sale"
                    >
                        <h1>Calificá los siguientes aspectos</h1>
                        <p class="aviso" role="alert" x-show="errorDe('calificaciones')" x-cloak>
                            <span x-text="errorDe('calificaciones')"></span>
                        </p>
                        <div class="criterios">
                            <template x-for="criterio in criterios" :key="criterio.id">
                                <div class="criterio" :class="{ falta: faltaCriterio(criterio.id) }">
                                    <p class="criterio-nombre" x-text="criterio.nombre"></p>
                                    <p class="criterio-desc" x-show="criterio.descripcion" x-text="criterio.descripcion"></p>
                                    <div class="estrellas" role="radiogroup" :aria-label="criterio.nombre" @keydown="teclaGrupo($event)">
                                        <template x-for="n in [1, 2, 3, 4, 5]" :key="criterio.id + '-' + n">
                                            <button
                                                type="button"
                                                class="estrella"
                                                :class="{ activa: estrellaActiva(criterio.id, n), pulso: pulso === criterio.id + '-' + n }"
                                                :aria-pressed="puntaje(criterio.id) === n"
                                                :aria-label="n + ' de 5, ' + leyendas[n]"
                                                @mouseenter="entrarEstrella(criterio.id, n)"
                                                @mouseleave="salirEstrella(criterio.id)"
                                                @click="calificar(criterio.id, n)"
                                            >
                                                <svg viewBox="0 0 24 24" aria-hidden="true">
                                                    <path d="M12 17.27 18.18 21l-1.64-7.03L22 9.24l-7.19-.61L12 2 9.19 8.63 2 9.24l5.46 4.73L5.82 21z"/>
                                                </svg>
                                            </button>
                                        </template>
                                    </div>
                                    <p class="leyenda" :class="{ vacia: leyendaDe(criterio.id) === '' }" x-text="leyendaDe(criterio.id) || 'Elegí de 1 a 5'"></p>
                                    <p class="error" role="alert" x-show="errorDe('calificaciones.' + criterio.id)" x-text="errorDe('calificaciones.' + criterio.id)"></p>
                                </div>
                            </template>
                        </div>
                        <div class="acciones">
                            <button
                                type="button"
                                class="btn primario"
                                :class="{ apagado: !todosCalificados() }"
                                :aria-disabled="!todosCalificados()"
                                @click="continuarCalificacion"
                            >Continuar</button>
                            <button type="button" class="btn fantasma" @click="volver">Volver</button>
                        </div>
                    </section>

                    <section
                        class="paso"
                        x-show="paso === 4"
                        x-transition:enter="paso-tx"
                        x-transition:enter-start="paso-desde"
                        x-transition:enter-end="paso-hacia"
                        x-transition:leave="paso-tx"
                        x-transition:leave-start="paso-hacia"
                        x-transition:leave-end="paso-sale"
                    >
                        <h1>Tus datos</h1>
                        <p class="subtitulo">Si querés, dejanos tus datos y tu comentario. Es opcional.</p>

                        <div class="aviso" role="alert" x-show="errorRed" x-cloak>
                            <p x-text="textoRed()"></p>
                            <div class="acciones">
                                <button type="button" class="btn secundario" @click="reintentar" x-text="sesionVencida ? 'Recargar' : 'Reintentar'"></button>
                            </div>
                        </div>
                        <p class="aviso" role="alert" x-show="errorDe('website') || errorDe('ts')" x-cloak>
                            <span x-text="errorDe('website') || errorDe('ts')"></span>
                        </p>

                        <div class="fila-doble">
                            <div class="campo" :class="{ invalido: errorDe('nombre') }">
                                <input id="nombre" type="text" name="nombre" placeholder=" " maxlength="100" autocomplete="given-name" x-model="nombre" @input="limpiar('nombre')" :aria-invalid="errorDe('nombre') ? 'true' : 'false'">
                                <label for="nombre">Nombre</label>
                                <p class="error" role="alert" x-show="errorDe('nombre')" x-text="errorDe('nombre')"></p>
                            </div>
                            <div class="campo" :class="{ invalido: errorDe('apellido') }">
                                <input id="apellido" type="text" name="apellido" placeholder=" " maxlength="100" autocomplete="family-name" x-model="apellido" @input="limpiar('apellido')" :aria-invalid="errorDe('apellido') ? 'true' : 'false'">
                                <label for="apellido">Apellido</label>
                                <p class="error" role="alert" x-show="errorDe('apellido')" x-text="errorDe('apellido')"></p>
                            </div>
                        </div>
                        <div class="campo" :class="{ invalido: errorDe('telefono') }">
                            <input id="telefono" type="tel" name="telefono" placeholder=" " maxlength="50" autocomplete="tel" inputmode="tel" x-model="telefono" @input="limpiar('telefono')" :aria-invalid="errorDe('telefono') ? 'true' : 'false'">
                            <label for="telefono">Teléfono</label>
                            <p class="error" role="alert" x-show="errorDe('telefono')" x-text="errorDe('telefono')"></p>
                        </div>
                        <div class="campo" :class="{ invalido: errorDe('correo') }">
                            <input id="correo" type="email" name="correo" placeholder=" " maxlength="150" autocomplete="email" x-model="correo" @input="limpiar('correo')" :aria-invalid="errorDe('correo') ? 'true' : 'false'">
                            <label for="correo">Correo</label>
                            <p class="error" role="alert" x-show="errorDe('correo')" x-text="errorDe('correo')"></p>
                        </div>
                        <div class="campo" :class="{ invalido: errorDe('resena') }">
                            <textarea id="resena" name="resena" placeholder=" " maxlength="2000" rows="4" x-model="resena" @input="limpiar('resena')" aria-describedby="resena-contador" :aria-invalid="errorDe('resena') ? 'true' : 'false'"></textarea>
                            <label for="resena">Contanos tu experiencia</label>
                            <p class="error" role="alert" x-show="errorDe('resena')" x-text="errorDe('resena')"></p>
                            <span class="contador" id="resena-contador" x-text="resena.length + ' / 2000'"></span>
                        </div>

                        <div class="honeypot" aria-hidden="true">
                            <label for="website">Sitio web</label>
                            <input id="website" type="text" name="website" tabindex="-1" autocomplete="off" x-model="website">
                        </div>
                        <input type="hidden" name="ts" x-model.number="ts">

                        <div class="acciones">
                            <button type="button" class="btn primario" @click="enviar" :disabled="enviando" :aria-busy="enviando">
                                <span class="spinner" x-show="enviando" x-cloak aria-hidden="true"></span>
                                <span x-text="enviando ? 'Enviando…' : 'Enviar opinión'"></span>
                            </button>
                            <button type="button" class="btn fantasma" @click="volver" :disabled="enviando">Volver</button>
                        </div>
                    </section>
                </div>
            </article>
        </div>
    @endif
@endsection

@push('scripts')
<script>
    document.addEventListener('alpine:init', () => {
        Alpine.data('encuesta', (config) => ({
            paso: 1,
            direccion: 1,
            listo: false,
            sucursalId: null,
            satisfaccion: null,
            calificaciones: {},
            hoverEstrella: {},
            nombre: '',
            apellido: '',
            telefono: '',
            correo: '',
            resena: '',
            website: '',
            ts: Math.floor(Date.now() / 1000),
            enviando: false,
            errorRed: false,
            sesionVencida: false,
            errores: {},
            intentoContinuar: false,
            pulso: null,
            timerAvance: null,
            timerPulso: null,
            sucursales: config.sucursales,
            criterios: config.criterios,
            urlEnviar: config.urlEnviar,
            etiquetas: ['Sucursal', 'Experiencia', 'Calificación', 'Tus datos'],
            leyendas: {
                1: 'Muy malo',
                2: 'Malo',
                3: 'Regular',
                4: 'Bueno',
                5: 'Excelente',
            },
            caritas: [
                { valor: 1, etiqueta: 'Negativa', clase: 'negativa', boca: 'M20 45c2.4-5 6.8-7.5 12-7.5s9.6 2.5 12 7.5' },
                { valor: 2, etiqueta: 'Regular', clase: 'regular', boca: 'M20 42h24' },
                { valor: 3, etiqueta: 'Excelente', clase: 'excelente', boca: 'M20 38c2.4 5 6.8 7.5 12 7.5s9.6-2.5 12-7.5' },
            ],

            init() {
                this.$watch('paso', () => {
                    this.$nextTick(() => {
                        const reducir = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
                        this.$root.scrollIntoView({
                            behavior: reducir ? 'auto' : 'smooth',
                            block: 'start',
                        });
                    });
                });

                this.$nextTick(() => {
                    requestAnimationFrame(() => {
                        this.listo = true;
                    });
                });
            },

            colorValido(color) {
                return /^#([0-9a-fA-F]{3}|[0-9a-fA-F]{6})$/.test(color || '');
            },

            estiloSucursal(color) {
                return this.colorValido(color) ? { borderLeftColor: color } : {};
            },

            irA(destino) {
                if (destino === this.paso) {
                    return;
                }

                this.direccion = destino > this.paso ? 1 : -1;
                this.paso = destino;
            },

            volver() {
                if (this.paso > 1 && !this.enviando) {
                    this.irA(this.paso - 1);
                }
            },

            elegirSucursal(id) {
                this.sucursalId = id;
                this.limpiar('sucursal_id');
                clearTimeout(this.timerAvance);
                this.timerAvance = setTimeout(() => {
                    if (this.paso === 1) {
                        this.irA(2);
                    }
                }, 300);
            },

            elegirSatisfaccion(valor) {
                this.satisfaccion = valor;
                this.limpiar('satisfaccion');
                clearTimeout(this.timerAvance);
                this.timerAvance = setTimeout(() => {
                    if (this.paso === 2) {
                        this.irA(3);
                    }
                }, 300);
            },

            puntaje(id) {
                return Number(this.calificaciones[id] || 0);
            },

            estrellaActiva(id, n) {
                const hover = this.hoverEstrella[id];
                const base = hover || this.puntaje(id);

                return n <= base;
            },

            entrarEstrella(id, n) {
                if (!window.matchMedia('(hover: hover)').matches) {
                    return;
                }

                this.hoverEstrella = { ...this.hoverEstrella, [id]: n };
            },

            salirEstrella(id) {
                if (!this.hoverEstrella[id]) {
                    return;
                }

                const copia = { ...this.hoverEstrella };
                delete copia[id];
                this.hoverEstrella = copia;
            },

            calificar(id, n) {
                this.calificaciones = { ...this.calificaciones, [id]: n };
                this.intentoContinuar = false;
                this.limpiar('calificaciones.' + id);
                this.limpiar('calificaciones');
                this.pulso = id + '-' + n;
                clearTimeout(this.timerPulso);
                this.timerPulso = setTimeout(() => {
                    this.pulso = null;
                }, 350);
            },

            leyendaDe(id) {
                const hover = this.hoverEstrella[id];
                const valor = hover || this.puntaje(id);

                return this.leyendas[valor] || '';
            },

            todosCalificados() {
                return this.criterios.every((criterio) => {
                    const valor = this.puntaje(criterio.id);

                    return valor >= 1 && valor <= 5;
                });
            },

            faltaCriterio(id) {
                const tiene = this.puntaje(id) >= 1;

                return (this.intentoContinuar && !tiene) || (!tiene && this.errorDe('calificaciones.' + id) !== '');
            },

            continuarCalificacion() {
                if (!this.todosCalificados()) {
                    this.intentoContinuar = true;
                    return;
                }

                this.intentoContinuar = false;
                this.irA(4);
            },

            teclaGrupo(evento) {
                const deltas = { ArrowRight: 1, ArrowDown: 1, ArrowLeft: -1, ArrowUp: -1 };
                const delta = deltas[evento.key];

                if (!delta) {
                    return;
                }

                const botones = [...evento.currentTarget.querySelectorAll('button')];
                const actual = botones.indexOf(document.activeElement);

                if (actual === -1) {
                    return;
                }

                evento.preventDefault();
                const siguiente = (actual + delta + botones.length) % botones.length;
                botones[siguiente].focus();
                botones[siguiente].click();
            },

            errorDe(campo) {
                const error = this.errores[campo];

                if (!error) {
                    return '';
                }

                return Array.isArray(error) ? error[0] : String(error);
            },

            limpiar(campo) {
                if (!this.errores[campo]) {
                    return;
                }

                const copia = { ...this.errores };
                delete copia[campo];
                this.errores = copia;
            },

            pasoDe(clave) {
                if (clave === 'sucursal_id') {
                    return 1;
                }

                if (clave === 'satisfaccion') {
                    return 2;
                }

                if (clave === 'calificaciones' || clave.startsWith('calificaciones.')) {
                    return 3;
                }

                return 4;
            },

            aplicarErrores(errores) {
                this.errores = errores;
                const claves = Object.keys(errores);

                if (claves.length === 0) {
                    this.errorRed = true;
                    return;
                }

                if (claves.some((clave) => clave === 'calificaciones' || clave.startsWith('calificaciones.'))) {
                    this.intentoContinuar = true;
                }

                this.irA(Math.min(...claves.map((clave) => this.pasoDe(clave))));
            },

            textoRed() {
                if (this.sesionVencida) {
                    return 'La sesión venció. Recargá la página para enviar tu opinión.';
                }

                return 'No pudimos enviar tu opinión. Revisá tu conexión e intentá de nuevo.';
            },

            reintentar() {
                if (this.sesionVencida) {
                    window.location.reload();
                    return;
                }

                this.enviar();
            },

            cuerpo() {
                const vacio = (valor) => {
                    const texto = String(valor || '').trim();

                    return texto === '' ? null : texto;
                };

                const calificaciones = {};

                this.criterios.forEach((criterio) => {
                    calificaciones[criterio.id] = this.calificaciones[criterio.id] ?? null;
                });

                return {
                    sucursal_id: this.sucursalId,
                    satisfaccion: this.satisfaccion,
                    calificaciones,
                    nombre: vacio(this.nombre),
                    apellido: vacio(this.apellido),
                    telefono: vacio(this.telefono),
                    correo: vacio(this.correo),
                    resena: vacio(this.resena),
                    website: this.website,
                    ts: this.ts,
                };
            },

            async enviar() {
                if (this.enviando) {
                    return;
                }

                this.errorRed = false;
                this.sesionVencida = false;

                if (!this.sucursalId) {
                    this.irA(1);
                    return;
                }

                if (!this.satisfaccion) {
                    this.irA(2);
                    return;
                }

                if (!this.todosCalificados()) {
                    this.intentoContinuar = true;
                    this.irA(3);
                    return;
                }

                this.enviando = true;
                let redirigiendo = false;

                try {
                    const token = document.querySelector('meta[name="csrf-token"]')?.content || '';
                    const respuesta = await fetch(this.urlEnviar, {
                        method: 'POST',
                        credentials: 'same-origin',
                        headers: {
                            'Content-Type': 'application/json',
                            'Accept': 'application/json',
                            'X-CSRF-TOKEN': token,
                            'X-Requested-With': 'XMLHttpRequest',
                        },
                        body: JSON.stringify(this.cuerpo()),
                    });

                    let data = null;

                    try {
                        data = await respuesta.json();
                    } catch (errorJson) {
                        data = null;
                    }

                    if (respuesta.status === 422 && data && data.errors) {
                        this.aplicarErrores(data.errors);
                        return;
                    }

                    if (respuesta.status === 419) {
                        this.sesionVencida = true;
                        this.errorRed = true;
                        return;
                    }

                    if (!respuesta.ok || !data || !data.redirect) {
                        this.errorRed = true;
                        return;
                    }

                    redirigiendo = true;
                    window.location.assign(data.redirect);
                } catch (error) {
                    this.errorRed = true;
                } finally {
                    if (!redirigiendo) {
                        this.enviando = false;
                    }
                }
            },
        }));
    });
</script>
@endpush
