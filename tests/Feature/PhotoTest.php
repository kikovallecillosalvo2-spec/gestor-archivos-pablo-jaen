<?php

namespace Tests\Feature;

use App\Models\Photo;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class PhotoTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('public');
    }

    public function test_la_galeria_se_muestra(): void
    {
        Photo::create(['title' => 'Playa', 'path' => 'photos/playa.jpg']);

        $this->get('/photos')->assertOk()->assertSee('Playa');
    }

    public function test_sube_una_imagen_al_disco_public(): void
    {
        $this->post('/photos', [
            'title' => 'Atardecer',
            'file' => UploadedFile::fake()->image('atardecer.jpg'),
        ])->assertRedirect('/photos')->assertSessionHas('success');

        $photo = Photo::sole();
        $this->assertSame('Atardecer', $photo->title);
        $this->assertStringStartsWith('photos/', $photo->path);
        Storage::disk('public')->assertExists($photo->path);
    }

    public function test_valida_campos_obligatorios_formato_y_tamano(): void
    {
        $this->post('/photos', [])->assertSessionHasErrors(['title', 'file']);

        $this->post('/photos', [
            'title' => 'No es imagen',
            'file' => UploadedFile::fake()->create('apuntes.pdf', 100, 'application/pdf'),
        ])->assertSessionHasErrors('file');

        $this->post('/photos', [
            'title' => 'Muy grande',
            'file' => UploadedFile::fake()->image('grande.jpg')->size(6000),
        ])->assertSessionHasErrors('file');

        $this->assertDatabaseCount('photos', 0);
    }

    public function test_reemplazar_borra_el_archivo_antiguo(): void
    {
        $old = UploadedFile::fake()->image('vieja.jpg')->store('photos', 'public');
        $photo = Photo::create(['title' => 'Vieja', 'path' => $old]);

        $this->put("/photos/{$photo->id}", [
            'title' => 'Nueva',
            'file' => UploadedFile::fake()->image('nueva.png'),
        ])->assertRedirect('/photos')->assertSessionHas('success');

        $photo->refresh();
        $this->assertSame('Nueva', $photo->title);
        $this->assertNotSame($old, $photo->path);
        Storage::disk('public')->assertMissing($old);
        Storage::disk('public')->assertExists($photo->path);
    }

    public function test_cambiar_solo_el_titulo_conserva_el_archivo(): void
    {
        $path = UploadedFile::fake()->image('foto.jpg')->store('photos', 'public');
        $photo = Photo::create(['title' => 'Antes', 'path' => $path]);

        $this->put("/photos/{$photo->id}", ['title' => 'Después'])->assertRedirect('/photos');

        $this->assertSame('Después', $photo->fresh()->title);
        Storage::disk('public')->assertExists($path);
    }

    public function test_eliminar_borra_registro_y_archivo(): void
    {
        $path = UploadedFile::fake()->image('foto.jpg')->store('photos', 'public');
        $photo = Photo::create(['title' => 'Borrar', 'path' => $path]);

        $this->delete("/photos/{$photo->id}")->assertRedirect('/photos')->assertSessionHas('success');

        $this->assertModelMissing($photo);
        Storage::disk('public')->assertMissing($path);
    }
}
