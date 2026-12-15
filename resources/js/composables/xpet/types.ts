export interface XPetOutfit {
    skin: string;
    hat: string | null;
    emote: string | null;
    emotes?: string[];
}

export interface XPetDailyMilestone {
    tier: string;
    target_seconds: number;
    reward_coins: number;
    reward_exp: number;
    is_completed: boolean;
    is_claimed: boolean;
    can_claim: boolean;
}

export interface XPetDailyQuest {
    target_seconds: number;
    listened_today_seconds?: number;
    progress_seconds?: number;
    progress_percentage?: number;
    percentage?: number;
    is_achieved?: boolean;
    is_completed?: boolean;
    is_claimed: boolean;
    can_claim?: boolean;
    reward_coins: number;
    reward_exp: number;
    claimable_count?: number;
    milestones?: XPetDailyMilestone[];
}

export interface XPetEvolutionProgress {
    current_stage: string;
    next_stage: string | null;
    min_day: number | null;
    max_day: number | null;
    current_chance: number;
    days_until_window: number;
    days_until_guaranteed: number;
    is_max_stage: boolean;
}

export interface XPetPendingEvolution {
    from_stage: string;
    to_stage: string;
    unlocked_skin: string;
    bonus_exp: number;
    bonus_coins: number;
    evolved_at: string;
}

export interface XPetCollectionStats {
    skins: {
        owned: number;
        total: number;
        by_rarity: Record<string, { owned: number; total: number }>;
    };
    accessories: { owned: number; total: number };
    emotes: { owned: number; total: number };
    overall_percentage: number;
}

export interface XPetGachaConfig {
    prices: Record<string, number>;
    refunds: Record<string, number>;
    weights?: Record<string, Record<string, number>>;
    pity_thresholds?: Record<string, number>;
    pity?: Record<string, number>;
}

export interface XPetData {
    id: number;
    is_enabled: boolean;
    pet_name: string;
    custom_bubble: string | null;
    special_title: string | null;
    honor_title: string;
    current_streak: number;
    longest_streak: number;
    total_exp: number;
    coins: number;
    level: number;
    stage: string;
    flame_tier: number;
    exp_current_level: number;
    exp_next_level: number;
    level_progress_percentage: number;
    can_interact_today: boolean;
    mood: number;
    interaction_count_today: number;
    max_rewarded_pats?: number;
    has_hatched: boolean;
    evolution_progress?: XPetEvolutionProgress;
    pending_evolution?: XPetPendingEvolution | null;
    outfits: XPetOutfit;
    unlocked_skins: string[];
    unlocked_accessories: string[];
    unlocked_emotes: string[];
    gacha_duplicates: Record<string, number>;
    item_stocks: Record<string, number>;
    item_prices: Record<string, number>;
    item_min_streaks?: Record<string, number>;
    gacha_config: XPetGachaConfig;
    daily_quest: XPetDailyQuest;
    collection_stats?: XPetCollectionStats;
}

export interface FetchPetDataResult {
    data: XPetData | null;
    error: string | null;
}

export interface XPetInteractResult {
    success: boolean;
    expGained: number;
    exp_gained: number;
    coinsGained: number;
    coins_gained: number;
    leveledUp: boolean;
    leveled_up: boolean;
    mood: number;
    interaction_count_today: number;
    max_rewarded_pats: number;
    quote: string;
}

export interface XPetQuestClaimResult {
    success: boolean;
    message?: string;
    tier?: string;
    coins_gained?: number;
    exp_gained?: number;
    leveled_up?: boolean;
}

export interface XPetHatchResult {
    success: boolean;
    welcome_coins: number;
    already_hatched: boolean;
    message?: string;
}
