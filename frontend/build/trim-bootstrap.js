import fs from 'node:fs';
import path from 'node:path';

// Bootstrap writes every spacing, grid and display class at every screen size. This drops the ones the website
// never names. Only these Bootstrap families are considered: the site's own "nt-" and "is-" classes are never touched.
const families = /^(row-cols|col|offset|g|gx|gy|d|flex|order|m|mt|mb|ms|me|mx|my|p|pt|pb|ps|pe|px|py|gap|row-gap|column-gap|align|justify|text|fs|fw|w|h|container|display)-/;

// Class names come from the screens and from the PHP that builds the content. The rich text editor strips
// class attributes, so content added in the CMS cannot ask for one that is missing here.
const sources = ['src', '../backend/app', '../backend/resources/views'];

function words(root) {
    const found = new Set();
    const walk = (folder) => {
        for (const entry of fs.readdirSync(folder, { withFileTypes: true })) {
            const file = path.join(folder, entry.name);
            if (entry.isDirectory()) walk(file);
            else if (/\.(jsx?|php)$/.test(entry.name)) {
                const text = fs.readFileSync(file, 'utf8');
                for (const word of text.match(/[A-Za-z][A-Za-z0-9_-]*/g) ?? []) found.add(word);
                // A name finished at run time, such as `col-lg-${n}`, keeps everything that starts like it.
                for (const [, start] of text.matchAll(/([A-Za-z][A-Za-z0-9_-]*-)\$\{/g)) found.add(`${start}*`);
            }
        }
    };
    sources.forEach((folder) => walk(path.resolve(root, folder)));
    return found;
}

export default function trimBootstrap(root) {
    return {
        postcssPlugin: 'nt-trim-bootstrap',
        Once(css) {
            if (!css.source?.input.file?.endsWith('site.scss')) return;
            const used = words(root);
            const starts = [...used].filter((word) => word.endsWith('*') && families.test(word)).map((word) => word.slice(0, -1));
            const wanted = (name) => !families.test(name) || used.has(name) || starts.some((start) => name.startsWith(start));

            css.walkRules((rule) => {
                if (rule.parent.type === 'atrule' && rule.parent.name.endsWith('keyframes')) return;
                const kept = rule.selectors.filter((selector) => {
                    // Classes inside :not() do not have to exist for the rule to apply.
                    const needed = selector.replace(/:not\([^)]*\)/g, '').match(/\.[A-Za-z_][A-Za-z0-9_-]*/g) ?? [];
                    return needed.every((name) => wanted(name.slice(1)));
                });
                if (!kept.length) rule.remove();
                else if (kept.length < rule.selectors.length) rule.selectors = kept;
            });
            css.walkAtRules('media', (rule) => {
                if (!rule.nodes?.length) rule.remove();
            });
        },
    };
}
