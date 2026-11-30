# Opiniones

Encuesta pública en el subdominio `opiniones.petrillilab.com.ar`. El panel de administración sigue en `sistema.petrillilab.com.ar`.

## Deploy

1. Crear el subdominio `opiniones.petrillilab.com.ar` en el hosting y en el DNS, apuntando a la misma carpeta pública que `petrillilab.com.ar`, y emitir el certificado SSL.
2. Agregar `OPINIONES_DOMAIN` al `.env` de producción:

```
OPINIONES_DOMAIN=opiniones.petrillilab.com.ar
```

3. Correr las migraciones:

```
php artisan migrate --force
```

4. Cargar los criterios iniciales:

```
php artisan db:seed --class=OpinionCriterioSeeder --force
```

5. Limpiar la caché de configuración, rutas y vistas:

```
php artisan optimize:clear
```

## Local

Agregar esta línea al archivo hosts:

```
127.0.0.1 opiniones.petrillilab.local
```

Y en el `.env` local:

```
OPINIONES_DOMAIN=opiniones.petrillilab.local
```
