// Builds ar-ascendancy/content/image-sizes.json from measured display widths of the design photos
// (measure.json: { "photo.jpg": { "<viewport width>": <displayed css px>, … } }), so the browser picks
// the smallest file from srcset that is still sharp. Values are rounded up, never down.
import fs from 'node:fs';
const [, , input, output] = process.argv;
const m = JSON.parse(fs.readFileSync(input, 'utf8'));
const SEG = [[0, 768], [768, 1024], [1024, 1400]]; // Tailwind md / lg and the 1400px content width
const out = {};
for (const [key, pts] of Object.entries(m)) {
  const P = Object.entries(pts).map(([vw, w]) => [+vw, w]);
  if (P.every(([vw, w]) => w >= vw - 1)) { out[key] = '100vw'; continue; } // full-bleed photo
  const parts = [];
  const top = Math.max(...P.filter(([vw]) => vw >= 1400).map(([, w]) => w));
  const topVw = Math.max(...P.filter(([vw]) => vw >= 1400).map(([vw, w]) => w / vw));
  // above 1400px the content column no longer grows; the photo keeps its width
  parts.push(`(min-width: 1400px) ${Math.ceil(top / 10) * 10 + 10}px`);
  for (const [a, b] of [...SEG].reverse()) {
    const r = Math.max(...P.filter(([vw]) => vw >= a && vw < b).map(([vw, w]) => w / vw));
    const v = Math.min(100, Math.ceil(r * 100) + 2);
    parts.push(a ? `(min-width: ${a}px) ${v}vw` : `${v}vw`);
  }
  // drop a condition when the next one gives the same value
  const merged = parts.filter((p, i) => i === parts.length - 1 || p.split(') ')[1] !== parts[i + 1].split(') ').pop());
  out[key] = merged.join(', ');
}
fs.writeFileSync(output, JSON.stringify(out, null, 1) + '\n');
console.log(out);
