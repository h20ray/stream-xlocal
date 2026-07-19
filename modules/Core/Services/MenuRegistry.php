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
     * Register an item within a specific menu group.
     *
     * @param  string  $groupKey  Key identifying the group (e.g., 'radio', 'settings')
     * @param  array<string, mixed>  $item  Config array containing 'title', 'href', 'active_pattern', etc.
     */
    public function register(string $groupKey, array $item): void
    {
        if (! isset($this->groups[$groupKey])) {
            $this->groups[$groupKey] = [];
        }

        $this->groups[$groupKey][] = $item;
    }

    public function getGroups(): array
    {
        $resolved = [];
        foreach ($this->groups as $groupKey => $items) {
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
