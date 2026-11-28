# Módulo "Opiniones": prompts para Cursor

Subdominio: **opiniones.petrillilab.com.ar**
Stack detectado: Laravel 11, PHP 8.2, Filament 4 (panel `admin` en `sistema.petrillilab.com.ar`), maatwebsite/excel 3.1, modelo `Sucursal` existente (soft delete, `activo`, `orden`, scope `activas()`).

Decisiones tomadas:
- Obligatorios: **sucursal + carita + todas las estrellas**. Nombre, apellido, teléfono, correo y reseña son opcionales.
- Sin QR: el paciente siempre elige la sucursal en el paso 1.
- El mismo flujo para las tres caritas.
- En el admin: listado + **exportar a Excel** + **widget de estadísticas** + **estado de gestión con nota interna**.

Ejecutá los prompts **en orden**, uno por vez, y revisá/probá cada uno antes de pasar al siguiente (Agent mode de Cursor).

---

## Prompt 0: Contexto (pegalo primero o guardalo como regla del proyecto en `.cursor/rules/opiniones.mdc`)

```
Contexto del proyecto (no generes código todavía, solo tenelo en cuenta para los próximos pedidos):

- Laravel 11 + PHP 8.2 + Filament 4. El panel admin está en app/Providers/Filament/AdminPanelProvider.php (dominio sistema.petrillilab.com.ar).
- Los Resources de Filament siguen esta estructura: app/Filament/Resources/<Plural>/<Nombre>Resource.php, con subcarpetas Pages/, Schemas/<Nombre>Form.php y Tables/<Plural>Table.php. Usá como referencia app/Filament/Resources/Sucursales y app/Filament/Resources/Noticias (este último usa TrashedFilter y navigationGroup 'Web').
- El modelo App\Models\Sucursal ya existe (tabla sucursales, SoftDeletes, campos nombre, direccion, telefono, correo, color, activo, orden; scope activas()).
- Las rutas por subdominio están en routes/web.php con Route::domain(...). La web pública usa la vista resources/views/web/layout/plantilla.blade.php, con Poppins/Roboto y el logo en public/images/logo.png (se referencia con asset('images/logo.png')).
- Colores de marca: primario #3368c6, azul secundario #1e76bd, turquesa #00aaa6, verde #89b222, naranja #e48a00, texto #444.
- Todo el código, nombres de tablas/columnas, labels y mensajes van en español, igual que el resto del proyecto.
- No modifiques funcionalidades existentes (turnos, estudios, pacientes, etc.) salvo que te lo pida explícitamente.
```

---

## Prompt 1: Base de datos y modelos

```
Creá la base de datos y los modelos del módulo "Opiniones".

1) Migración `opinion_criterios` (ítems a calificar con estrellas, administrables):
   - id, nombre (string 150), descripcion (string nullable), activo (boolean default true),
     orden (unsignedInteger default 0, index), timestamps, softDeletes.

2) Migración `opiniones`:
   - id
   - sucursal_id: foreignId a sucursales, restrictOnDelete
   - satisfaccion: unsignedTinyInteger (1 = negativa, 2 = regular, 3 = positiva), index
   - nombre, apellido: string 100 nullable
   - telefono: string 50 nullable
   - correo: string 150 nullable
   - resena: text nullable
   - estado: string 20 default 'nueva' (valores: nueva, leida, gestionada), index
   - nota_interna: text nullable
   - gestionada_por: foreignId nullable a users, nullOnDelete
   - gestionada_at: timestamp nullable
   - ip: string 45 nullable, user_agent: string 255 nullable
   - timestamps, softDeletes
   - índice compuesto (sucursal_id, created_at)

3) Migración `opinion_calificaciones`:
   - id
   - opinion_id: foreignId a opiniones, cascadeOnDelete
   - opinion_criterio_id: foreignId a opinion_criterios, restrictOnDelete
   - criterio_nombre: string 150 (copia del nombre al momento de responder, para que el histórico
     no cambie si después se renombra el criterio)
   - puntaje: unsignedTinyInteger (1 a 5)
   - timestamps
   - unique(opinion_id, opinion_criterio_id)

4) Enum PHP `App\Enums\Satisfaccion` (int backed: Negativa=1, Regular=2, Positiva=3) que implemente
   las interfaces HasLabel, HasColor y HasIcon de Filament:
   labels "Negativa", "Regular", "Positiva"; colores danger, warning, success;
   iconos heroicons de cara triste / neutra / feliz (si no existen en Heroicon usá
   face-frown / face-smile y uno neutro razonable).
   Enum `App\Enums\EstadoOpinion` (string backed: nueva, leida, gestionada) con HasLabel y HasColor
   (info, gray, success).

5) Modelos:
   - `OpinionCriterio` (tabla opinion_criterios): SoftDeletes, fillable, casts activo boolean y orden integer,
     scope `activos()` (activo = true, orderBy orden y luego nombre), hasMany calificaciones.
   - `Opinion` (tabla opiniones): SoftDeletes, casts satisfaccion => Satisfaccion, estado => EstadoOpinion,
     gestionada_at => datetime. Relaciones belongsTo sucursal (withTrashed), hasMany calificaciones,
     belongsTo gestor (User, gestionada_por). Accessors `nombre_completo` y `promedio_estrellas`
     (promedio de puntaje de sus calificaciones, redondeado a 1 decimal). Ocultar ip y user_agent en toArray.
   - `OpinionCalificacion` (tabla opinion_calificaciones): belongsTo opinion y criterio (withTrashed).
   - En `Sucursal` agregá la relación hasMany opiniones.

6) Seeder `OpinionCriterioSeeder` con estos criterios, en este orden (orden 1..4):
   "Servicio telefónico", "Atención administrativa", "Atención profesional", "Limpieza de instalaciones".
   Que sea idempotente (firstOrCreate por nombre) y registralo en DatabaseSeeder.

Usá el prefijo de fecha actual para las migraciones. No corras las migraciones; decime qué comandos ejecutar.
```

