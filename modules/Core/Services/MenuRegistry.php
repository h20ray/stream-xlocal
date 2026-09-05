<?php

namespace Modules\Core\Services;

class MenuRegistry
{
    /**
     * Holds registered menu groups and their items.
     *
     * @var array<string, array<int, array<string, mixed>>>
     */
    protected array $groups = [];

    /**
     * Display metadata per group: the group label translation key and an icon
     * key resolved to a component on the frontend.
     *
     * @var array<string, array{label: string, icon: string|null}>
     */
    protected array $groupMeta = [];

    /**
     * Explicit sort order for each group (lower values render first).
     *
     * @var array<string, int>
     */
    protected array $groupOrder = [];

    /**
     * Registration sequence of each group, used as a stable tiebreaker for
     * groups that share the same explicit order.
     *
     * @var array<string, int>
     */
    protected array $groupSequence = [];

    /**
     * Define the display metadata and sort position of a menu group. Calling
     * this is optional; a group registered without it defaults to the
     * `{key}.admin.title` label, no icon, and its registration sequence.
     *
     * @param  string  $groupKey  Key identifying the group (e.g., 'radio', 'settings')
     * @param  string  $label  Translation key for the group label
     * @param  string|null  $icon  Icon key resolved to a lucide component on the frontend
     * @param  int|null  $order  Explicit sort priority for the group (lower first)
     */
    public function group(string $groupKey, string $label, ?string $icon = null, ?int $order = null): void
    {
        if (! isset($this->groups[$groupKey])) {
            $this->groups[$groupKey] = [];
            $this->groupSequence[$groupKey] = count($this->groupSequence);
            $this->groupOrder[$groupKey] = $order ?? $this->groupSequence[$groupKey] + 1;
        } elseif ($order !== null) {
            $this->groupOrder[$groupKey] = $order;
        }

        $this->groupMeta[$groupKey] = ['label' => $label, 'icon' => $icon];
    }

    /**
     * Register an item within a specific menu group.
     *
     * @param  string  $groupKey  Key identifying the group (e.g., 'radio', 'settings')
     * @param  array<string, mixed>  $item  Config array containing 'title', 'route', etc.
     */
    public function register(string $groupKey, array $item): void
    {
        if (! isset($this->groups[$groupKey])) {
            $this->groups[$groupKey] = [];
            $this->groupSequence[$groupKey] = count($this->groupSequence);

            // Fall back to the registration sequence so later-registered groups
            // sort after earlier ones instead of colliding with an explicit
            // order of 0.
            $this->groupOrder[$groupKey] = $this->groupSequence[$groupKey] + 1;
        }

        $this->groups[$groupKey][] = $item;
    }

    /**
     * @return array<string, array{label: string, icon: string|null, items: array<int, array<string, mixed>>}>
     */
    public function getGroups(): array
    {
        $groups = array_filter(
            $this->groups,
            fn (array $items): bool => $items !== [],
        );
        $groupOrder = $this->groupOrder;
        $groupSequence = $this->groupSequence;

        uksort($groups, function (string $a, string $b) use ($groupOrder, $groupSequence): int {
            $orderA = $groupOrder[$a] ?? 0;
            $orderB = $groupOrder[$b] ?? 0;

            if ($orderA !== $orderB) {
                return $orderA <=> $orderB;
            }

            return ($groupSequence[$a] ?? 0) <=> ($groupSequence[$b] ?? 0);
        });

        $resolved = [];
        foreach ($groups as $groupKey => $items) {
            $resolved[$groupKey] = [
                'label' => $this->groupMeta[$groupKey]['label'] ?? $groupKey.'.admin.title',
                'icon' => $this->groupMeta[$groupKey]['icon'] ?? null,
                'items' => array_map(function ($item) {
                    if (isset($item['route'])) {
                        $item['url'] = route($item['route']);
                        unset($item['route']);
                    }

                    return $item;
                }, $items),
            ];
        }

        return $resolved;
    }
}
