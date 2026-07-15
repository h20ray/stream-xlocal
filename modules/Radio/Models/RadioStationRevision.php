<?php

namespace Modules\Radio\Models;

use App\Models\User;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property int $station_id
 * @property int|null $user_id
 * @property int $version
 * @property string $name
 * @property array $settings_json
 * @property string $stream_url
 * @property string|null $api_base_url
 * @property string|null $station_identifier
 * @property Carbon $created_at
 */
#[Fillable(['station_id', 'user_id', 'version', 'name', 'settings_json', 'stream_url', 'api_base_url', 'station_identifier', 'created_at'])]
class RadioStationRevision extends Model
{
    /**
     * The table associated with the model.
     *
     * @var string
     */
    protected $table = 'radio_station_revisions';

    /**
     * Indicates if the model should be stamp-dated.
     *
     * @var bool
     */
    public $timestamps = false;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'settings_json' => 'array',
            'created_at' => 'datetime',
        ];
    }

    /**
     * Get the station that this revision belongs to.
     */
    public function station(): BelongsTo
    {
        return $this->belongsTo(RadioStation::class, 'station_id');
    }

    /**
     * Get the user who saved this revision.
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }
}
