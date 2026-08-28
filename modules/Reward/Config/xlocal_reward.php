<?php

return [
    /*
    |--------------------------------------------------------------------------
    | xLocal Reward Engine Configuration
    |--------------------------------------------------------------------------
    |
    | Configuration options for points, XP, heartbeat intervals, level progression,
    | and anti-abuse tolerances.
    |
    */

    'points_per_minute' => 1,
    'xp_per_minute' => 1,
    'coins_per_chunk' => 1,
    'max_daily_listening_coins' => 20,

    // Peak listening time (Happy Hour) multiplier settings
    'happy_hour_enabled' => true,
    'happy_hour_start' => '19:00',
    'happy_hour_end' => '22:00',
    'happy_hour_multiplier' => 2,

    // Pokémon TCG card economy settings
    'ptcg_daily_claim_bonus' => 500,
    'ptcg_pack_cost' => 120,

    // Rewards are calculated and processed in chunks of eligible listening time
    'reward_interval_seconds' => 600, // 10 minutes

    // Heartbeat expected frequency from client player
    'heartbeat_interval_seconds' => 20,

    // Session is marked EXPIRED if no heartbeat is received within this timeframe
    'session_expiration_seconds' => 90,

    // Maximum credited duration allowed for a single heartbeat pulse
    'max_heartbeat_delta_seconds' => 45,

    // Minimum daily listening time required to maintain a streak
    'min_streak_qualifying_seconds' => 600, // 10 minutes

    // Hard ceiling on eligible seconds that can be paid out per user per day.
    // Stops scripted 24/7 heartbeats from farming more than a day's worth of
    // listening time. (Chunks that exceed the cap are not paid, so excess
    // eligible time simply accrues without reward.)
    'max_daily_eligible_seconds' => 28800, // 8 hours

    /*
    |--------------------------------------------------------------------------
    | Level XP Milestones Curve
    |--------------------------------------------------------------------------
    |
    | Configurable levels array defining required cumulative XP for each level.
    |
    */
    'levels' => [
        ['level' => 1, 'required_xp' => 0],
        ['level' => 2, 'required_xp' => 100],
        ['level' => 3, 'required_xp' => 300],
        ['level' => 4, 'required_xp' => 700],
        ['level' => 5, 'required_xp' => 1500],
        ['level' => 6, 'required_xp' => 3000],
        ['level' => 7, 'required_xp' => 6000],
        ['level' => 8, 'required_xp' => 10000],
        ['level' => 9, 'required_xp' => 17500],
        ['level' => 10, 'required_xp' => 25000],
    ],
];
