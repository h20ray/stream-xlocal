<?php

/**
 * xLocal Pokémon TCG Engine - Data Import Command
 *
 * @author     Andoru Ray <https://xlocal.id>
 * @copyright  (c) xLocal. All rights reserved.
 */

namespace Modules\Ptcg\Console\Commands;

use Illuminate\Console\Command;
use Modules\Ptcg\Models\Card;
use Modules\Ptcg\Models\Expansion;
use Modules\Ptcg\Models\Pack;

class ImportPokemonDataCommand extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'xlocal:ptcg-import {--dataset= : Custom path to dataset} {--skip-assets : Skip copying image assets}';

    protected $description = 'xLocal PTCG Engine: Import Pokémon TCG Pocket expansions, packs, cards, and assets.';

    public function handle(): int
    {
        $datasetPath = $this->option('dataset')
            ?: config('xlocal-ptcg.import_dataset') ?: null;

        if (! $datasetPath) {
            $this->error('No dataset path configured. Set PTCG_DATASET_PATH in .env or pass --dataset=<path>.');

            return self::FAILURE;
        }

        if (! is_dir($datasetPath)) {
            $bundledDataset = dirname(__DIR__, 2).DIRECTORY_SEPARATOR.'Resources'.DIRECTORY_SEPARATOR.'dataset';
            $usesBundledDefault = ! $this->option('dataset') && $datasetPath === $bundledDataset;

            if (! $usesBundledDefault) {
                $this->error("Dataset path not found at {$datasetPath}");

                return self::FAILURE;
            }

            $this->warn('Pokémon TCG dataset is not bundled. The catalog stays empty until you pass --dataset or set PTCG_DATASET_PATH.');

            return self::SUCCESS;
        }

        $this->info('Starting xLocal Pokémon TCG Pocket dataset import...');

        // 1. Import Expansions and Packs
        $expansionsFile = $datasetPath.DIRECTORY_SEPARATOR.'data'.DIRECTORY_SEPARATOR.'v5'.DIRECTORY_SEPARATOR.'expansions.json';
        $expansionsJson = file_exists($expansionsFile) ? file_get_contents($expansionsFile) : false;

        if ($expansionsJson !== false) {
            $expansionsData = json_decode($expansionsJson, true) ?: [];
            $this->info('Importing '.count($expansionsData).' expansions...');

            foreach ($expansionsData as $exp) {
                Expansion::updateOrCreate(
                    ['id' => $exp['id']],
                    [
                        'name' => $exp['name'],
                        'release_date' => $exp['release_date'] ?? null,
                        'total_cards' => $exp['total_cards'] ?? 0,
                        'cards_url' => $exp['cards_url'] ?? null,
                    ]
                );

                if (! empty($exp['packs'])) {
                    foreach ($exp['packs'] as $pack) {
                        $packImageName = ! empty($pack['image']) ? basename($pack['image']) : null;
                        if (! $packImageName) {
                            if (file_exists($datasetPath.DIRECTORY_SEPARATOR.'images'.DIRECTORY_SEPARATOR.'webp'.DIRECTORY_SEPARATOR.'packs'.DIRECTORY_SEPARATOR.$pack['id'].'.webp')) {
                                $packImageName = $pack['id'].'.webp';
                            } elseif ($exp['id'] === 'pa') {
                                $packImageName = 'promo-a.webp';
                            } elseif ($exp['id'] === 'pb') {
                                $packImageName = 'promo-b.webp';
                            } else {
                                $packImageName = $pack['id'].'.webp';
                            }
                        }

                        $packImagePath = '/images/webp/packs/'.ltrim($packImageName, '/');

                        Pack::updateOrCreate(
                            ['id' => $pack['id']],
                            [
                                'expansion_id' => $exp['id'],
                                'name' => $pack['name'],
                                'image' => $packImagePath,
                                'image_png' => ! empty($pack['image_png']) ? '/images/webp/packs/'.basename($pack['image_png']) : null,
                            ]
                        );
                    }
                }
            }
        }

        // 2. Import Cards
        $v5Dir = $datasetPath.DIRECTORY_SEPARATOR.'data'.DIRECTORY_SEPARATOR.'v5';
        $cardFiles = glob($v5Dir.DIRECTORY_SEPARATOR.'*'.DIRECTORY_SEPARATOR.'*.json') ?: [];
        $this->info('Found '.count($cardFiles).' card JSON files to import.');

        // Expand case: each set has {set}.json and {set}.min.json — dedupe to the
        // plain file per set, keep subdirectory so per-set card dirs resolve.
        $seenSets = [];
        $cardFiles = array_values(array_filter($cardFiles, static function (string $file) use (&$seenSets): bool {
            $base = basename($file);
            $set = basename(dirname($file));
            if ($base === $set.'.min.json' || isset($seenSets[$set])) {
                return false;
            }
            $seenSets[$set] = true;

            return true;
        }));

        if ($cardFiles !== []) {
            $this->info('Importing '.count($cardFiles).' card set files.');

            $count = 0;
            foreach ($cardFiles as $file) {
                $cardJson = file_get_contents($file);

                if ($cardJson === false) {
                    continue;
                }

                $cardData = json_decode($cardJson, true);

                if (! is_array($cardData)) {
                    continue;
                }

                $count += $this->importCardSet($cardData);
            }

            $this->info("Imported/Updated {$count} cards successfully.");
        }

        // 3. Copy Images to public/images if not skipped
        if (! $this->option('skip-assets')) {
            $this->copyAssets($datasetPath);
        }

        $this->info('xLocal Pokémon TCG Pocket import completed successfully!');

        return self::SUCCESS;
    }

    /**
     * Import a single set's card JSON (list of card objects) into the DB.
     *
     * @param  array<mixed>  $cardData
     */
    protected function importCardSet(array $cardData): int
    {
        $count = 0;

        foreach ($cardData as $card) {
            if (empty($card['id'])) {
                continue;
            }

            $imageWebp = $this->imageUrlToPath(isset($card['image']) && is_string($card['image']) ? $card['image'] : null, 'cards');
            $imagePng = $this->imageUrlToPath(isset($card['image_png']) && is_string($card['image_png']) ? $card['image_png'] : null, 'cards');

            Card::updateOrCreate(
                ['id' => $card['id']],
                [
                    'name' => $card['name'],
                    'set_code' => $card['set_code'] ?? ($card['expansion']['id'] ?? 'a1'),
                    'set_name' => $card['set_name'] ?? ($card['expansion']['name'] ?? 'Genetic Apex'),
                    'pack' => $card['pack'] ?? null,
                    'release_date' => $card['release_date'] ?? null,
                    'type' => $card['type'] ?? 'Pokémon',
                    'subtype' => $card['subtype'] ?? null,
                    'stage' => $card['stage'] ?? null,
                    'evolves_from' => $card['evolves_from'] ?? null,
                    'rarity' => $card['rarity'] ?? null,
                    'pack_points' => $card['pack_points'] ?? null,
                    'ex' => (bool) ($card['ex'] ?? false),
                    'mega' => (bool) ($card['mega'] ?? false),
                    'shiny' => (bool) ($card['shiny'] ?? false),
                    'special_tags' => $card['special_tags'] ?? null,
                    'art_style' => $card['art_style'] ?? null,
                    'health' => isset($card['health']) ? (int) $card['health'] : null,
                    'retreat' => isset($card['retreat']) ? (int) $card['retreat'] : null,
                    'weakness' => $card['weakness'] ?? null,
                    'ability' => $card['ability'] ?? null,
                    'attacks' => $card['attacks'] ?? null,
                    'card_text' => $card['card_text'] ?? null,
                    'flavour_text' => $card['flavour_text'] ?? null,
                    'artist' => $card['artist'] ?? null,
                    'deck_builder_nr' => isset($card['deck_builder_nr']) ? (int) $card['deck_builder_nr'] : null,
                    'image' => $imageWebp,
                    'image_png' => $imagePng,
                    'alternate_versions' => $card['alternate_versions'] ?? null,
                ]
            );

            $count++;
        }

        return $count;
    }

    /**
     * Convert a dataset image URL (https://.../images/webp/cards/a1/001.webp)
     * into the local web path served from /images/, preserving subdirectories.
     */
    protected function imageUrlToPath(?string $url, string $kind): ?string
    {
        if (! $url) {
            return null;
        }

        $pos = strpos($url, '/images/');

        return $pos === false ? null : substr($url, $pos);
    }

    protected function copyAssets(string $datasetPath): void
    {
        $this->info('Copying image assets to public directory...');

        $this->copyWebpTree(
            $datasetPath.DIRECTORY_SEPARATOR.'images'.DIRECTORY_SEPARATOR.'webp'.DIRECTORY_SEPARATOR.'cards',
            public_path('images/webp/cards'),
            'card'
        );

        $this->copyWebpTree(
            $datasetPath.DIRECTORY_SEPARATOR.'images'.DIRECTORY_SEPARATOR.'webp'.DIRECTORY_SEPARATOR.'packs',
            public_path('images/webp/packs'),
            'pack'
        );
    }

    /**
     * Recursively copy a *.webp tree into a public directory, preserving
     * relative subdirectories (e.g. cards/{set}/001.webp).
     */
    protected function copyWebpTree(string $source, string $dest, string $label): void
    {
        if (! is_dir($source)) {
            $this->warn('Image source not found, skipping: '.$source);

            return;
        }

        // Guard against the destination living inside the source tree (e.g. the
        // bundled dataset being copied while public/ is a sibling of the module):
        // copying into a subtree of the source would recurse forever.
        $realSource = realpath($source);
        $realDest = realpath($dest);

        if ($realSource === false || $realDest === false) {
            $this->warn('Image source or destination missing, skipping: '.$source.' -> '.$dest);

            return;
        }

        if ($realDest !== $realSource && str_starts_with($realDest.DIRECTORY_SEPARATOR, $realSource.DIRECTORY_SEPARATOR)) {
            $this->warn('Destination is inside the image source tree, skipping to avoid recursive copy: '.$dest);

            return;
        }

        $iterator = new \RecursiveIteratorIterator(
            new \RecursiveDirectoryIterator($source, \FilesystemIterator::SKIP_DOTS),
            \RecursiveIteratorIterator::SELF_FIRST
        );

        $copied = 0;

        foreach ($iterator as $file) {
            if (! $file->isFile() || strtolower($file->getExtension()) !== 'webp') {
                continue;
            }

            $relative = substr($file->getPathname(), strlen(rtrim($source, DIRECTORY_SEPARATOR)) + 1);
            $target = $dest.DIRECTORY_SEPARATOR.$relative;

            if (! is_dir(dirname($target))) {
                mkdir(dirname($target), 0755, true);
            }

            if (! file_exists($target)) {
                copy($file->getPathname(), $target);
                $copied++;
            }
        }

        $this->info("Copied {$copied} {$label} images.");
    }
}
