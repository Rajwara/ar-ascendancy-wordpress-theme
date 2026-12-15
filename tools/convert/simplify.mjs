// Makes design texts safe to edit: removes the invisible wrapper spans that only
// control line breaks (the theme rebuilds them on output, see ara_text_structure()
// in inc/blocks.php). In the editor a line break is then Shift+Enter (<br>) and the
// gold separator is a plain "•".
//   node tools/convert/simplify.mjs ar-ascendancy/content
import fs from 'fs';
import path from 'path';
import * as hp from 'htmlparser2';
import render from 'dom-serializer';

// keep in sync with ara_line_classes() in inc/blocks.php
const LINE_CLASSES = ['lines', 'about-h1', 'ab2-byline', 'pill-note is-two', 'gold-line-title', 'mr-flow', 'about-say is-pair', 'legal-lines'];

const ser = (nodes) => render(nodes, { decodeEntities: false, encodeEntities: false });
const isWrapper = (n) => {
  if (n.type !== 'tag' || n.name !== 'span') return false;
  const keys = Object.keys(n.attribs).filter((k) => k !== 'class' && k !== 'lang');
  const cls = (n.attribs.class || '').trim();
  return !keys.length && (/(^|\s)(line|block)(\s|$)/.test(cls) || cls === '');
};

/** inner HTML → lines joined by <br> */
function flatten(inner) {
  const doc = hp.parseDocument(inner, { decodeEntities: false });
  const lines = [];
  let cur = [];
  const flush = () => { const t = ser(cur).trim(); if (t) lines.push(t); cur = []; };
  for (const n of doc.children) {
    if (n.type === 'tag' && n.name === 'br') { flush(); continue; }
    if (isWrapper(n)) {
      flush();
      let c = n;
      const isLine = /(^|\s)(line|block)(\s|$)/.test(n.attribs.class || '');
      if (isLine && n.children.length === 1 && n.children[0].type === 'tag' && n.children[0].name === 'span' && !Object.keys(n.children[0].attribs).length) c = n.children[0];
      let html = ser(c.children).trim();
      if (!isLine && n.attribs.lang) html = `<span lang="${n.attribs.lang}">${html}</span>`;
      if (html) lines.push(html);
      continue;
    }
    cur.push(n);
  }
  flush();
  return lines.join('<br>');
}

function simplify(html) {
  let n = 0;
  // gold separators
  html = html.replace(/<span class="mx-1 text-gold-line">•<\/span>/g, () => (n++, '•'));
  // block elements whose lines are wrapper spans
  html = html.replace(/<(h[1-6]|p)( class="([^"]*)")([^>]*)>(.*?)<\/\1>/g, (all, tag, ca, cls, rest, inner) => {
    const classes = cls.split(/\s+/);
    const lineEl = LINE_CLASSES.some((c) => c.split(' ').every((x) => classes.includes(x)));
    const hasBlock = /<span class="block">/.test(inner);
    if (!lineEl && !hasBlock) return all;
    n++;
    return `<${tag}${ca}${rest}>${flatten(inner)}</${tag}>`;
  });
  return { html, n };
}

const dir = process.argv[2] || 'ar-ascendancy/content';
for (const f of fs.readdirSync(dir).filter((f) => f.endsWith('.html'))) {
  const p = path.join(dir, f);
  let { html, n } = simplify(fs.readFileSync(p, 'utf8'));
  /* the legal pages wrap a link and the full stop after it in a bare <span> (React key holder): drop it */
  html = html.replace(/<span>(<a [^>]*>[^<]*<\/a>[.,;:]*)<\/span>/g, (m, a) => { n++; return a; });
  /* …and its auto-linker also links the bare words „http://“ / „https://“ (the sentence about the encrypted
     connection) to addresses that go nowhere: keep them as plain text */
  html = html.replace(/<a href="https?:\/\/[“”"]?" [^>]*>(https?:\/\/[“”"]?)<\/a>/g, (m, t) => { n++; return t; });
  if (n) { fs.writeFileSync(p, html); console.log(`${f}: ${n} texts simplified`); }
}
