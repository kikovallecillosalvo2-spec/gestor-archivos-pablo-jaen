<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

#[Fillable(['title', 'path'])]
class Doc extends Model
{
    /** Carpeta dentro del disco "public" donde se guardan los PDF. */
    public const DIRECTORY = 'docs';
}
