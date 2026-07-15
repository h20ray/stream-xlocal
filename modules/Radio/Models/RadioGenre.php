<?php

namespace Modules\Radio\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

/**
 * @property int $id
 * @property string $name
 * @property string $slug
 */
class RadioGenre extends Model
{
    use HasFactory;

    protected $fillable = ['name', 'slug'];
}
