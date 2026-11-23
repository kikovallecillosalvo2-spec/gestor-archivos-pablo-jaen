<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

#[Fillable(['title', 'path'])]
class Photo extends Model
{
    /** Carpeta dentro del disco "public" donde se guardan las imágenes. */
    public const DIRECTORY = 'photos';
}
