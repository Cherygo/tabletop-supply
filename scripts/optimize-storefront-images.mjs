import { execFileSync } from 'node:child_process';
import { mkdirSync, readFileSync, readdirSync, writeFileSync } from 'node:fs';
import { fileURLToPath } from 'node:url';
import { join } from 'node:path';

const projectRoot = fileURLToPath(new URL('../', import.meta.url));
const outputDirectory = join(projectRoot, 'public/images/storefront');
mkdirSync(outputDirectory, { recursive: true });

for (const collection of ['homepage', 'catalogue']) {
    const sourceDirectory = join(projectRoot, '.impeccable/assets', collection);
    const assets = readdirSync(sourceDirectory).filter(filename => filename.endsWith('.png.json')).map(filename => filename.slice(0, -9)).sort();
    for (const name of assets) {
        const provenance = JSON.parse(readFileSync(join(sourceDirectory, name + '.png.json'), 'utf8'));
        const prompt = provenance.prompt ?? readFileSync(join(sourceDirectory, name + '.prompt.txt'), 'utf8').trimEnd();
        const widths = name === 'hero' || name === 'kit' ? [768, 1536] : [480, 960];
        for (const width of widths) {
            const filename = name + '-' + width + '.webp';
            execFileSync('npx', [
                '--yes', '--package', 'sharp-cli@6.1.0', 'sharp',
                '-i', join(sourceDirectory, name + '.png'),
                '-o', join(outputDirectory, filename),
                '-f', 'webp', '-q', '82', 'resize', String(width),
            ], { cwd: projectRoot, stdio: 'pipe' });
            writeFileSync(join(outputDirectory, filename + '.json'), JSON.stringify({
                ...provenance, prompt,
                sourceAsset: '.impeccable/assets/' + collection + '/' + name + '.png',
                transform: { tool: 'sharp-cli@6.1.0', format: 'webp', width, quality: 82 },
            }, null, 2) + '\n');
            process.stdout.write(filename + '\n');
        }
    }
}
