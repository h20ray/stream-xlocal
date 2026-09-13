<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3';
import { ArrowLeft, FileText } from '@lucide/vue';
import { useI18n } from 'vue-i18n';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';

const { t } = useI18n();
</script>

<template>
    <Head :title="t('front.footer.terms')">
        <meta name="description" :content="t('front.meta.terms_description')" />
    </Head>

    <div class="mx-auto max-w-4xl space-y-6">
        <div class="flex items-center gap-3">
            <Button as-child variant="ghost" size="sm">
                <Link href="/">
                    <ArrowLeft class="mr-1 size-4" />
                    {{ t('front.nav.home') }}
                </Link>
            </Button>
        </div>

        <Card>
            <CardHeader class="border-b">
                <div class="flex items-center gap-3">
                    <div
                        class="flex size-10 items-center justify-center rounded-lg bg-primary/10 text-primary"
                    >
                        <FileText class="size-6" />
                    </div>
                    <div>
                        <CardTitle class="text-2xl font-bold">
                            {{ t('front.footer.terms') }}
                        </CardTitle>
                        <p class="text-xs text-muted-foreground">
                            xLocal (https://xlocal.id) &bull; Last updated:
                            September 2026
                        </p>
                    </div>
                </div>
            </CardHeader>
            <CardContent
                class="prose prose-neutral dark:prose-invert max-w-none space-y-6 pt-6 text-sm leading-relaxed text-foreground"
            >
                <section class="space-y-2">
                    <h2 class="text-base font-semibold text-foreground">
                        1. Acceptance of Terms
                    </h2>
                    <p class="text-muted-foreground">
                        By accessing or using <strong>xLocal</strong> ("the
                        Service"), available at
                        <a
                            href="https://xlocal.id"
                            class="text-primary hover:underline"
                            >https://xlocal.id</a
                        >, you agree to be bound by these Terms of Service
                        ("Terms"). If you do not agree with any part of these
                        Terms, you must not use our website or services.
                    </p>
                </section>

                <section class="space-y-2">
                    <h2 class="text-base font-semibold text-foreground">
                        2. Description of the Service
                    </h2>
                    <p class="text-muted-foreground">
                        xLocal is an online audio streaming and discovery
                        platform that connects listeners to live radio stations,
                        broadcasts, and regional audio programming across
                        Indonesia and beyond, alongside gamified reward
                        features.
                    </p>
                </section>

                <section class="space-y-2">
                    <h2 class="text-base font-semibold text-foreground">
                        3. User Accounts & Google Sign-In
                    </h2>
                    <p class="text-muted-foreground">
                        To access certain features (such as tracking favorites,
                        earning listening rewards, and saving preferences), you
                        may create an account directly or sign in through your
                        Google account. You agree to:
                    </p>
                    <ul class="list-disc space-y-1 pl-5 text-muted-foreground">
                        <li>
                            Provide accurate and complete information during
                            registration.
                        </li>
                        <li>
                            Maintain the confidentiality of your login
                            credentials.
                        </li>
                        <li>
                            Accept responsibility for all activities that occur
                            under your account.
                        </li>
                    </ul>
                </section>

                <section class="space-y-2">
                    <h2 class="text-base font-semibold text-foreground">
                        4. Acceptable Use Policy
                    </h2>
                    <p class="text-muted-foreground">You agree not to:</p>
                    <ul class="list-disc space-y-1 pl-5 text-muted-foreground">
                        <li>
                            Use automated scripts, bots, or scrapers to
                            artificially inflate listening time, exploit reward
                            mechanisms, or overload our infrastructure.
                        </li>
                        <li>
                            Interfere with, disrupt, or compromise the security
                            or functionality of our audio delivery systems.
                        </li>
                        <li>
                            Attempt to decompile, reverse-engineer, or
                            circumvent any security controls of the platform.
                        </li>
                        <li>
                            Use the platform for any illegal, infringing, or
                            unauthorized purpose.
                        </li>
                    </ul>
                </section>

                <section class="space-y-2">
                    <h2 class="text-base font-semibold text-foreground">
                        5. Intellectual Property & Broadcast Content
                    </h2>
                    <p class="text-muted-foreground">
                        All third-party audio streams, station logos, artist
                        names, and broadcast media played through xLocal belong
                        to their respective radio broadcasters, copyright
                        owners, and licensed distributors. xLocal operates as an
                        intermediary discovery player and directory. The xLocal
                        brand, website layout, original software, and user
                        interface elements are owned by xLocal and protected by
                        applicable copyright and intellectual property laws.
                    </p>
                </section>

                <section class="space-y-2">
                    <h2 class="text-base font-semibold text-foreground">
                        6. Disclaimer of Warranties
                    </h2>
                    <p class="text-muted-foreground">
                        The Service and all audio streaming feeds are provided
                        on an "AS IS" and "AS AVAILABLE" basis without
                        warranties of any kind, either express or implied. We do
                        not guarantee uninterrupted availability, stream audio
                        quality, or constant connectivity of individual radio
                        stations.
                    </p>
                </section>

                <section class="space-y-2">
                    <h2 class="text-base font-semibold text-foreground">
                        7. Limitation of Liability
                    </h2>
                    <p class="text-muted-foreground">
                        To the maximum extent permitted by applicable law,
                        xLocal and its operators shall not be liable for any
                        indirect, incidental, special, consequential, or
                        punitive damages resulting from your access to or
                        inability to access the Service.
                    </p>
                </section>

                <section class="space-y-2">
                    <h2 class="text-base font-semibold text-foreground">
                        8. Modifications to Terms
                    </h2>
                    <p class="text-muted-foreground">
                        We reserve the right to modify or replace these Terms at
                        any time. Changes become effective immediately upon
                        posting to https://xlocal.id/terms. Continued use of the
                        Service following any updates indicates acceptance of
                        the revised Terms.
                    </p>
                </section>

                <section class="space-y-2">
                    <h2 class="text-base font-semibold text-foreground">
                        9. Contact Information
                    </h2>
                    <p class="text-muted-foreground">
                        For any questions regarding these Terms of Service,
                        please reach out to us at:
                    </p>
                    <p class="font-medium text-foreground">
                        Email:
                        <a
                            href="mailto:support@xlocal.id"
                            class="text-primary hover:underline"
                            >support@xlocal.id</a
                        ><br />
                        Website:
                        <a
                            href="https://xlocal.id"
                            class="text-primary hover:underline"
                            >https://xlocal.id</a
                        >
                    </p>
                </section>
            </CardContent>
        </Card>
    </div>
</template>
