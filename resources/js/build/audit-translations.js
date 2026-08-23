#!/usr/bin/env node

/**
 * Audit i18n translation keys across the frontend source tree.
 *
 * Scans .vue, .ts, and .js files for $t() / t() calls, then verifies every
 * statically-detectable key exists in both en/ and id/ locale files.
 *
 * Exit code 0 when there are zero missing keys, 1 otherwise (for CI gating).
 *
 * Usage:
 *   node resources/js/build/audit-translations.js
 */

import fs from 'fs';
import path from 'path';

// ---------------------------------------------------------------------------
// Configuration
// ---------------------------------------------------------------------------

const LOCALES_DIR = path.resolve(import.meta.dirname, '..', 'locales');
const SOURCE_DIR = path.resolve(import.meta.dirname, '..');
const LOCALES = ['en', 'id'];

// ---------------------------------------------------------------------------
// Helpers
// ---------------------------------------------------------------------------

/**
 * Recursively walk a directory and collect all files matching `extensions`.
 */
function walkDir(dir, extensions) {
    /** @type {string[]} */
    const results = [];
    const entries = fs.readdirSync(dir, { withFileTypes: true });

    for (const entry of entries) {
        const full = path.join(dir, entry.name);

        if (entry.isDirectory()) {
            // Skip node_modules, build dir, and dot-directories
            if (
                entry.name === 'node_modules' ||
                entry.name === 'build' ||
                entry.name.startsWith('.')
            ) {
                continue;
            }
            results.push(...walkDir(full, extensions));
        } else if (extensions.some((ext) => entry.name.endsWith(ext))) {
            results.push(full);
        }
    }

    return results;
}

/**
 * Load all locale JSON files from `locales/{locale}/` into a nested map:
 *   localeData[locale][namespace] = parsed JSON content
 */
function loadLocaleData() {
    /** @type {Record<string, Record<string, Record<string, unknown>>>} */
    const data = {};

    for (const locale of LOCALES) {
        data[locale] = {};
        const localeDir = path.join(LOCALES_DIR, locale);

        if (!fs.existsSync(localeDir)) {
            console.warn(`  ⚠ Locale directory missing: ${localeDir}`);
            continue;
        }

        const entries = fs.readdirSync(localeDir, { withFileTypes: true });

        for (const entry of entries) {
            if (entry.isFile() && entry.name.endsWith('.json')) {
                const namespace = path.basename(entry.name, '.json');
                const filePath = path.join(localeDir, entry.name);

                try {
                    data[locale][namespace] = JSON.parse(
                        fs.readFileSync(filePath, 'utf-8'),
                    );
                } catch (err) {
                    console.error(
                        `  ✖ Failed to parse ${filePath}: ${err.message}`,
                    );
                    process.exit(1);
                }
            } else if (entry.isDirectory()) {
                const namespace = entry.name;
                const subDir = path.join(localeDir, namespace);
                data[locale][namespace] ??= {};

                const subEntries = fs
                    .readdirSync(subDir)
                    .filter((f) => f.endsWith('.json'));

                for (const subFile of subEntries) {
                    const subName = path.basename(subFile, '.json');
                    const filePath = path.join(subDir, subFile);

                    try {
                        data[locale][namespace][subName] = JSON.parse(
                            fs.readFileSync(filePath, 'utf-8'),
                        );
                    } catch (err) {
                        console.error(
                            `  ✖ Failed to parse ${filePath}: ${err.message}`,
                        );
                        process.exit(1);
                    }
                }
            }
        }
    }

    return data;
}

/**
 * Check if a dot-separated path exists inside a nested JSON object.
 * Returns true if the path resolves to a non-object value (a leaf key).
 */
function hasKey(obj, keyPath) {
    const parts = keyPath.split('.');
    let current = obj;

    for (const part of parts) {
        if (
            current === null ||
            typeof current !== 'object' ||
            !(part in current)
        ) {
            return false;
        }
        current = current[part];
    }

    // The final value must be a leaf (string, number, etc.), not another object.
    // If it's an object, the key path is incomplete (pointing to a subtree).
    return typeof current !== 'object' || current === null;
}

/**
 * Extract all static translation keys from a single source file.
 *
 * Returns { staticKeys: string[], dynamicRefs: string[] } where staticKeys
 * are parseable string literals and dynamicRefs are template-literals or
 * expressions that need manual review.
 */
