<?php

namespace Tests\Unit\Core;

use Modules\Core\Services\MenuRegistry;
use Tests\TestCase;

class MenuRegistryTest extends TestCase
{
    public function test_groups_are_returned_in_explicit_order(): void
    {
        $registry = new MenuRegistry;

        $registry->register('banner', ['title' => 'Banner', 'url' => '/admin/banner'], 2);
        $registry->register('radio', ['title' => 'Radio', 'url' => '/admin/radio'], 1);

        $this->assertSame(['radio', 'banner'], array_keys($registry->getGroups()));
    }

    public function test_groups_without_explicit_order_keep_registration_order(): void
    {
        $registry = new MenuRegistry;

        $registry->register('banner', ['title' => 'Banner', 'url' => '/admin/banner']);
        $registry->register('radio', ['title' => 'Radio', 'url' => '/admin/radio']);

        $this->assertSame(['banner', 'radio'], array_keys($registry->getGroups()));
    }

    public function test_items_within_a_group_keep_registration_order(): void
    {
        $registry = new MenuRegistry;

        $registry->register('radio', ['title' => 'Stations', 'url' => '/admin/radio/stations'], 1);
        $registry->register('radio', ['title' => 'Settings', 'url' => '/admin/radio/settings'], 1);

        $groups = $registry->getGroups();

        $this->assertSame(
            ['Stations', 'Settings'],
            array_column($groups['radio'], 'title'),
        );
    }
}
