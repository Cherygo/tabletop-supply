import { execFileSync } from 'node:child_process';
import { mkdirSync, readFileSync, readdirSync, writeFileSync } from 'node:fs';
import { fileURLToPath } from 'node:url';
import { join } from 'node:path';

const projectRoot = fileURLToPath(new URL('../', import.meta.url));
const outputDirectory = join(projectRoot, 'public/images/storefront');
mkdirSync(outputDirectory, { recursive: true });

// Punchboard redesign sources; the earlier Studio Supply sources remain in .impeccable/assets/{homepage,catalogue}.
for (const collection of ['punchboard']) {
    const sourceDirectory = join(projectRoot, '.impeccable/assets', collection);
    // hole.png is only a source for the derived socket floor and rim below.
    const assets = readdirSync(sourceDirectory).filter(filename => filename.endsWith('.png.json')).map(filename => filename.slice(0, -9)).filter(name => name !== 'hole').sort();
    for (const name of assets) {
        const provenance = JSON.parse(readFileSync(join(sourceDirectory, name + '.png.json'), 'utf8'));
        const prompt = provenance.prompt ?? readFileSync(join(sourceDirectory, name + '.prompt.txt'), 'utf8').trimEnd();
        // The kit banner is cropped to 8:3; board/hole are material textures, the rest square catalogue images.
        const widths = name === 'kit' || name === 'aether-sheet' ? [768, 1536] : name === 'board' ? [1024] : [480, 960];
        for (const width of widths) {
            const filename = name + '-' + width + '.webp';
            const resize = name === 'kit' ? ['resize', String(width), String(Math.round(width * 3 / 8)), '--fit', 'cover'] : ['resize', String(width)];
            execFileSync('npx', [
                '--yes', '--package', 'sharp-cli@6.1.0', 'sharp',
                '-i', join(sourceDirectory, name + '.png'),
                '-o', join(outputDirectory, filename),
                '-f', 'webp', '-q', '82', ...resize,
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

// The socket floor is the hole photograph's interior, without its board border or die-cut walls.
execFileSync('npx', [
    '--yes', '--package', 'sharp-cli@6.1.0', 'sharp',
    '-i', join(projectRoot, '.impeccable/assets/punchboard/hole.png'),
    '-o', join(outputDirectory, 'deep-768.webp'),
    '-f', 'webp', '-q', '82', 'extract', '190', '230', '1076', '644', '--', 'resize', '768',
], { cwd: projectRoot, stdio: 'pipe' });
writeFileSync(join(outputDirectory, 'deep-768.webp.json'), JSON.stringify({
    id: 'deep', synthetic: true, derivedFrom: '.impeccable/assets/punchboard/hole.png',
    prompt: 'Derived asset: interior crop of .impeccable/assets/punchboard/hole.png (Sol 6.1 native image_gen); generation prompt in hole.prompt.txt',
    transform: { tool: 'sharp-cli@6.1.0', extract: { top: 190, left: 230, width: 1076, height: 644 }, format: 'webp', width: 768, quality: 82 },
}, null, 2) + '\n');
process.stdout.write('deep-768.webp\n');

// The rim keeps only the crushed die-cut wall (plus a sliver of board) for CSS border-image 9-slicing.
execFileSync('npx', [
    '--yes', '--package', 'sharp-cli@6.1.0', 'sharp',
    '-i', join(projectRoot, '.impeccable/assets/punchboard/hole.png'),
    '-o', join(outputDirectory, 'rim-640.webp'),
    '-f', 'webp', '-q', '84', 'extract', '104', '108', '1320', '816', '--', 'resize', '640',
], { cwd: projectRoot, stdio: 'pipe' });
writeFileSync(join(outputDirectory, 'rim-640.webp.json'), JSON.stringify({
    id: 'rim', synthetic: true, derivedFrom: '.impeccable/assets/punchboard/hole.png',
    prompt: 'Derived asset: crushed die-cut wall crop of .impeccable/assets/punchboard/hole.png (Sol 6.1 native image_gen) for CSS border-image; generation prompt in hole.prompt.txt',
    transform: { tool: 'sharp-cli@6.1.0', extract: { top: 104, left: 108, width: 1320, height: 816 }, format: 'webp', width: 640, quality: 84 },
}, null, 2) + '\n');
process.stdout.write('rim-640.webp\n');
