<?php

namespace Tests\Unit\Core;

use Modules\Core\Services\MenuRegistry;
use Tests\TestCase;

class MenuRegistryTest extends TestCase
{
    public function test_groups_are_returned_in_explicit_order(): void
    {
        $registry = new MenuRegistry;

        $registry->group('banner', label: 'banner.admin.title', order: 2);
        $registry->register('banner', ['title' => 'Banner', 'url' => '/admin/banner']);
        $registry->group('radio', label: 'radio.admin.title', order: 1);
        $registry->register('radio', ['title' => 'Radio', 'url' => '/admin/radio']);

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

        $registry->register('radio', ['title' => 'Stations', 'url' => '/admin/radio/stations']);
        $registry->register('radio', ['title' => 'Settings', 'url' => '/admin/radio/settings']);

        $groups = $registry->getGroups();

        $this->assertSame(
            ['Stations', 'Settings'],
            array_column($groups['radio']['items'], 'title'),
        );
    }

    public function test_group_meta_defaults_to_key_derived_label_without_icon(): void
    {
        $registry = new MenuRegistry;

        $registry->register('radio', ['title' => 'Stations', 'url' => '/admin/radio/stations']);

        $groups = $registry->getGroups();

        $this->assertSame('radio.admin.title', $groups['radio']['label']);
        $this->assertNull($groups['radio']['icon']);
    }

    public function test_group_meta_carries_label_and_icon(): void
    {
        $registry = new MenuRegistry;

        $registry->group('settings', label: 'menu.settings', icon: 'settings', order: 10);
        $registry->register('settings', ['title' => 'menu.users', 'url' => '/admin/users']);

        $groups = $registry->getGroups();

        $this->assertSame('menu.settings', $groups['settings']['label']);
        $this->assertSame('settings', $groups['settings']['icon']);
    }

    public function test_empty_groups_are_not_returned(): void
    {
        $registry = new MenuRegistry;

        $registry->group('settings', label: 'menu.settings', icon: 'settings', order: 10);
        $registry->register('radio', ['title' => 'Stations', 'url' => '/admin/radio/stations']);

        $this->assertSame(['radio'], array_keys($registry->getGroups()));
    }

    public function test_group_called_after_register_updates_order(): void
    {
        $registry = new MenuRegistry;

        // Register settings before declaring its group order
        $registry->register('settings', ['title' => 'Users', 'url' => '/admin/users']);
        $registry->register('radio', ['title' => 'Stations', 'url' => '/admin/radio/stations']);

        // Now declare group metadata with explicit orders (radio first, settings second)
        $registry->group('settings', label: 'menu.settings', order: 10);
        $registry->group('radio', label: 'radio.admin.title', order: 1);

        $this->assertSame(['radio', 'settings'], array_keys($registry->getGroups()));
    }
}