function extractKeysFromFile(filePath) {
    const content = fs.readFileSync(filePath, 'utf-8');
    /** @type {string[]} */
    const staticKeys = [];
    /** @type {string[]} */
    const dynamicRefs = [];

    // Match $t('…'), $t("…"), t('…'), t("…") — single/double-quoted only.
    // The negative lookbehind (?<![.\w]) on bare `t` avoids matching method
    // calls like `import.meta.t` or `props.t`.
    const staticRe =
        /(?:\$t|(?<![.\w])t)\s*\(\s*(['"])((?:(?!\1).)+?)\1\s*\)/gs;

    let match;
    while ((match = staticRe.exec(content)) !== null) {
        staticKeys.push(match[2]);
    }

    // Match backtick-quoted keys — these are dynamic and need manual review.
    const dynamicRe = /(?:\$t|(?<![.\w])t)\s*\(\s*`/g;
    while (dynamicRe.exec(content) !== null) {
        // Grab context: up to 60 chars around the match for reporting
        const pos = dynamicRe.lastIndex - 1;
        const snippet = content
            .slice(Math.max(0, pos - 30), pos + 30)
            .replace(/\n/g, '\\n');

        dynamicRefs.push(
            `  - ${filePath}:${lineAt(content, pos)}  \`${snippet}\``,
        );
    }

    return { staticKeys, dynamicRefs };
}

/** Return the 1-based line number for a given character offset. */
function lineAt(text, offset) {
    return text.slice(0, offset).split('\n').length;
}

/**
 * Walk all keys (leaf values) inside a locale JSON object and return
 * their full dot-separated paths.
 */
function collectLeafKeys(obj, prefix = '') {
    /** @type {string[]} */
    const keys = [];

    for (const [k, v] of Object.entries(obj)) {
        const full = prefix ? `${prefix}.${k}` : k;
        if (v !== null && typeof v === 'object' && !Array.isArray(v)) {
            keys.push(...collectLeafKeys(v, full));
        } else {
            keys.push(full);
        }
    }

    return keys;
}

/**
 * Walk all leaf entries (path + value) inside a locale JSON object.
 *
 * @param {Record<string, unknown>} obj
 * @param {string} prefix
 * @returns {[string, unknown][]}
 */
function collectLeafEntries(obj, prefix = '') {
    /** @type {[string, unknown][]} */
    const entries = [];

    for (const [k, v] of Object.entries(obj)) {
        const full = prefix ? `${prefix}.${k}` : k;
        if (v !== null && typeof v === 'object' && !Array.isArray(v)) {
            entries.push(...collectLeafEntries(v, full));
        } else {
            entries.push([full, v]);
        }
    }

    return entries;
}

/**
 * vue-i18n treats a bare `@` as the start of linked-message syntax and throws
 * "Invalid linked format" at runtime when a message contains one (e.g. an email
 * placeholder). The literal `@` must be written as `{'@'}`. This check flags any
 * message that still contains an unescaped `@` so the CI gate catches the
 * mistake before it reaches the browser.
 *
 * @param {unknown} value
 * @returns {boolean}
 */
function containsUnescapedAt(value) {
    if (typeof value !== 'string') {
        return false;
    }

    return value.replaceAll("{'@'}", '').includes('@');
}

// ---------------------------------------------------------------------------
// Main
// ---------------------------------------------------------------------------

console.log('🔍 Auditing translation keys…\n');

// 1. Collect all source files
const sourceFiles = walkDir(SOURCE_DIR, ['.vue', '.ts', '.js']);
console.log(`  Source files scanned: ${sourceFiles.length}`);

// 2. Extract keys from source
/** @type {Map<string, string[]>} */ // key → files that reference it
const usedKeys = new Map();
/** @type {string[]} */
const allDynamicRefs = [];

for (const filePath of sourceFiles) {
    const { staticKeys, dynamicRefs } = extractKeysFromFile(filePath);

    for (const key of staticKeys) {
        if (!usedKeys.has(key)) {
            usedKeys.set(key, []);
        }
        usedKeys.get(key).push(filePath);
    }

    allDynamicRefs.push(...dynamicRefs);
}

const uniqueStaticKeys = usedKeys.size;
console.log(`  Unique static keys found: ${uniqueStaticKeys}`);

// 3. Load locale data
const localeData = loadLocaleData();
console.log('');

// 4. Verify each static key exists in both locales
/** @type {{ key: string, missingIn: string[], files: string[] }[]} */
const missingKeys = [];
const namespaceErrors = [];

for (const [key, files] of usedKeys) {
    const dotIdx = key.indexOf('.');

    if (dotIdx === -1) {
        namespaceErrors.push({
            key,
            files,
            reason: 'Key has no namespace (missing "." separator)',
        });
        continue;
    }

    const namespace = key.slice(0, dotIdx);
    const keyPath = key.slice(dotIdx + 1);
    /** @type {string[]} */
    const missingIn = [];

    for (const locale of LOCALES) {
        const nsData = localeData[locale]?.[namespace];

        if (!nsData) {
            missingIn.push(`${locale} (missing namespace "${namespace}")`);
        } else if (!hasKey(nsData, keyPath)) {
            missingIn.push(`${locale}`);
        }
    }

    if (missingIn.length > 0) {
        missingKeys.push({ key, missingIn, files });
    }
}

// 5. Collect dead keys (keys in locale files never referenced in code)
/** @type {{ locale: string, namespace: string, key: string }[]} */
const deadKeys = [];

for (const locale of LOCALES) {
    for (const [namespace, nsData] of Object.entries(
        localeData[locale] || {},
    )) {
        const allLeafKeys = collectLeafKeys(nsData);

        for (const leaf of allLeafKeys) {
            const fullKey = `${namespace}.${leaf}`;
            if (!usedKeys.has(fullKey)) {
                deadKeys.push({ locale, namespace, key: fullKey });
            }
        }
    }
}

// 6. Flag messages that would crash vue-i18n at runtime (unescaped `@`)
/** @type {{ locale: string, key: string, value: string }[]} */
const unescapedAtMessages = [];

for (const locale of LOCALES) {
    for (const [namespace, nsData] of Object.entries(
        localeData[locale] || {},
    )) {
        for (const [leaf, value] of collectLeafEntries(nsData)) {
            if (containsUnescapedAt(value)) {
                unescapedAtMessages.push({
                    locale,
                    key: `${namespace}.${leaf}`,
                    value: String(value),
                });
            }
        }
    }
}

// ---------------------------------------------------------------------------
// Report
// ---------------------------------------------------------------------------

let hasErrors = false;

// Namespace errors (no dot)
if (namespaceErrors.length > 0) {
    hasErrors = true;
    console.log('❌ Keys missing namespace (no "." separator):');
    for (const { key, files } of namespaceErrors) {
        console.log(`  - "${key}" in:`);
        for (const f of files)
            console.log(`      ${path.relative(SOURCE_DIR, f)}`);
    }
    console.log('');
}

// Missing keys
if (missingKeys.length > 0) {
    hasErrors = true;
    console.log('❌ Missing translation keys:');
    for (const { key, missingIn, files } of missingKeys) {
        console.log(`  - "${key}" missing in ${missingIn.join(', ')}`);
        for (const f of files)
            console.log(`      ${path.relative(SOURCE_DIR, f)}`);
    }
    console.log('');
}

// Dynamic keys (advisory)
if (allDynamicRefs.length > 0) {
    console.log('⚠ Dynamic keys (template literals — manual review needed):');
    for (const ref of allDynamicRefs) {
        console.log(ref);
    }
    console.log('');
}

// Dead keys (advisory)
if (deadKeys.length > 0) {
    console.log('ℹ Dead keys (in locale files, never referenced in code):');
    for (const { key, locale } of deadKeys) {
        console.log(`  - [${locale}] "${key}"`);
    }
    console.log('');
}

// Unescaped `@` (compile hazard)
if (unescapedAtMessages.length > 0) {
    hasErrors = true;
    console.log(
        '❌ Messages with unescaped "@" (vue-i18n treats it as linked-message',
    );
    console.log(
        '   syntax and throws "Invalid linked format" at runtime — write `{\'@\'}`):',
    );
    for (const { locale, key, value } of unescapedAtMessages) {
        console.log(`  - [${locale}] "${key}" = ${JSON.stringify(value)}`);
    }
    console.log('');
}

// Summary
const totalMissing = missingKeys.length + namespaceErrors.length;

console.log('──────────────────────────────────────────');
console.log(`  Total: ${totalMissing} unique missing keys`);

if (totalMissing === 0 && unescapedAtMessages.length === 0) {
    console.log('  ✅ All good!');
} else {
    console.log('  ❌ Fix the issues above before committing.');
}

console.log(`  Dynamic keys to review: ${allDynamicRefs.length}`);
console.log(`  Dead keys (advisory): ${deadKeys.length}`);
console.log('──────────────────────────────────────────');

process.exit(totalMissing > 0 || unescapedAtMessages.length > 0 ? 1 : 0);
