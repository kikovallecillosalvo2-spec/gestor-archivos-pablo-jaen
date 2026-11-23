# Mi Nube · Gestor de archivos en Laravel

Aplicación web en **Laravel 13** que funciona como un gestor básico de archivos en la nube, con dos secciones enlazadas desde la barra de navegación:

| Ruta | Sección | Qué permite |
| --- | --- | --- |
| `/photos` | Galería de imágenes | Subir imágenes con título, verlas en la página, reemplazarlas (o cambiar solo el título) y eliminarlas |
| `/docs` | Gestor de documentos | Subir PDF con título, listarlos, abrirlos en una pestaña nueva, reemplazarlos y eliminarlos |

Autor: Kiko Vallecillo Salvo · 2.º ASIR · PuenteEuropa

## Cómo cumple cada requisito

| Requisito | Dónde está |
| --- | --- |
| Modelos `Photo` y `Doc` con migraciones (solo `title` y `path`) | `app/Models`, `database/migrations/2026_11_23_*` |
| Disco `public`, carpetas `photos` y `docs`, `storage:link` | `->store(Photo::DIRECTORY, 'public')`, enlace `public/storage` |
| Borrado del archivo antiguo al actualizar o eliminar | `update()` y `destroy()` de cada controlador (`Storage::disk('public')->delete()`) |
| `PhotoController` y `DocController` con `index`, `store`, `update`, `destroy` | `app/Http/Controllers` y `routes/web.php` (`Route::resource(...)->only(...)`) |
| Formularios con archivos y métodos PUT / DELETE | `enctype="multipart/form-data"`, `@method('PUT')`, `@method('DELETE')` |
| Validación en el backend | Título obligatorio (máx. 100), imagen `jpg, jpeg, png, gif, webp` hasta **5 MB**, PDF hasta **10 MB** |
| `try / catch` y mensajes de sesión | Todas las funciones; mensajes `success` / `error` en `layouts/app.blade.php` |

Detalles extra:

- Si falla la base de datos después de guardar un archivo, ese archivo se borra para no dejar huérfanos.
- Al reemplazar, el archivo antiguo solo se borra cuando el registro ya apunta al nuevo.
- Los errores de validación de cada tarjeta se muestran en su propio formulario (bolsas de errores con nombre).
- Mensajes de validación en español.
- Tests automáticos de todas las acciones con `Storage::fake()`.

## Instalación

Requisitos: PHP 8.3 o superior (extensiones `fileinfo`, `gd`, `pdo_sqlite`) y Composer.

```bash
git clone https://github.com/kikovallecillosalvo2-spec/gestor-archivos-pablo-jaen.git
cd gestor-archivos-pablo-jaen
composer install
cp .env.example .env          # en Windows: copy .env.example .env
php artisan key:generate
php artisan migrate           # crea database/database.sqlite si no existe
php artisan storage:link      # enlace public/storage -> storage/app/public
php artisan serve
```

Abre <http://localhost:8000> y te llevará a la galería.

> **Archivos grandes:** PHP limita por defecto las subidas a 2 MB (`upload_max_filesize`) y 8 MB (`post_max_size`). Para subir PDF de hasta 10 MB, sube esos valores en `php.ini`, por ejemplo a `12M` y `16M`.

## Tests

```bash
php artisan test
```
