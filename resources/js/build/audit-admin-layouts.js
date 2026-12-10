#!/usr/bin/env node

/**
 * Audit Admin and Control Panel Layout Consistency.
 *
 * Verifies that:
 * 1. Admin pages do NOT manually import or nest <AppLayout> (since AppLayout is applied as persistent layout in app.ts).
 * 2. Admin pages do NOT use centering container classes like max-w-* mx-auto.
 * 3. Top-level admin pages standardize their outer layout container with `space-y-6 p-6`.
 *
 * Exit code 0 when all pages comply, 1 otherwise (for CI gating).
 *
 * Usage:
 *   node resources/js/build/audit-admin-layouts.js
 */

import fs from 'fs';
import path from 'path';

const PAGES_DIR = path.resolve(import.meta.dirname, '..', 'pages');

const SUB_COMPONENT_DIR_NAMES = new Set([
    'components',
    'tabs',
    'modals',
    'dialogs',
    'steps',
    'sessions',
    'settings',
    'analytics',
    'integrations',
    'plugins',
    'stations',
    'lyrics',
    'andoruM3',
    'create',
    'edit',
    'harvester-report',
    '__tests__',
]);

/**
 * Check if a relative page path is an administrative/control panel page.
 * @param {string} relPath
 * @returns {boolean}
 */
function isAdminPage(relPath) {
    if (
        relPath.startsWith('auth/') ||
        relPath.startsWith('front/') ||
        relPath.startsWith('maintenance/') ||
        relPath === 'Welcome.vue' ||
        relPath === 'Dashboard.vue'
    ) {
        return false;
    }

    if (
        relPath.startsWith('admin/') ||
        relPath.includes('/admin/') ||
        relPath.startsWith('radio/') ||
        relPath.startsWith('banner/') ||
        relPath.startsWith('reward/admin/') ||
        relPath.startsWith('xpet/admin/')
    ) {
        return true;
    }

    return false;
}

/**
 * Check if a file is a sub-component rather than a top-level page orchestrator.
 * @param {string} relPath
 * @returns {boolean}
 */
function isSubComponent(relPath) {
    const parts = relPath.split('/');
    // If the file is inside any sub-component directory, it's a subcomponent
    for (let i = 0; i < parts.length - 1; i++) {
        if (SUB_COMPONENT_DIR_NAMES.has(parts[i])) {
            return true;
        }
    }
    // Specific wrapper pages delegating to a parent page component
    if (relPath === 'radio/Settings.vue') {
        return true;
    }
    return false;
}

function walkVueFiles(dir) {
    /** @type {string[]} */
    const results = [];
    const entries = fs.readdirSync(dir, { withFileTypes: true });

    for (const entry of entries) {
        const full = path.join(dir, entry.name);
        if (entry.isDirectory()) {
            if (entry.name === 'node_modules' || entry.name.startsWith('.')) {
                continue;
            }
            results.push(...walkVueFiles(full));
        } else if (
            entry.name.endsWith('.vue') &&
            !entry.name.includes('.test.')
        ) {
            results.push(full);
        }
    }

    return results;
}

/**
 * Detect a shrinking padding gutter on one line: a base padding class whose
 * responsive override is SMALLER (e.g. `px-6 md:px-4` narrows the desktop
 * gutter and misaligns it with the page's fixed `p-6`). Growing overrides
 * (base smaller than override) are fine.
 * @param {string} line
 * @returns {boolean}
 */
function hasShrinkingPadding(line) {
    const base = {};
    const override = {};
    const token = /(?:(sm|md|lg|xl|2xl):)?\b(p|px|py|pt|pb|pl|pr)-(\d+)\b/g;

    let match;
    while ((match = token.exec(line)) !== null) {
        const breakpoint = match[1];
        const prop = match[2];
        const value = Number(match[3]);

        if (!breakpoint) {
            base[prop] = Math.max(base[prop] ?? 0, value);
        } else {
            override[prop] = Math.min(override[prop] ?? Infinity, value);
        }
    }

    // Effective base for a side-specific property falls back to its axis
    // (px/py) and then to the all-sides (p) base class.
    const baseFor = (prop) =>
        base[prop] ??
        (prop === 'pl' || prop === 'pr' ? base.px : undefined) ??
        (prop === 'pt' || prop === 'pb' ? base.py : undefined) ??
        base.p;

    return Object.entries(override).some(
        ([prop, value]) => (baseFor(prop) ?? value) > value,
    );
}

