# Arrancá

Plataforma para que la comunidad encuentre su camino en tecnología: test vocacional, fichas de carreras (con y sin programación), rutas de aprendizaje paso a paso, recursos gratuitos, desafíos y bolsas de empleo.

**Stack:** Laravel 12 · Inertia 2 · React 19 · TypeScript · Tailwind 4 · shadcn/ui

## Funcionalidades

- **Test vocacional** (`/test`): 9 preguntas. Cada opción suma puntos a carreras y el resultado se normaliza por el máximo posible de cada carrera. Genera un link compartible y, si la persona se registra después, el resultado se asocia a su cuenta.
- **Carreras** (`/carreras`): filtros por área, nivel de programación y búsqueda. Cada ficha incluye qué hace, un día de trabajo, skills, ruta por nivel, recursos, desafíos y salida laboral.
- **Progreso**: con cuenta, cada paso de la ruta se marca como completado y se ve en `/dashboard`.
- **Recursos** (`/recursos`): filtros por tipo, carrera, nivel, idioma y gratuitos.
- **Admin** (`/admin`): CRUD de áreas, carreras (con editor de ruta), recursos y preguntas del test.

## Instalación local

```bash
composer install
npm install
cp .env.example .env
php artisan key:generate
php artisan migrate --seed
composer dev   # levanta servidor, queue, logs y vite
```

Para probar el ingreso con Google:

1. En Google Cloud Console creá un cliente OAuth de tipo "Aplicación web".
2. Agregá `http://localhost:8000/auth/google/callback` como URI de redireccionamiento autorizado.
3. En `.env` completá `GOOGLE_CLIENT_ID` y `GOOGLE_CLIENT_SECRET`, y poné `APP_URL=http://localhost:8000`.
4. Entrá por `http://localhost:8000`, no por `127.0.0.1`: la sesión no se comparte entre los dos.

Para dar acceso de admin, registrate en la web y después corré:

```bash
php artisan app:make-admin tu@email.com
```

## Tests

```bash
php artisan test
npx tsc --noEmit
```

## Deploy

1. En `.env` configurá `APP_ENV=production`, `APP_DEBUG=false`, `APP_URL` y la base de datos (MySQL o Postgres).
2. Configurá `MAIL_*` para que funcione la recuperación de contraseña.
3. Corré:

```bash
composer install --no-dev --optimize-autoloader
npm ci && npm run build
php artisan migrate --force
php artisan db:seed --force   # solo la primera vez; es idempotente
php artisan optimize
```

Los seeders usan `updateOrCreate`, así que se pueden volver a correr sin duplicar contenido. Los pasos y las preguntas existentes no se pisan.
