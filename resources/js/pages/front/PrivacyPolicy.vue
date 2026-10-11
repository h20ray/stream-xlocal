<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3';
import { ArrowLeft, ShieldCheck } from '@lucide/vue';
import { useI18n } from 'vue-i18n';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';

const { t } = useI18n();
</script>

<template>
    <Head :title="t('front.footer.privacy')">
        <meta
            name="description"
            :content="t('front.meta.privacy_description')"
        />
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
                        <ShieldCheck class="size-6" />
                    </div>
                    <div>
                        <CardTitle class="text-2xl font-bold">
                            {{ t('front.footer.privacy') }}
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
                        1. Introduction
                    </h2>
                    <p class="text-muted-foreground">
                        Welcome to <strong>xLocal</strong> ("we", "our", or
                        "us"), accessible at
                        <a
                            href="https://xlocal.id"
                            class="text-primary hover:underline"
                            >https://xlocal.id</a
                        >. We are committed to protecting your privacy and
                        ensuring that your personal data is handled securely and
                        transparently. This Privacy Policy describes how we
                        collect, use, and protect your information when you use
                        our radio streaming platform and related services.
                    </p>
                </section>

                <section class="space-y-2">
                    <h2 class="text-base font-semibold text-foreground">
                        2. Information We Collect
                    </h2>
                    <p class="text-muted-foreground">
                        We may collect the following types of information:
                    </p>
                    <ul class="list-disc space-y-1 pl-5 text-muted-foreground">
                        <li>
                            <strong>Account Information:</strong> When you
                            register or log in (including via Google OAuth), we
                            receive your name, email address, profile avatar
                            URL, and unique account identifier.
                        </li>
                        <li>
                            <strong>Listening & Activity Data:</strong> Radio
                            stations you listen to, favorited stations, and
                            listening durations recorded for reward XP or
                            streaks.
                        </li>
                        <li>
                            <strong
                                >Technical & Geolocation Information:</strong
                            >
                            Your IP address (used to infer approximate location
                            such as city or province to deliver nearby radio
                            stations), browser type, and operating system.
                        </li>
                    </ul>
                </section>

                <section class="space-y-2">
                    <h2 class="text-base font-semibold text-foreground">
                        3. Google OAuth & User Data Policy
                    </h2>
                    <p class="text-muted-foreground">
                        xLocal provides an optional feature allowing you to sign
                        in using your Google Account. When you sign in with
                        Google:
                    </p>
                    <ul class="list-disc space-y-1 pl-5 text-muted-foreground">
                        <li>
                            We request access only to your standard basic
                            profile information (<code>email</code>,
                            <code>profile</code>, and <code>openid</code>).
                        </li>
                        <li>
                            We use this information solely to authenticate your
                            identity, create or link your xLocal user account,
                            and display your name and profile picture.
                        </li>
                        <li>
                            We <strong>do not</strong> sell, rent, or transfer
                            your Google user data to third-party advertisers or
                            data brokers.
                        </li>
                        <li>
                            We do not use Google user data to train generalized
                            AI or machine learning models.
                        </li>
                    </ul>
                </section>

                <section class="space-y-2">
                    <h2 class="text-base font-semibold text-foreground">
                        4. How We Use Your Information
                    </h2>
                    <p class="text-muted-foreground">
                        We use the collected information for:
                    </p>
                    <ul class="list-disc space-y-1 pl-5 text-muted-foreground">
                        <li>
                            Delivering and maintaining audio streaming services.
                        </li>
                        <li>
                            Authenticating users and managing account access.
                        </li>
                        <li>
                            Personalizing regional discovery and recommending
                            local radio stations.
                        </li>
                        <li>
                            Calculating listening rewards, gamified XP, and
                            badges.
                        </li>
                        <li>
                            Protecting the platform against abuse, fraud, and
                            unauthorized access.
                        </li>
                    </ul>
                </section>

                <section class="space-y-2">
                    <h2 class="text-base font-semibold text-foreground">
                        5. Cookies & Local Storage
                    </h2>
                    <p class="text-muted-foreground">
                        We use essential session cookies and browser local
                        storage to preserve your authentication state, audio
                        player preferences (such as volume and playback state),
                        and appearance theme (light, dark, or system).
                    </p>
                </section>

                <section class="space-y-2">
                    <h2 class="text-base font-semibold text-foreground">
                        6. Data Retention & Deletion Rights
                    </h2>
                    <p class="text-muted-foreground">
                        We retain your personal data as long as your account
                        remains active. You have the right to access, update, or
                        permanently delete your account and all associated data
                        at any time through your Profile Settings or by
                        contacting us. Upon account deletion, all personal data,
                        login tokens, and session histories are permanently
                        removed from our systems.
                    </p>
                </section>

                <section class="space-y-2">
                    <h2 class="text-base font-semibold text-foreground">
                        7. Contact Us
                    </h2>
                    <p class="text-muted-foreground">
                        If you have any questions or concerns regarding this
                        Privacy Policy or your personal data, please contact us
                        at:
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