---

## Prompt 2: ABM de criterios en Filament (soft delete + orden)

```
Creá el Resource de Filament 4 para administrar los criterios de la encuesta, siguiendo la misma
estructura de carpetas que app/Filament/Resources/Noticias.

- app/Filament/Resources/OpinionCriterios/OpinionCriterioResource.php
  - model OpinionCriterio, navigationGroup 'Opiniones', navigationLabel 'Ítems a calificar',
    modelLabel 'ítem', pluralModelLabel 'ítems a calificar', icono Heroicon::OutlinedStar, navigationSort 2.
  - getEloquentQuery() sin el SoftDeletingScope para que TrashedFilter funcione.
- Form: nombre (requerido, máx 150, único entre los no eliminados), descripcion (opcional, ayuda:
  "Texto opcional que ve el paciente debajo del ítem"), activo (Toggle, default true).
  El campo orden NO va en el form: se maneja arrastrando en la tabla.
- Tabla:
  - ->reorderable('orden') y ->defaultSort('orden'), con un texto de ayuda o tooltip que indique que se puede arrastrar.
  - Columnas: nombre (searchable), descripcion (limit 60), activo (ToggleColumn), cantidad de calificaciones (counts).
  - Filtros: TrashedFilter, TernaryFilter activo.
  - Acciones de registro: EditAction, DeleteAction, RestoreAction, ForceDeleteAction.
    ForceDelete solo debe estar visible/permitido si el criterio no tiene calificaciones
    (si tiene, mostrar notificación de error y cancelar, igual que SucursalResource::impedirBorrado).
  - Bulk: DeleteBulkAction, RestoreBulkAction.
- Al crear un criterio nuevo, asignale automáticamente orden = max(orden) + 1.
- Pages: List, Create, Edit (después de crear/editar redirigir al listado).

Probá que en el listado se pueda arrastrar para reordenar y que un criterio eliminado deje de
aparecer en la encuesta pero siga apareciendo en las opiniones viejas.
```

---

## Prompt 3: Subdominio, rutas, controlador y guardado

