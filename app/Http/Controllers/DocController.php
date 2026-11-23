<?php

namespace App\Http\Controllers;

use App\Models\Doc;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Throwable;

class DocController extends Controller
{
    /** Tamaño máximo de cada documento, en kilobytes (10 MB). */
    private const MAX_KB = 10240;

    /** Formatos admitidos: solo PDF. */
    private const MIMES = 'pdf';

    /**
     * Lista todos los documentos, del más nuevo al más antiguo.
     */
    public function index(): View
    {
        try {
            $docs = Doc::latest()->get();
        } catch (Throwable $e) {
            Log::error('Error al cargar los documentos', ['exception' => $e]);
            $docs = collect();
            session()->now('error', 'No se ha podido cargar la lista de documentos. Inténtalo de nuevo más tarde.');
        }

        return view('docs.index', compact('docs'));
    }

    /**
     * Sube un PDF nuevo al disco "public" (carpeta docs) y la registra en la base de datos.
     */
    public function store(Request $request): RedirectResponse
    {
        $path = null;

        try {
            $data = $request->validate([
                'title' => ['required', 'string', 'max:100'],
                'file' => ['required', 'file', 'mimes:'.self::MIMES, 'max:'.self::MAX_KB],
            ], $this->messages(), $this->attributes());

            $path = $request->file('file')->store(Doc::DIRECTORY, 'public');

            Doc::create(['title' => $data['title'], 'path' => $path]);

            return to_route('docs.index')->with('success', "Documento «{$data['title']}» subido correctamente.");
        } catch (ValidationException $e) {
            throw $e; // Laravel vuelve al formulario con los errores y los datos introducidos.
        } catch (Throwable $e) {
            // Si el archivo llegó a guardarse pero falló la base de datos, no lo dejamos huérfano.
            if ($path) {
                Storage::disk('public')->delete($path);
            }
            Log::error('Error al subir un documento', ['exception' => $e]);

            return back()->withInput()->with('error', 'No se ha podido subir el documento. Inténtalo de nuevo.');
        }
    }

    /**
     * Cambia el título y/o reemplaza el PDF; el archivo antiguo se borra del disco.
     */
    public function update(Request $request, Doc $doc): RedirectResponse
    {
        $newPath = null;

        try {
            $data = $request->validateWithBag('update'.$doc->id, [
                'title' => ['required', 'string', 'max:100'],
                'file' => ['nullable', 'file', 'mimes:'.self::MIMES, 'max:'.self::MAX_KB],
            ], $this->messages(), $this->attributes());

            $oldPath = $doc->path;

            if ($request->hasFile('file')) {
                $newPath = $request->file('file')->store(Doc::DIRECTORY, 'public');
            }

            $doc->update([
                'title' => $data['title'],
                'path' => $newPath ?? $oldPath,
            ]);

            // Solo cuando la base de datos ya apunta al archivo nuevo se elimina el antiguo.
            if ($newPath && $oldPath !== $newPath) {
                Storage::disk('public')->delete($oldPath);
            }

            return to_route('docs.index')->with('success', $newPath
                ? "Documento «{$doc->title}» reemplazado correctamente."
                : "Título actualizado a «{$doc->title}».");
        } catch (ValidationException $e) {
            throw $e;
        } catch (Throwable $e) {
            if ($newPath) {
                Storage::disk('public')->delete($newPath);
            }
            Log::error('Error al actualizar un documento', ['doc' => $doc->id, 'exception' => $e]);

            return back()->with('error', 'No se ha podido actualizar el documento. Inténtalo de nuevo.');
        }
    }

    /**
     * Elimina el registro y el archivo PDF del disco.
     */
    public function destroy(Doc $doc): RedirectResponse
    {
        try {
            $title = $doc->title;
            $path = $doc->path;

            $doc->delete();
            Storage::disk('public')->delete($path);

            return to_route('docs.index')->with('success', "Documento «{$title}» eliminado.");
        } catch (Throwable $e) {
            Log::error('Error al eliminar un documento', ['doc' => $doc->id, 'exception' => $e]);

            return back()->with('error', 'No se ha podido eliminar el documento. Inténtalo de nuevo.');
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
            'file.required' => 'Tienes que seleccionar un archivo PDF.',
            'file.uploaded' => 'El documento no se ha podido subir: probablemente supera el límite del servidor.',
            'file.mimes' => 'El archivo debe ser un PDF.',
            'file.max' => 'El PDF no puede pesar más de 10 MB.',
        ];
    }

    /**
     * @return array<string, string>
     */
    private function attributes(): array
    {
        return ['title' => 'título', 'file' => 'documento'];
    }
}
