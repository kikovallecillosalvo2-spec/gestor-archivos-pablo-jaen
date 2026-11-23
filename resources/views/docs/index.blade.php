@extends('layouts.app')

@section('title', 'Documentos PDF')

@push('styles')
<style>
    table { width: 100%; border-collapse: collapse; }
    th, td { text-align: left; padding: 12px 14px; border-bottom: 1px solid var(--border); vertical-align: top; }
    th { font-size: .8rem; text-transform: uppercase; letter-spacing: .04em; color: var(--muted); }
    tr:last-child td { border-bottom: 0; }
    .doc-link { color: var(--text); font-weight: 600; text-decoration: none; display: inline-flex; gap: 8px; align-items: center; word-break: break-word; }
    .doc-link:hover { color: var(--primary); text-decoration: underline; }
    .pdf-badge { background: #fee2e2; color: #b91c1c; font-size: .7rem; font-weight: 700; padding: 2px 6px; border-radius: 4px; }
    .meta { font-size: .78rem; color: var(--muted); }
    .table-wrap { padding: 0; overflow-x: auto; }
</style>
@endpush

@section('content')
    <h1>Documentos PDF</h1>
    <p class="subtitle">Sube, abre, reemplaza y elimina tus documentos (solo PDF, máximo 10 MB). Pulsa un documento para abrirlo en una pestaña nueva.</p>

    {{-- Subir un documento nuevo --}}
    <form class="card upload" action="{{ route('docs.store') }}" method="POST" enctype="multipart/form-data">
        @csrf
        <div class="field">
            <label for="title">Título</label>
            <input type="text" id="title" name="title" value="{{ old('title') }}" maxlength="100" required placeholder="Ej.: Apuntes de redes">
            @error('title') <span class="error-text">{{ $message }}</span> @enderror
        </div>
        <div class="field">
            <label for="file">Archivo PDF</label>
            <input type="file" id="file" name="file" accept="application/pdf,.pdf" required>
            @error('file') <span class="error-text">{{ $message }}</span> @enderror
        </div>
        <button type="submit" class="btn btn-primary">Subir documento</button>
    </form>

    @if ($docs->isEmpty())
        <div class="card empty">Todavía no hay documentos. ¡Sube el primero!</div>
    @else
        <div class="card table-wrap">
            <table>
                <thead>
                    <tr>
                        <th>Documento</th>
                        <th>Reemplazar</th>
                        <th>Eliminar</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($docs as $doc)
                        @php($bag = $errors->getBag('update'.$doc->id))
                        <tr>
                            <td>
                                <a class="doc-link" href="{{ Storage::url($doc->path) }}" target="_blank" rel="noopener">
                                    <span class="pdf-badge">PDF</span> {{ $doc->title }}
                                </a>
                                <div class="meta">Actualizado {{ $doc->updated_at->diffForHumans() }}</div>
                            </td>
                            <td>
                                <details @if ($bag->any()) open @endif>
                                    <summary>Editar / reemplazar</summary>
                                    <form action="{{ route('docs.update', $doc) }}" method="POST" enctype="multipart/form-data">
                                        @csrf
                                        @method('PUT')
                                        <input type="text" name="title" value="{{ $doc->title }}" maxlength="100" required aria-label="Título">
                                        @if ($bag->has('title')) <span class="error-text">{{ $bag->first('title') }}</span> @endif
                                        <input type="file" name="file" accept="application/pdf,.pdf" aria-label="Nuevo PDF">
                                        <span class="hint">Deja el archivo vacío si solo quieres cambiar el título.</span>
                                        @if ($bag->has('file')) <span class="error-text">{{ $bag->first('file') }}</span> @endif
                                        <button type="submit" class="btn btn-light">Guardar cambios</button>
                                    </form>
                                </details>
                            </td>
                            <td>
                                <form action="{{ route('docs.destroy', $doc) }}" method="POST"
                                      data-confirm="¿Eliminar el documento «{{ $doc->title }}»?" onsubmit="return confirm(this.dataset.confirm);">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="btn btn-danger">Eliminar</button>
                                </form>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @endif
@endsection