```
Implementá el backend público del subdominio opiniones.petrillilab.com.ar.

1) Configuración del dominio: agregá en config/app.php la clave
   'opiniones_domain' => env('OPINIONES_DOMAIN', 'opiniones.petrillilab.com.ar')
   y documentá OPINIONES_DOMAIN en .env.example (en local usaré opiniones.petrillilab.local).

2) En routes/web.php agregá un grupo nuevo, sin tocar los grupos existentes:
   Route::domain(config('app.opiniones_domain'))->name('opiniones.')->group(...)
   - GET  /          -> OpinionController@index   (name: opiniones.index)
   - POST /enviar    -> OpinionController@store   (name: opiniones.store), con middleware throttle:5,1
   - GET  /gracias   -> OpinionController@gracias (name: opiniones.gracias)

3) App\Http\Controllers\OpinionController:
   - index(): pasa a la vista las sucursales activas (Sucursal::activas()->get(['id','nombre','direccion','color']))
     y los criterios activos (OpinionCriterio::activos()->get(['id','nombre','descripcion'])).
   - store(StoreOpinionRequest $request): dentro de una DB::transaction crea la Opinion
     (estado 'nueva', ip y user_agent del request) y una OpinionCalificacion por criterio, copiando
     criterio_nombre. Responde JSON { ok: true, redirect: route('opiniones.gracias') } si el request
     espera JSON; si no, redirect a gracias. Guardá en sesión un flag 'opinion_enviada'.
   - gracias(): si no está el flag en sesión, redirigí a index (que no se pueda entrar directo).

4) App\Http\Requests\StoreOpinionRequest con mensajes en español:
   - sucursal_id: required, exists en sucursales donde activo = 1 y deleted_at null
   - satisfaccion: required, in:1,2,3
   - calificaciones: required, array
   - calificaciones.*: required, integer, between:1,5
   - Validación extra (withValidator / after): las claves de calificaciones deben coincidir EXACTAMENTE
     con los ids de los criterios activos (ni faltar ni sobrar). Mensaje: "Por favor calificá todos los ítems."
   - nombre, apellido: nullable, string, max:100
   - telefono: nullable, string, max:50, regex de solo números, espacios, +, - y paréntesis
   - correo: nullable, email, max:150
   - resena: nullable, string, max:2000
   - Antispam: campo honeypot "website" que debe venir vacío (prohibited / size:0) y campo "ts" con el
     timestamp de carga del form: rechazar si se envía en menos de 3 segundos.

5) Agregá un test Feature (tests/Feature/OpinionTest.php) que cubra: envío válido guarda opinión y
   calificaciones; falta un criterio -> 422; sucursal inactiva -> 422; honeypot lleno -> 422;
   /gracias sin envío previo redirige. Para los tests, forzá el dominio con config(['app.opiniones_domain' => 'opiniones.test'])
   y pedí las URLs con http://opiniones.test/.
```

---

## Prompt 4: Diseño de la página pública (el wizard)

