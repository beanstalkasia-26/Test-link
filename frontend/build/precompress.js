import fs from 'node:fs';
import path from 'node:path';
import zlib from 'node:zlib';

// Writes a Brotli and a gzip copy beside every built script and style sheet. The web server sends these as they
// are (see backend/public/.htaccess), which is far smaller than compressing each file on the fly.
export default function precompress() {
    return {
        name: 'nt-precompress',
        apply: 'build',
        writeBundle(options, bundle) {
            if (this.environment?.name !== 'client') return;
            for (const name of Object.keys(bundle)) {
                if (!/\.(js|css|svg)$/.test(name)) continue;
                const file = path.join(options.dir, name);
                const content = fs.readFileSync(file);
                if (content.length < 1024) continue;
                fs.writeFileSync(`${file}.br`, zlib.brotliCompressSync(content, { params: { [zlib.constants.BROTLI_PARAM_QUALITY]: 11 } }));
                fs.writeFileSync(`${file}.gz`, zlib.gzipSync(content, { level: 9 }));
            }
        },
    };
}
