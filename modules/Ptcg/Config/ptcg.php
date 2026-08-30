<?php

/**
 * xLocal Pokémon TCG Engine Configuration
 *
 * @author     Andoru Ray <https://xlocal.id>
 * @copyright  (c) xLocal. All rights reserved.
 */

return [
    /*
    |--------------------------------------------------------------------------
    | Route Prefix & Middleware
    |--------------------------------------------------------------------------
    | Configure the URL prefix and middleware stack applied to PTCG routes.
    | The engine requires an authenticated user (economy + collection are
    | per-trainer), so 'auth' is enabled by default.
    */
    'prefix' => 'ptcg',
    'middleware' => ['web', 'auth'],

    /*
    |--------------------------------------------------------------------------
    | User Model
    |--------------------------------------------------------------------------
    | The User model class used by the host application.
    */
    'user_model' => env('AUTH_MODEL', 'App\\Models\\User'),

    /*
    |--------------------------------------------------------------------------
    | Economy & Daily Rewards
    |--------------------------------------------------------------------------
    */
    'daily_coins_bonus' => 500,
    'pack_cost' => (int) env('PTCG_PACK_COST', 120),
    'god_pack_chance' => (float) env('PTCG_GOD_PACK_CHANCE', 0.0005), // 0.05%

    /*
    |--------------------------------------------------------------------------
    | Dataset Import
    |--------------------------------------------------------------------------
    | Absolute path to the Pokémon TCG Pocket dataset used by
    | `xlocal:ptcg-import`. Defaults to the dataset bundled with this module
    | (`Resources/dataset`), so a fresh clone imports out of the box — no
    | external dependency. Override to re-seed from an updated copy via
    | PTCG_DATASET_PATH in .env or --dataset= per run.
    */
    'import_dataset' => env('PTCG_DATASET_PATH', dirname(__DIR__).DIRECTORY_SEPARATOR.'Resources'.DIRECTORY_SEPARATOR.'dataset'),
];
