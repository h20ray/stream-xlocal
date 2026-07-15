<script setup lang="ts">
import { Link, usePage } from '@inertiajs/vue3';
import { Menu, Radio, X } from '@lucide/vue';
import { computed, ref } from 'vue';
import AppLogoIcon from '@/components/AppLogoIcon.vue';
import { usePlayerStore } from '@/composables/usePlayerStore';
import MiniPlayer from '@/layouts/front/MiniPlayer.vue';
import type { Auth } from '@/types/auth';


const page = usePage();
const { state: playerState } = usePlayerStore();

const isMobileMenuOpen = ref(false);

const auth = computed(() => page.props.auth as Auth | null);
const isLoggedIn = computed(() => !!auth.value?.user);
</script>

<template>
    <div class="relative flex min-h-screen flex-col bg-[#0a0a0f] text-white">
        <!-- Top Navbar -->
        <nav
            class="fixed top-0 right-0 left-0 z-40 border-b border-white/5 bg-black/60 backdrop-blur-xl"
        >
            <div class="mx-auto flex h-16 max-w-7xl items-center justify-between px-4 sm:px-6 lg:px-8">
                <!-- Logo -->
                <Link href="/" class="flex items-center gap-2">
                    <AppLogoIcon class="size-8" />
                    <span class="bg-gradient-to-r from-purple-400 to-blue-400 bg-clip-text text-lg font-bold text-transparent">
                        {{ $t('menu.platform') }}
                    </span>
                </Link>

                <!-- Desktop Nav -->
                <div class="hidden items-center gap-6 md:flex">
                    <Link
                        href="/"
                        class="text-sm font-medium text-white/70 transition-colors hover:text-white"
                    >
                        {{ $t('front.nav.home') }}
                    </Link>
                    <Link
                        href="/discover"
                        class="text-sm font-medium text-white/70 transition-colors hover:text-white"
                    >
                        {{ $t('front.nav.discover') }}
                    </Link>
                </div>

                <!-- Auth Buttons -->
                <div class="hidden items-center gap-3 md:flex">
                    <template v-if="!isLoggedIn">
                        <Link
                            href="/login"
                            class="text-sm font-medium text-white/70 transition-colors hover:text-white"
                        >
                            {{ $t('front.nav.login') }}
                        </Link>
                        <Link
                            href="/register"
                            class="rounded-full bg-gradient-to-r from-purple-600 to-blue-600 px-5 py-2 text-sm font-semibold text-white transition-all hover:from-purple-500 hover:to-blue-500 hover:shadow-lg hover:shadow-purple-500/25"
                        >
                            {{ $t('front.nav.register') }}
                        </Link>
                    </template>
                    <template v-else>
                        <Link
                            href="/dashboard"
                            class="rounded-full bg-white/10 px-5 py-2 text-sm font-medium text-white transition-colors hover:bg-white/20"
                        >
                            {{ $t('menu.dashboard') }}
                        </Link>
                    </template>
                </div>

                <!-- Mobile menu button -->
                <button
                    class="inline-flex items-center justify-center rounded-lg p-2 text-white/70 transition-colors hover:bg-white/10 hover:text-white md:hidden"
                    @click="isMobileMenuOpen = !isMobileMenuOpen"
                >
                    <Menu v-if="!isMobileMenuOpen" class="size-5" />
                    <X v-else class="size-5" />
                </button>
            </div>

            <!-- Mobile Nav -->
            <Transition
                enter-active-class="transition duration-200 ease-out"
                enter-from-class="opacity-0 -translate-y-2"
                enter-to-class="opacity-100 translate-y-0"
                leave-active-class="transition duration-150 ease-in"
                leave-from-class="opacity-100 translate-y-0"
                leave-to-class="opacity-0 -translate-y-2"
            >
                <div
                    v-if="isMobileMenuOpen"
                    class="border-t border-white/5 bg-black/90 backdrop-blur-xl md:hidden"
                >
                    <div class="space-y-1 px-4 py-4">
                        <Link
                            href="/"
                            class="block rounded-lg px-3 py-2 text-sm font-medium text-white/70 transition-colors hover:bg-white/10 hover:text-white"
                            @click="isMobileMenuOpen = false"
                        >
                            {{ $t('front.nav.home') }}
                        </Link>
                        <Link
                            href="/discover"
                            class="block rounded-lg px-3 py-2 text-sm font-medium text-white/70 transition-colors hover:bg-white/10 hover:text-white"
                            @click="isMobileMenuOpen = false"
                        >
                            {{ $t('front.nav.discover') }}
                        </Link>
                        <template v-if="!isLoggedIn">
                            <Link
                                href="/login"
                                class="block rounded-lg px-3 py-2 text-sm font-medium text-white/70 transition-colors hover:bg-white/10 hover:text-white"
                                @click="isMobileMenuOpen = false"
                            >
                                {{ $t('front.nav.login') }}
                            </Link>
                            <Link
                                href="/register"
                                class="block rounded-lg bg-gradient-to-r from-purple-600 to-blue-600 px-3 py-2 text-center text-sm font-semibold text-white"
                                @click="isMobileMenuOpen = false"
                            >
                                {{ $t('front.nav.register') }}
                            </Link>
                        </template>
                        <template v-else>
                            <Link
                                href="/dashboard"
                                class="block rounded-lg px-3 py-2 text-sm font-medium text-white/70 transition-colors hover:bg-white/10 hover:text-white"
                                @click="isMobileMenuOpen = false"
                            >
                                {{ $t('menu.dashboard') }}
                            </Link>
                        </template>
                    </div>
                </div>
            </Transition>
        </nav>

        <!-- Main Content -->
        <main class="flex-1 pt-16" :class="{ 'pb-20': playerState.station }">
            <slot />
        </main>

        <!-- Footer -->
        <footer
            class="border-t border-white/5 bg-black/40"
            :class="{ 'pb-20': playerState.station }"
        >
            <div class="mx-auto max-w-7xl px-4 py-12 sm:px-6 lg:px-8">
                <div class="flex flex-col items-center justify-between gap-6 md:flex-row">
                    <div class="flex items-center gap-2">
                        <Radio class="size-5 text-purple-400" />
                        <span class="text-sm font-medium text-white/50">
                            {{ $t('front.footer.copyright', { year: new Date().getFullYear() }) }}
                        </span>
                    </div>
                    <div class="flex items-center gap-6">
                        <Link
                            href="/about"
                            class="text-sm text-white/40 transition-colors hover:text-white/70"
                        >
                            {{ $t('front.footer.about') }}
                        </Link>
                        <Link
                            href="/privacy"
                            class="text-sm text-white/40 transition-colors hover:text-white/70"
                        >
                            {{ $t('front.footer.privacy') }}
                        </Link>
                        <Link
                            href="/terms"
                            class="text-sm text-white/40 transition-colors hover:text-white/70"
                        >
                            {{ $t('front.footer.terms') }}
                        </Link>
                        <Link
                            href="/contact"
                            class="text-sm text-white/40 transition-colors hover:text-white/70"
                        >
                            {{ $t('front.footer.contact') }}
                        </Link>
                    </div>
                </div>
            </div>
        </footer>

        <!-- Mini Player -->
        <MiniPlayer v-if="playerState.station" />
    </div>
</template>
