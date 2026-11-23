@extends('layouts.app')

@section('title', 'Galería de imágenes')

@push('styles')
<style>
    .grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(240px, 1fr)); gap: 18px; }
    .photo { padding: 0; overflow: hidden; display: flex; flex-direction: column; }
    .photo a.thumb { display: block; aspect-ratio: 4 / 3; background: #f3f4f6; }
    .photo img { width: 100%; height: 100%; object-fit: cover; display: block; }
    .photo .body { padding: 12px 14px 14px; display: flex; flex-direction: column; gap: 6px; }
    .photo h3 { margin: 0; font-size: 1rem; word-break: break-word; }
    .photo .meta { font-size: .78rem; color: var(--muted); }
</style>
@endpush

@section('content')
    <h1>Galería de imágenes</h1>
    <p class="subtitle">Sube, reemplaza y elimina tus imágenes (JPG, PNG, GIF o WEBP, máximo 5 MB).</p>

    {{-- Subir una imagen nueva --}}
    <form class="card upload" action="{{ route('photos.store') }}" method="POST" enctype="multipart/form-data">
        @csrf
        <div class="field">
            <label for="title">Título</label>
            <input type="text" id="title" name="title" value="{{ old('title') }}" maxlength="100" required placeholder="Ej.: Vacaciones en Tarifa">
            @error('title') <span class="error-text">{{ $message }}</span> @enderror
        </div>
        <div class="field">
            <label for="file">Imagen</label>
            <input type="file" id="file" name="file" accept="image/jpeg,image/png,image/gif,image/webp" required>
            @error('file') <span class="error-text">{{ $message }}</span> @enderror
        </div>
        <button type="submit" class="btn btn-primary">Subir imagen</button>
    </form>

    @if ($photos->isEmpty())
        <div class="card empty">Todavía no hay imágenes. ¡Sube la primera!</div>
    @else
        <div class="grid">
            @foreach ($photos as $photo)
                @php($bag = $errors->getBag('update'.$photo->id))
                <article class="card photo">
                    <a class="thumb" href="{{ Storage::url($photo->path) }}" target="_blank" rel="noopener">
                        <img src="{{ Storage::url($photo->path) }}" alt="{{ $photo->title }}" loading="lazy">
                    </a>
                    <div class="body">
                        <h3>{{ $photo->title }}</h3>
                        <span class="meta">Actualizada {{ $photo->updated_at->diffForHumans() }}</span>

                        <details @if ($bag->any()) open @endif>
                            <summary>Editar / reemplazar</summary>
                            <form action="{{ route('photos.update', $photo) }}" method="POST" enctype="multipart/form-data">
                                @csrf
                                @method('PUT')
                                <input type="text" name="title" value="{{ $photo->title }}" maxlength="100" required aria-label="Título">
                                @if ($bag->has('title')) <span class="error-text">{{ $bag->first('title') }}</span> @endif
                                <input type="file" name="file" accept="image/jpeg,image/png,image/gif,image/webp" aria-label="Nueva imagen">
                                <span class="hint">Deja el archivo vacío si solo quieres cambiar el título.</span>
                                @if ($bag->has('file')) <span class="error-text">{{ $bag->first('file') }}</span> @endif
                                <button type="submit" class="btn btn-light">Guardar cambios</button>
                            </form>
                        </details>

                        <form action="{{ route('photos.destroy', $photo) }}" method="POST"
                              data-confirm="¿Eliminar la imagen «{{ $photo->title }}»?" onsubmit="return confirm(this.dataset.confirm);">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="btn btn-danger">Eliminar</button>
                        </form>
                    </div>
                </article>
            @endforeach
        </div>
    @endif
@endsection