```
Creá la vista pública de la encuesta: resources/views/opiniones/index.blade.php y
resources/views/opiniones/gracias.blade.php, con un layout propio resources/views/opiniones/layout.blade.php
(NO uses web.layout.plantilla, que tiene el header y footer del sitio completo: esta página tiene que ser
liviana, enfocada y pensada sobre todo para el celular).

Tecnología: Blade + Alpine.js 3 por CDN (versión fija, con defer) + un CSS propio en public/css/opiniones.css.
No depender de Vite ni de Bootstrap. Fuentes Poppins (títulos) y Roboto (texto) de Google Fonts, como la web.

Paleta (variables CSS en :root): --primario #3368c6, --primario-oscuro #1e4f9e, --secundario #1e76bd,
--turquesa #00aaa6, --verde #89b222, --naranja #e48a00, --rojo #dc5512, --texto #444, fondo #f4f7fc.

Estructura y UX:
- Fondo con un degradé suave azul-turquesa (muy sutil) y formas circulares difuminadas decorativas.
- Card central blanca (max-width ~560px, border-radius 24px, sombra suave), con el logo
  asset('images/logo.png') arriba, centrado.
- Barra de progreso arriba de la card con 4 pasos: Sucursal · Experiencia · Calificación · Tus datos.
  Animada, color primario.
- Transiciones entre pasos (fade + slide horizontal) con x-transition. Botón "Volver" en cada paso
  menos el primero. Al cambiar de paso, scroll al inicio de la card.

Paso 1 – Sucursal: título "¿En qué sucursal te atendimos?". Las sucursales como tarjetas grandes
  tocables (no un select), con el nombre en negrita y la dirección debajo, y un borde izquierdo con el
  color de la sucursal (si tiene). Al tocar una, se marca con un check y avanza solo después de ~300ms.

Paso 2 – Experiencia: título "¿Cómo fue tu experiencia?". Tres caritas grandes en fila
  (Negativa / Regular / Excelente) hechas con SVG inline propio (círculo + ojos + boca), coloreadas
  rojo #dc5512, naranja #e48a00 y verde #89b222. Por defecto en gris claro/desaturadas; en hover se
  agrandan un poco; la elegida se colorea, escala 1.15 y hace un pequeño "rebote". Texto debajo de cada una.
  Avanza solo al elegir.

Paso 3 – Calificación: título "Calificá los siguientes aspectos". Por cada criterio (vienen de la BD,
  en orden), una fila con el nombre, la descripción si existe y 5 estrellas SVG. Estrellas grandes
  (mín. 40px de área táctil), hover que ilumina hasta la estrella apuntada (en desktop), color dorado
  #f5b301, animación al seleccionar. Debajo de las estrellas un texto que cambie según el valor:
  1 Muy malo, 2 Malo, 3 Regular, 4 Bueno, 5 Excelente. Botón "Continuar" deshabilitado hasta que estén
  todos calificados; si se intenta continuar, resaltar en rojo los que faltan.

Paso 4 – Tus datos (opcionales): subtítulo "Si querés, dejanos tus datos y tu comentario. Es opcional."
  Inputs con label flotante: Nombre, Apellido (en 2 columnas en desktop), Teléfono (type tel),
  Correo (type email) y un textarea "Contanos tu experiencia" con contador de caracteres (máx 2000).
  Campo honeypot "website" oculto visualmente (no display:none, usar posición fuera de pantalla y
  tabindex -1, autocomplete off) y un hidden "ts" con el timestamp de carga.
  Botón principal "Enviar opinión" con spinner mientras envía.

Envío: fetch POST JSON a route('opiniones.store') con el token CSRF (meta csrf-token) y header
  Accept: application/json. Si responde 422, mostrar los errores debajo de cada campo y volver al paso
  que tenga el error. Si falla la red, mostrar un aviso amable con botón para reintentar.
  Si sale bien, redirigir a data.redirect.

Página gracias: misma card, con un check animado (círculo verde que se dibuja con stroke-dashoffset)
  y el texto:
  título "¡Gracias por ayudarnos a mejorar!"
  subtítulo "Comprometidos con la excelencia y calidad."
  Un botón secundario "Ir a petrillilab.com.ar" (link a https://petrillilab.com.ar) y otro
  "Dejar otra opinión" que vuelve a opiniones.index.

Detalles:
- Mobile first. Probar en 360px de ancho: las tres caritas tienen que entrar en una fila.
- Accesibilidad: las opciones son botones reales con aria-pressed / role="radiogroup" en caritas y
  estrellas, se puede navegar con teclado, foco visible, contraste AA.
- Respetar prefers-reduced-motion (desactivar animaciones).
- <title>Tu opinión | Petrilli Laboratorio</title>, favicon asset('images/favicon.png'),
  meta viewport, meta robots noindex.
- Si no hay sucursales o criterios activos, mostrar un mensaje "La encuesta no está disponible en este momento".
```

---

## Prompt 5: Listado de opiniones en el admin + gestión

```
Creá el Resource de Filament 4 para ver las opiniones recibidas:
app/Filament/Resources/Opiniones/OpinionResource.php (misma estructura de carpetas que los demás).

- navigationGroup 'Opiniones', navigationLabel 'Opiniones recibidas', icono Heroicon::OutlinedChatBubbleLeftRight,
  navigationSort 1. Badge de navegación con la cantidad de opiniones en estado 'nueva' (color info).
- No se pueden crear ni editar desde el admin (canCreate false). Páginas: List y View.
- getEloquentQuery(): with(['sucursal', 'calificaciones']), sin SoftDeletingScope.

Tabla:
- Columnas: fecha (created_at, formato d/m/Y H:i, sortable, por defecto desc), sucursal, satisfaccion
  (badge con icono y color del enum), promedio de estrellas (texto tipo "4,3 ★"), nombre completo
  (placeholder "Anónimo"), teléfono y correo (toggleable, ocultos por defecto), reseña (limit 50 con tooltip
  del texto completo), estado (badge).
- Filas con estado 'nueva' en negrita o con un fondo leve, para que se distingan.
- Filtros: sucursal (select), satisfaccion (select múltiple), estado (select), rango de fechas
  (desde / hasta), "con reseña" (ternario), "con datos de contacto" (ternario), TrashedFilter.
- Acciones de registro: ViewAction; acción "Marcar como gestionada" (abre un modal con textarea
  nota_interna, guarda estado gestionada, gestionada_por = usuario actual, gestionada_at = now());
  DeleteAction y RestoreAction.
- Bulk: "Marcar como leídas", DeleteBulkAction.

Página View (infolist):
- Sección "Opinión": fecha, sucursal, satisfacción grande con icono, promedio.
- Sección "Calificaciones": por cada calificación, criterio_nombre y las estrellas (★★★★☆) usando el puntaje.
- Sección "Datos del paciente": nombre, apellido, teléfono (link tel:), correo (link mailto:), reseña completa.
- Sección "Gestión": estado, nota interna, gestionada por y fecha.
- Al abrir la vista de una opinión en estado 'nueva', pasarla automáticamente a 'leida'.
- Acción de encabezado "Marcar como gestionada", igual que en la tabla.
```

