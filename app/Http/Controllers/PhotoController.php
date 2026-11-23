<?php

namespace App\Http\Controllers;

use App\Models\Photo;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Throwable;

class PhotoController extends Controller
{
    /** Tamaño máximo de cada imagen, en kilobytes (5 MB). */
    private const MAX_KB = 5120;

    /** Formatos de imagen admitidos. */
    private const MIMES = 'jpg,jpeg,png,gif,webp';

    /**
     * Muestra la galería con todas las imágenes, de la más nueva a la más antigua.
     */
    public function index(): View
    {
        try {
            $photos = Photo::latest()->get();
        } catch (Throwable $e) {
            Log::error('Error al cargar la galería', ['exception' => $e]);
            $photos = collect();
            session()->now('error', 'No se ha podido cargar la galería. Inténtalo de nuevo más tarde.');
        }

        return view('photos.index', compact('photos'));
    }

    /**
     * Sube una imagen nueva al disco "public" (carpeta photos) y la registra en la base de datos.
     */
    public function store(Request $request): RedirectResponse
    {
        $path = null;

        try {
            $data = $request->validate([
                'title' => ['required', 'string', 'max:100'],
                'file' => ['required', 'file', 'image', 'mimes:'.self::MIMES, 'max:'.self::MAX_KB],
            ], $this->messages(), $this->attributes());

            $path = $request->file('file')->store(Photo::DIRECTORY, 'public');

            Photo::create(['title' => $data['title'], 'path' => $path]);

            return to_route('photos.index')->with('success', "Imagen «{$data['title']}» subida correctamente.");
        } catch (ValidationException $e) {
            throw $e; // Laravel vuelve al formulario con los errores y los datos introducidos.
        } catch (Throwable $e) {
            // Si el archivo llegó a guardarse pero falló la base de datos, no lo dejamos huérfano.
            if ($path) {
                Storage::disk('public')->delete($path);
            }
            Log::error('Error al subir una imagen', ['exception' => $e]);

            return back()->withInput()->with('error', 'No se ha podido subir la imagen. Inténtalo de nuevo.');
        }
    }

    /**
     * Cambia el título y/o reemplaza la imagen; la imagen antigua se borra del disco.
     */
    public function update(Request $request, Photo $photo): RedirectResponse
    {
        $newPath = null;

        try {
            $data = $request->validateWithBag('update'.$photo->id, [
                'title' => ['required', 'string', 'max:100'],
                'file' => ['nullable', 'file', 'image', 'mimes:'.self::MIMES, 'max:'.self::MAX_KB],
            ], $this->messages(), $this->attributes());

            $oldPath = $photo->path;

            if ($request->hasFile('file')) {
                $newPath = $request->file('file')->store(Photo::DIRECTORY, 'public');
            }

            $photo->update([
                'title' => $data['title'],
                'path' => $newPath ?? $oldPath,
            ]);

            // Solo cuando la base de datos ya apunta al archivo nuevo se elimina el antiguo.
            if ($newPath && $oldPath !== $newPath) {
                Storage::disk('public')->delete($oldPath);
            }

            return to_route('photos.index')->with('success', $newPath
                ? "Imagen «{$photo->title}» reemplazada correctamente."
                : "Título actualizado a «{$photo->title}».");
        } catch (ValidationException $e) {
            throw $e;
        } catch (Throwable $e) {
            if ($newPath) {
                Storage::disk('public')->delete($newPath);
            }
            Log::error('Error al actualizar una imagen', ['photo' => $photo->id, 'exception' => $e]);

            return back()->with('error', 'No se ha podido actualizar la imagen. Inténtalo de nuevo.');
        }
    }

    /**
     * Elimina el registro y el archivo físico de la imagen.
     */
    public function destroy(Photo $photo): RedirectResponse
    {
        try {
            $title = $photo->title;
            $path = $photo->path;

            $photo->delete();
            Storage::disk('public')->delete($path);

            return to_route('photos.index')->with('success', "Imagen «{$title}» eliminada.");
        } catch (Throwable $e) {
            Log::error('Error al eliminar una imagen', ['photo' => $photo->id, 'exception' => $e]);

            return back()->with('error', 'No se ha podido eliminar la imagen. Inténtalo de nuevo.');
        }
    }

    /**
     * Mensajes de validación en español.
     *
     * @return array<string, string>
     */
    private function messages(): array
    {
        return [
            'title.required' => 'El título es obligatorio.',
            'title.max' => 'El título no puede superar los :max caracteres.',
            'file.required' => 'Tienes que seleccionar una imagen.',
            'file.uploaded' => 'La imagen no se ha podido subir: probablemente supera el límite del servidor.',
            'file.image' => 'El archivo debe ser una imagen.',
            'file.mimes' => 'Formatos permitidos: :values.',
            'file.max' => 'La imagen no puede pesar más de 5 MB.',
        ];
    }

    /**
     * @return array<string, string>
     */
    private function attributes(): array
    {
        return ['title' => 'título', 'file' => 'imagen'];
    }
}
