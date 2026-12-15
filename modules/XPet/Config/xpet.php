<?php

return [
    'enabled' => true,
    'brand_name' => 'xPet',
    'default_bpm' => 110,

    // Daily Listening & Interaction
    'daily_listening_target_seconds' => 1200, // 20 minutes for daily quest
    'daily_listening_reward_coins' => 25,
    'daily_listening_reward_exp' => 50,
    'daily_ontime_bonus_exp' => 20,
    'daily_interaction_exp' => 10,

    // Gacha adoption box prices in Coins
    'gacha_prices' => [
        'common' => 15,
        'uncommon' => 45,
        'rare' => 100,
        'epic' => 200,
        'legendary' => 400,
    ],

    // Gacha duplicate instant refund amounts in Coins
    'gacha_refunds' => [
        'common' => 10,
        'uncommon' => 30,
        'rare' => 75,
        'epic' => 150,
        'legendary' => 300,
    ],

    // Gacha pity thresholds (guaranteed rarity >= box tier on Nth consecutive miss)
    'pity_thresholds' => [
        'rare' => 8,
        'epic' => 10,
        'legendary' => 10,
    ],

    // Adoption Gacha default drop rates (percentages summing to 100)
    'gacha_weights' => [
        'common' => [
            'common' => 85,
            'uncommon' => 12,
            'rare' => 3,
            'epic' => 0,
            'legendary' => 0,
        ],
        'uncommon' => [
            'common' => 40,
            'uncommon' => 45,
            'rare' => 12,
            'epic' => 3,
            'legendary' => 0,
        ],
        'rare' => [
            'common' => 15,
            'uncommon' => 35,
            'rare' => 40,
            'epic' => 9,
            'legendary' => 1,
        ],
        'epic' => [
            'common' => 5,
            'uncommon' => 15,
            'rare' => 45,
            'epic' => 30,
            'legendary' => 5,
        ],
        'legendary' => [
            'common' => 0,
            'uncommon' => 5,
            'rare' => 25,
            'epic' => 45,
            'legendary' => 25,
        ],
    ],

    // Honor Titles Matrix
    'honor_titles' => [
        ['min_level' => 20, 'title' => 'Audiophile Legend'],
        ['min_level' => 15, 'title' => 'Frequency Maestro'],
        ['min_level' => 10, 'title' => 'Soundwave Artisan'],
        ['min_level' => 5, 'title' => 'Frequency Scout'],
        ['min_level' => 1, 'title' => 'Melody Novice'],
    ],

    // Evolution Milestone Windows (Starting directly from Cat)
    'evolution_milestones' => [
        'cat' => [
            'target_stage' => 'common',
            'min_day' => 3,
            'max_day' => 10,
            'base_chance' => 0.20,
            'daily_increment' => 0.15,
            'pool' => 'common',
            'exclude_skin' => 'Cat',
        ],
        'common' => [
            'target_stage' => 'uncommon',
            'min_day' => 12,
            'max_day' => 28,
            'base_chance' => 0.10,
            'daily_increment' => 0.10,
            'pool' => 'uncommon',
        ],
        'uncommon' => [
            'target_stage' => 'rare',
            'min_day' => 35,
            'max_day' => 65,
            'base_chance' => 0.05,
            'daily_increment' => 0.05,
            'pool' => 'rare',
        ],
        'rare' => [
            'target_stage' => 'epic',
            'min_day' => 75,
            'max_day' => 90,
            'base_chance' => 0.05,
            'daily_increment' => 0.05,
            'pool' => 'epic',
        ],
        'epic' => [
            'target_stage' => 'legendary',
            'min_day' => 100,
            'max_day' => 120,
            'base_chance' => 0.05,
            'daily_increment' => 0.05,
            'pool' => 'legendary',
        ],
    ],
];
