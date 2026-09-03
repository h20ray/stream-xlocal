<script setup lang="ts">
import { Download } from '@lucide/vue';
import {
    SidebarGroup,
    SidebarGroupContent,
    SidebarMenu,
    SidebarMenuButton,
    SidebarMenuItem,
} from '@/components/ui/sidebar';
import { usePwaInstall } from '@/composables/usePwaInstall';

const { isInstallable, install } = usePwaInstall();
</script>

<template>
    <SidebarGroup
        v-if="isInstallable"
        class="group-data-[collapsible=icon]:p-0"
    >
        <SidebarGroupContent>
            <SidebarMenu>
                <!-- PWA Install option (when installable) -->
                <SidebarMenuItem>
                    <SidebarMenuButton
                        :tooltip="$t('settings.pwa.install_app')"
                        @click="install"
                    >
                        <Download />
                        <span>{{ $t('settings.pwa.install_app') }}</span>
                    </SidebarMenuButton>
                </SidebarMenuItem>
            </SidebarMenu>
        </SidebarGroupContent>
    </SidebarGroup>
</template>