function runAudit() {
    const allVueFiles = walkVueFiles(PAGES_DIR);
    /** @type {Array<{ file: string, line: number, rule: string, message: string }>} */
    const violations = [];

    let adminFilesChecked = 0;
    let topLevelAdminPagesChecked = 0;

    for (const fullPath of allVueFiles) {
        const relPath = path
            .relative(PAGES_DIR, fullPath)
            .split(path.sep)
            .join('/');

        if (!isAdminPage(relPath)) {
            continue;
        }

        adminFilesChecked++;
        const content = fs.readFileSync(fullPath, 'utf8');
        const lines = content.split('\n');
        const isSub = isSubComponent(relPath);

        if (!isSub) {
            topLevelAdminPagesChecked++;
        }

        // Rule 1: No AppLayout import or usage in page files
        lines.forEach((line, index) => {
            if (
                /import\s+AppLayout\s+from/i.test(line) ||
                /<AppLayout(\s|>)/.test(line)
            ) {
                violations.push({
                    file: relPath,
                    line: index + 1,
                    rule: 'NO_NESTED_APPLAYOUT',
                    message:
                        'Do not wrap or import <AppLayout> in pages. AppLayout is already applied as persistent layout in app.ts.',
                });
            }
        });

        // Rule 2: No centering wrappers (max-w-* mx-auto) in admin views
        lines.forEach((line, index) => {
            if (
                /max-w-[2-7]xl\s+mx-auto/.test(line) ||
                /mx-auto\s+max-w-[2-7]xl/.test(line) ||
                /container\s+mx-auto/.test(line)
            ) {
                violations.push({
                    file: relPath,
                    line: index + 1,
                    rule: 'NO_CENTERING_WRAPPER',
                    message:
                        'Admin pages must be left-aligned. Never use centering classes like max-w-* mx-auto.',
                });
            }
        });

        // Rule 3: Top-level admin pages must contain `space-y-6 p-6`
        if (!isSub) {
            const hasSpaceY6P6 =
                /class="[^"]*space-y-6[^"]*p-6[^"]*"/.test(content) ||
                /class="[^"]*p-6[^"]*space-y-6[^"]*"/.test(content);
            if (!hasSpaceY6P6) {
                violations.push({
                    file: relPath,
                    line: 1,
                    rule: 'STANDARD_OUTER_WRAPPER',
                    message: `Top-level admin page missing outer wrapper with 'space-y-6 p-6'.`,
                });
            }
        }

        // Rule 4: Top-level admin pages must render their page title through
        // the shared AdminPageHeader component, never a hand-rolled <h1>.
        if (!isSub && /<h1[\s>]/.test(content)) {
            if (!/<AdminPageHeader[\s>]/.test(content)) {
                violations.push({
                    file: relPath,
                    line: 1,
                    rule: 'USE_PAGE_HEADER',
                    message:
                        'Top-level admin page hand-rolls an <h1> header. Use the shared <AdminPageHeader> component instead.',
                });
            }
        }

        // Rule 5: No shrinking gutters (e.g. `px-6 md:px-4`). Padding must
        // never decrease at larger breakpoints so page gutters stay aligned.
        lines.forEach((line, index) => {
            if (hasShrinkingPadding(line)) {
                violations.push({
                    file: relPath,
                    line: index + 1,
                    rule: 'NO_SHRINKING_GUTTER',
                    message:
                        'Padding decreases at a larger breakpoint (e.g. px-6 md:px-4). Keep page gutters constant or growing.',
                });
            }
        });
    }

    console.log(
        `\n🔍 Audited ${adminFilesChecked} admin files (${topLevelAdminPagesChecked} top-level pages) for layout consistency...`,
    );

    if (violations.length === 0) {
        console.log(
            `✅ All admin pages comply with layout & shadcn-vue guidelines!\n`,
        );
        process.exit(0);
    } else {
        console.error(`\n❌ Found ${violations.length} layout violation(s):\n`);
        violations.forEach((v) => {
            console.error(`  [${v.rule}] ${v.file}:${v.line}`);
            console.error(`    ↳ ${v.message}\n`);
        });
        process.exit(1);
    }
}

runAudit();
