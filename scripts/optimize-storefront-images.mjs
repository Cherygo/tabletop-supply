import { execFileSync } from 'node:child_process';
import { mkdirSync, readFileSync, writeFileSync } from 'node:fs';
import { fileURLToPath } from 'node:url';
import { join } from 'node:path';

const projectRoot = fileURLToPath(new URL('../', import.meta.url));
const sourceDirectory = join(projectRoot, '.impeccable/assets/homepage');
const outputDirectory = join(projectRoot, 'public/images/storefront');
const assets = ['hero', 'kit', 'aether-dice', 'walnut-tray', 'lunar-playmat', 'slate-deck-box'];
const sources = assets.map(name => ({
    name,
    prompt: readFileSync(join(sourceDirectory, name + '.prompt.txt'), 'utf8').trim(),
    provenance: JSON.parse(readFileSync(join(sourceDirectory, name + '.png.json'), 'utf8')),
}));
mkdirSync(outputDirectory, { recursive: true });

for (const { name, prompt, provenance } of sources) {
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
            ...provenance,
            prompt,
            sourceAsset: '.impeccable/assets/homepage/' + name + '.png',
            transform: { tool: 'sharp-cli@6.1.0', format: 'webp', width, quality: 82 },
        }, null, 2) + '\n');
        process.stdout.write(filename + '\n');
    }
}
