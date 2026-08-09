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
     * Register an item within a specific menu group.
     *
     * @param  string  $groupKey  Key identifying the group (e.g., 'radio', 'settings')
     * @param  array<string, mixed>  $item  Config array containing 'title', 'href', 'active_pattern', etc.
     * @param  int|null  $order  Explicit sort priority for the group (lower first). When null, the group keeps
     *                           its registration sequence, so groups registered later render after earlier ones
     *                           instead of colliding with an explicit order 0.
     */
    public function register(string $groupKey, array $item, ?int $order = null): void
    {
        if (! isset($this->groups[$groupKey])) {
            $this->groups[$groupKey] = [];
            $this->groupSequence[$groupKey] = count($this->groupSequence);

            // An explicit order wins; otherwise fall back to the registration
            // sequence so later-registered groups sort after earlier ones.
            $this->groupOrder[$groupKey] = $order ?? $this->groupSequence[$groupKey] + 1;
        }

        $this->groups[$groupKey][] = $item;
    }

    public function getGroups(): array
    {
        $groups = $this->groups;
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
            $resolved[$groupKey] = array_map(function ($item) {
                if (isset($item['route'])) {
                    $item['url'] = route($item['route']);
                    unset($item['route']);
                }

                return $item;
            }, $items);
        }

        return $resolved;
    }
}
