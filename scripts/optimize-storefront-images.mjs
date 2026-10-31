import { execFileSync } from 'node:child_process';
import { mkdirSync, mkdtempSync, readFileSync, readdirSync, rmSync, writeFileSync } from 'node:fs';
import { tmpdir } from 'node:os';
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

// Hole wells repeat the floor, so its shadow-free centre is healed into a seamless tile:
// each axis is rolled by half and the original centre is blended back over the rolled seam.
const floorWidth = 996;
const floorHeight = 492;
const scratch = mkdtempSync(join(tmpdir(), 'storefront-floor-'));
const sharp = (...args) => execFileSync('npx', ['--yes', '--package', 'sharp-cli@6.1.0', 'sharp', ...args], { cwd: projectRoot, stdio: 'pipe' });
const fadeMask = (name, x2, y2) => writeFileSync(join(scratch, name), `<svg xmlns="http://www.w3.org/2000/svg" width="${floorWidth}" height="${floorHeight}"><defs><linearGradient id="g" x1="0" y1="0" x2="${x2}" y2="${y2}"><stop offset="0" stop-color="#fff" stop-opacity="0"/><stop offset=".32" stop-color="#fff"/><stop offset=".68" stop-color="#fff"/><stop offset="1" stop-color="#fff" stop-opacity="0"/></linearGradient></defs><rect width="100%" height="100%" fill="url(#g)"/></svg>`);
const at = name => join(scratch, name);
fadeMask('fade-x.svg', 1, 0);
fadeMask('fade-y.svg', 0, 1);
sharp('-i', join(projectRoot, '.impeccable/assets/punchboard/hole.png'), '-o', at('crop.png'), 'extract', '270', '270', String(floorWidth), String(floorHeight));
sharp('-i', at('crop.png'), '-o', at('wide.png'), 'extend', '0', '0', '0', String(floorWidth), '--extendWith', 'repeat');
sharp('-i', at('wide.png'), '-o', at('rolled-x.png'), 'extract', '0', String(floorWidth / 2), String(floorWidth), String(floorHeight));
sharp('-i', at('crop.png'), '-o', at('centre-x.png'), 'ensureAlpha', '--', 'composite', at('fade-x.svg'), '--blend', 'dest-in');
sharp('-i', at('rolled-x.png'), '-o', at('healed-x.png'), 'composite', at('centre-x.png'));
sharp('-i', at('healed-x.png'), '-o', at('tall.png'), 'extend', '0', String(floorHeight), '0', '0', '--extendWith', 'repeat');
sharp('-i', at('tall.png'), '-o', at('rolled-y.png'), 'extract', String(floorHeight / 2), '0', String(floorWidth), String(floorHeight));
sharp('-i', at('healed-x.png'), '-o', at('centre-y.png'), 'ensureAlpha', '--', 'composite', at('fade-y.svg'), '--blend', 'dest-in');
sharp('-i', at('rolled-y.png'), '-o', join(outputDirectory, 'floor-996.webp'), '-f', 'webp', '-q', '80', 'composite', at('centre-y.png'));
rmSync(scratch, { recursive: true, force: true });
writeFileSync(join(outputDirectory, 'floor-996.webp.json'), JSON.stringify({
    id: 'floor', synthetic: true, derivedFrom: '.impeccable/assets/punchboard/hole.png',
    prompt: 'Derived asset: shadow-free floor of .impeccable/assets/punchboard/hole.png (Sol 6.1 native image_gen), healed into a seamless tile; generation prompt in hole.prompt.txt',
    transform: { tool: 'sharp-cli@6.1.0', extract: { top: 270, left: 270, width: floorWidth, height: floorHeight }, seamless: 'half-offset roll per axis, original centre blended over the seam (32%–68% opaque)', format: 'webp', quality: 80 },
}, null, 2) + '\n');
process.stdout.write('floor-996.webp\n');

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
