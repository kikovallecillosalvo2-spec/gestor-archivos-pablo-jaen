<?php

namespace Tests\Feature;

use App\Models\Doc;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class DocTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('public');
    }

    public function test_el_listado_se_muestra_con_enlace_en_pestana_nueva(): void
    {
        Doc::create(['title' => 'Apuntes', 'path' => 'docs/apuntes.pdf']);

        $this->get('/docs')->assertOk()->assertSee('Apuntes')
            ->assertSee('/storage/docs/apuntes.pdf', false)->assertSee('target="_blank"', false);
    }

    public function test_sube_un_pdf_al_disco_public(): void
    {
        $this->post('/docs', [
            'title' => 'Tema 1',
            'file' => UploadedFile::fake()->create('tema1.pdf', 200, 'application/pdf'),
        ])->assertRedirect('/docs')->assertSessionHas('success');

        $doc = Doc::sole();
        $this->assertSame('Tema 1', $doc->title);
        $this->assertStringStartsWith('docs/', $doc->path);
        Storage::disk('public')->assertExists($doc->path);
    }

    public function test_valida_campos_obligatorios_formato_y_tamano(): void
    {
        $this->post('/docs', [])->assertSessionHasErrors(['title', 'file']);

        $this->post('/docs', [
            'title' => 'No es PDF',
            'file' => UploadedFile::fake()->image('foto.jpg'),
        ])->assertSessionHasErrors('file');

        $this->post('/docs', [
            'title' => 'Muy grande',
            'file' => UploadedFile::fake()->create('grande.pdf', 11000, 'application/pdf'),
        ])->assertSessionHasErrors('file');

        $this->assertDatabaseCount('docs', 0);
    }

    public function test_reemplazar_borra_el_archivo_antiguo(): void
    {
        $old = UploadedFile::fake()->create('v1.pdf', 50, 'application/pdf')->store('docs', 'public');
        $doc = Doc::create(['title' => 'Vieja', 'path' => $old]);

        $this->put("/docs/{$doc->id}", [
            'title' => 'Nueva',
            'file' => UploadedFile::fake()->create('v2.pdf', 50, 'application/pdf'),
        ])->assertRedirect('/docs')->assertSessionHas('success');

        $doc->refresh();
        $this->assertSame('Nueva', $doc->title);
        $this->assertNotSame($old, $doc->path);
        Storage::disk('public')->assertMissing($old);
        Storage::disk('public')->assertExists($doc->path);
    }

    public function test_cambiar_solo_el_titulo_conserva_el_archivo(): void
    {
        $path = UploadedFile::fake()->create('doc.pdf', 50, 'application/pdf')->store('docs', 'public');
        $doc = Doc::create(['title' => 'Antes', 'path' => $path]);

        $this->put("/docs/{$doc->id}", ['title' => 'Después'])->assertRedirect('/docs');

        $this->assertSame('Después', $doc->fresh()->title);
        Storage::disk('public')->assertExists($path);
    }

    public function test_eliminar_borra_registro_y_archivo(): void
    {
        $path = UploadedFile::fake()->create('doc.pdf', 50, 'application/pdf')->store('docs', 'public');
        $doc = Doc::create(['title' => 'Borrar', 'path' => $path]);

        $this->delete("/docs/{$doc->id}")->assertRedirect('/docs')->assertSessionHas('success');

        $this->assertModelMissing($doc);
        Storage::disk('public')->assertMissing($path);
    }
}
