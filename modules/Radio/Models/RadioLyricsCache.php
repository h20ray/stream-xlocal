<?php

namespace Modules\Radio\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property string $artist
 * @property string $title
 * @property string|null $lyrics
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
#[Fillable(['artist', 'title', 'lyrics'])]
class RadioLyricsCache extends Model
{
    /**
     * The table associated with the model.
     *
     * @var string
     */
    protected $table = 'radio_lyrics_cache';
}
