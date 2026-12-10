<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * One-time data migration: shift stored timezone-naive datetimes +7h after the
 * app timezone switched from UTC to Asia/Jakarta.
 *
 * Columns were written under UTC. Reading them back under Jakarta would render
 * every value +7h off, so we rewrite each existing value to the Jakarta
 * wall-clock that encodes the same instant (i.e. add 7 hours to the stored
 * string). This preserves the on-screen time for historically-created rows.
 *
 * Calendar `date` columns (cards.release_date, expansions.release_date,
 * radio_stations.broadcast_since, xlocal_user_listening_stats.last_qualifying_date)
 * store midnight, so +7h truncates back to the same calendar date — they are
 * intentionally excluded: they represent a date, not an instant.
 */
return new class extends Migration
{
    /**
     * Tables and their naive timestamp/datetime columns to shift +7h.
     *
     * @var array<string, list<string>>
     */
    private array $columns = [
        'banners' => ['starts_at', 'ends_at', 'created_at', 'updated_at'],
        'banner_click_logs' => ['clicked_at'],
        'cards' => ['created_at', 'updated_at'],
        'expansions' => ['created_at', 'updated_at'],
        'failed_jobs' => ['failed_at'],
        'notifications' => ['read_at', 'created_at', 'updated_at'],
        'packs' => ['created_at', 'updated_at'],
        'passkeys' => ['last_used_at', 'created_at', 'updated_at'],
        'password_reset_tokens' => ['created_at'],
        'radio_audit_logs' => ['created_at', 'updated_at'],
        'radio_collections' => ['created_at', 'updated_at'],
        'radio_harvester_logs' => ['created_at', 'updated_at'],
        'radio_lyrics_cache' => ['created_at', 'updated_at'],
        'radio_metadata_cache' => ['updated_at'],
        'radio_sanitization_rules' => ['created_at', 'updated_at'],
        'radio_song_history' => ['played_at', 'created_at', 'updated_at'],
        'radio_stations' => ['last_health_check', 'last_metadata_sync', 'deleted_at', 'created_at', 'updated_at'],
        'radio_station_analytics' => ['recorded_at', 'created_at', 'updated_at'],
        'radio_station_follows' => ['created_at', 'updated_at'],
        'radio_station_health_logs' => ['checked_at'],
        'radio_station_images' => ['created_at', 'updated_at'],
        'radio_station_promotions' => ['starts_at', 'ends_at', 'created_at', 'updated_at'],
        'radio_station_revisions' => ['created_at'],
        'radio_station_user' => ['created_at', 'updated_at'],
        'radio_taxonomies' => ['created_at', 'updated_at'],
        'radio_tracks' => ['created_at', 'updated_at'],
        'radio_track_variants' => ['created_at', 'updated_at'],
        'route_aliases' => ['created_at', 'updated_at'],
        'settings' => ['created_at', 'updated_at'],
        'users' => ['email_verified_at', 'password_changed_at', 'two_factor_confirmed_at', 'created_at', 'updated_at'],
        'user_cards' => ['first_acquired_at', 'created_at', 'updated_at'],
        'user_pack_stats' => ['created_at', 'updated_at'],
        'xlocal_listening_sessions' => ['started_at', 'last_heartbeat_at', 'ended_at', 'created_at', 'updated_at'],
        'xlocal_reward_events' => ['created_at'],
        'xlocal_user_listening_stats' => ['last_listened_at', 'created_at', 'updated_at'],
        'xlocal_user_profiles' => ['created_at', 'updated_at'],
        'xlocal_user_reward_balances' => ['last_daily_claim_at', 'created_at', 'updated_at'],
    ];

    /**
     * Run the migrations.
     */
    public function up(): void
    {
        DB::transaction(function (): void {
            $driver = DB::connection()->getDriverName();
            $grammar = DB::connection()->getQueryGrammar();

            foreach ($this->columns as $table => $columns) {
                if (! Schema::hasTable($table)) {
                    continue;
                }

                $wrappedTable = $grammar->wrap($table);

                foreach ($columns as $column) {
                    $wrappedColumn = $grammar->wrap($column);

                    // SQLite (test DB) has no DATE_ADD; branch on the driver.
                    $expression = $driver === 'sqlite'
                        ? "datetime({$wrappedColumn}, '+7 hours')"
                        : "DATE_ADD({$wrappedColumn}, INTERVAL 7 HOUR)";

                    DB::statement(
                        "UPDATE {$wrappedTable} SET {$wrappedColumn} = {$expression} WHERE {$wrappedColumn} IS NOT NULL"
                    );
                }
            }
        });
    }

    /**
     * Reverse the migration.
     *
     * Intentionally a no-op: after `up()` runs, the table holds a mix of
     * pre-shift rows (UTC wall-clock +7h) and rows written post-deploy already
     * in Jakarta wall-clock. Subtracting 7h from every row would double-shift
     * the post-deploy rows, corrupting them by a full timezone hop. There is no
     * row-level marker to distinguish the two, so `down()` cannot safely re-run;
     * the migration is effectively one-way. Test DBs are rebuilt with
     * `migrate:fresh` so the empty-table case needs no reversal.
     */
    public function down(): void
    {
        // Irreversible one-time data shift — see docblock.
    }
};