---

## Prompt 6: Exportar a Excel

```
Agregá la exportación a Excel de las opiniones usando maatwebsite/excel (ya instalado).

- App\Exports\OpinionesExport implementando FromQuery, WithHeadings, WithMapping, ShouldAutoSize, WithStyles.
  Recibe el Builder ya filtrado.
- Columnas: Fecha, Sucursal, Satisfacción, una columna por cada criterio (activos y también los
  eliminados que tengan calificaciones en el conjunto exportado, usando criterio_nombre como encabezado),
  Promedio, Nombre, Apellido, Teléfono, Correo, Reseña, Estado, Nota interna, Gestionada por.
- Encabezado en negrita con fondo #3368c6 y texto blanco; congelar la primera fila.
- En OpinionResource agregá en el header de la tabla una acción "Exportar a Excel" que exporte
  respetando los filtros y la búsqueda activos (usá $livewire->getFilteredTableQuery()), y una
  BulkAction "Exportar seleccionadas". Nombre de archivo: opiniones_YYYY-mm-dd_HHii.xlsx.
```

---

## Prompt 7: Widget de estadísticas

```
Creá los widgets de estadísticas de opiniones para Filament 4 y mostralos en la página List de
OpinionResource (getHeaderWidgets), no en el Dashboard general.

Todos los widgets tienen que respetar los filtros de sucursal y rango de fechas de la tabla
(usá el trait InteractsWithPageTable de Filament y en ListOpiniones el trait ExposesTableToWidgets).

1) OpinionesStatsOverview (StatsOverviewWidget):
   - Total de opiniones, % positivas (verde), % regulares (naranja), % negativas (rojo),
     promedio general de estrellas, cantidad sin gestionar.
   - Cada stat con un mini chart de los últimos 30 días.

2) PromedioPorCriterioChart (ChartWidget tipo bar horizontal): promedio de estrellas por criterio
   (1 a 5), color #3368c6.

3) SatisfaccionPorSucursalChart (ChartWidget barras apiladas): por sucursal, cantidad de negativas /
   regulares / positivas con los colores #dc5512, #e48a00, #89b222.

Que las consultas sean agregadas en SQL (AVG, COUNT, GROUP BY), no cargando todas las opiniones en memoria.
```

---

## Prompt 8: Revisión final y deploy

```
Revisá todo el módulo Opiniones y:
1) Corré php artisan route:list --name=opiniones y confirmá que las rutas quedan atadas al dominio de
   config('app.opiniones_domain').
2) Corré los tests (php artisan test --filter=Opinion) y arreglá lo que falle.
3) Corré ./vendor/bin/pint sobre los archivos nuevos.
4) Verificá que no haya N+1 en el listado del admin.
5) Escribí docs/opiniones/README.md con los pasos de deploy:
   - Crear el subdominio opiniones.petrillilab.com.ar en el hosting/DNS apuntando a la misma carpeta
     pública que petrillilab.com.ar (y el certificado SSL).
   - Agregar OPINIONES_DOMAIN al .env de producción.
   - php artisan migrate --force
   - php artisan db:seed --class=OpinionCriterioSeeder --force
   - php artisan optimize:clear
   - Para local: agregar "127.0.0.1 opiniones.petrillilab.local" al archivo hosts.
```

---

## Notas para vos (no son para Cursor)

- **Dominios locales en `routes/web.php`:** hoy tenés sin commitear el cambio `petrillilab.com.ar` → `petrillilab.local` en los grupos de la web y pacientes. El prompt 3 usa `config('app.opiniones_domain')` para no repetir ese problema. Te convendría hacer lo mismo con los otros dos dominios así no tenés que editar las rutas cada vez que subís.
- **Logo y assets:** la plantilla de la web mezcla `asset('public/...')` y `asset('images/...')`. Si en producción las imágenes del subdominio no cargan, revisá a qué carpeta apunta el subdominio en el hosting.
- **Criterios eliminados:** gracias al soft delete y a que se guarda `criterio_nombre` en cada calificación, podés renombrar o eliminar un ítem sin perder el histórico.
