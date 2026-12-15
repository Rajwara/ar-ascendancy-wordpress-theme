/**
 * Converts the rendered pages of the Next.js prototype into WordPress block markup.
 *
 * Every element becomes a core block the client can edit (paragraph, heading, list, image, button, group).
 * Whatever a core block cannot store itself (a different tag, data-* / aria-* / style attributes, the arrow in
 * a button) goes into the block attribute "ara"; the theme puts it back when the page is rendered
 * (inc/blocks.php), so the front end gets the prototype's markup and the prototype's CSS applies unchanged.
 *
 * Usage: node convert.mjs <dir with rendered .html> <output dir>
 */
import * as hp from "htmlparser2";
import * as du from "domutils";
import render from "dom-serializer";
import fs from "fs";
import path from "path";

const [, , SRC, OUT] = process.argv;

/* ───── pages: rendered file → slug key used by the importer ───── */
const PAGES = {
  home: { key: "home-de", lang: "de" },
  angebot: { key: "offers-de", lang: "de" },
  about: { key: "about-de", lang: "de" },
  impressum: { key: "legal-de", lang: "de" },
  datenschutz: { key: "privacy-de", lang: "de" },
  en: { key: "home-en", lang: "en" },
  en_offers: { key: "offers-en", lang: "en" },
  en_about: { key: "about-en", lang: "en" },
  "en_legal-notice": { key: "legal-en", lang: "en" },
  "en_privacy-policy": { key: "privacy-en", lang: "en" },
};
const POSTS = {
  "blog_nach-dem-urlaub-wieder-erschoepft": { key: "post-de", lang: "de" },
  "en_blog_why-rest-is-not-enough": { key: "post-en", lang: "en" },
};
const BLOGS = { blog: { key: "blog-de", lang: "de" }, en_blog: { key: "blog-en", lang: "en" } };

/* Next.js addresses → importer tokens (replaced by the real WordPress permalinks on import) */
const URLS = {
  "/": "home-de",
  "/angebot": "offers-de",
  "/about": "about-de",
  "/blog": "blog-de",
  "/impressum": "legal-de",
  "/datenschutz": "privacy-de",
  "/blog/nach-dem-urlaub-wieder-erschoepft": "post-de",
  "/en": "home-en",
  "/en/offers": "offers-en",
  "/en/about": "about-en",
  "/en/blog": "blog-en",
  "/en/legal-notice": "legal-en",
  "/en/privacy-policy": "privacy-en",
  "/en/blog/why-rest-is-not-enough": "post-en",
};
const CALENDLY = "https://calendly.com/cocoxchanels/clientcheck-in";

const warnings = [];
const images = new Set();
const alts = {};

function mapHref(href) {
  if (!href) return href;
  if (href.startsWith(CALENDLY)) return "#calendly";
  const m = href.match(/^(\/[^#?]*)?(#.*)?$/);
  if (m && m[1] !== undefined) {
    const p = m[1].length > 1 ? m[1].replace(/\/$/, "") : m[1];
    if (URLS[p]) return `{{url:${URLS[p]}}}${m[2] || ""}`;
    warnings.push(`unmapped link ${href}`);
  }
  return href;
}
/* pictures the prototype takes from her previous website through /api/img/<id> (resized, graded):
   stored in content/media under these names */
const API_IMAGES = {
  "72d7ff4b-52f9-41a9-8728-164ea265c5fd": "home-haltung.jpg",
};
function mapSrc(src) {
  const api = src.match(/^\/api\/img\/([a-f0-9-]{36})/);
  if (api && API_IMAGES[api[1]]) {
    images.add(`media/${API_IMAGES[api[1]]}`);
    return { name: API_IMAGES[api[1]] };
  }
  const m = src.match(/^\/(media|logo)\/([^?]+)/);
  if (!m) {
    warnings.push(`unmapped image ${src}`);
    return { url: src };
  }
  const name = m[2];
  images.add(`${m[1]}/${name}`);
  return { name };
}

/* ───── helpers ───── */
const INLINE = new Set(["span", "strong", "em", "b", "i", "br", "a", "mark", "small", "code", "sup", "sub", "svg", "path", "u", "s"]);
const isText = (n) => n.type === "text";
const isEl = (n) => n.type === "tag" || n.type === "script" || n.type === "style";
const kids = (e) => (e.children || []).filter((n) => !(n.type === "comment") && !(isText(n) && !n.data.trim() && false));
const cls = (e) => (e.attribs?.class || "").trim().replace(/\s+/g, " ");
const hasCls = (e, c) => (" " + cls(e) + " ").includes(" " + c + " ");
const isButtonLink = (e) => isEl(e) && e.name === "a" && /\b(btn|btn-pill|textlink|btn-pill-solid)\b/.test(cls(e));
const textOf = (e) => du.textContent(e).replace(/\s+/g, " ").trim();
const hasImg = (e) => du.findOne((x) => x.name === "img", [e], true) != null;

function isInlineOnly(e) {
  return kids(e).every((n) => isText(n) || (isEl(n) && INLINE.has(n.name) && !isButtonLink(n) && (n.name === "svg" || isInlineOnly(n))));
}
/** attributes other than class (those go into "ara") */
function extraAttrs(e, skip = []) {
  const out = {};
  for (const [k, v] of Object.entries(e.attribs || {})) {
    if (k === "class" || skip.includes(k)) continue;
    out[k] = v;
  }
  return out;
}
function clean(html) {
  return html.replace(/<!--.*?-->/gs, "");
}
function inner(e) {
  // links inside text get their addresses mapped too
  for (const a of du.findAll((x) => x.name === "a", e.children)) if (a.attribs.href) a.attribs.href = mapHref(a.attribs.href);
  return clean(render(e.children, { encodeEntities: "utf8", decodeEntities: true }));
}
const esc = (s) => s.replace(/&/g, "&amp;").replace(/</g, "&lt;").replace(/>/g, "&gt;").replace(/"/g, "&quot;");

function comment(name, attrs) {
  const a = Object.keys(attrs).length ? " " + JSON.stringify(attrs).replace(/--/g, "\\u002d\\u002d").replace(/</g, "\\u003c").replace(/>/g, "\\u003e") : "";
  return name.startsWith("ara/") ? `wp:${name}${a}` : `wp:${name}${a}`;
}
function wrap(name, attrs, html) {
  return `<!-- ${comment(name, attrs)} -->\n${html}\n<!-- /wp:${name} -->`;
}
function withAra(attrs, ara) {
  const a = { ...attrs };
  const clean = Object.fromEntries(Object.entries(ara).filter(([, v]) => v != null && !(typeof v === "object" && !Object.keys(v).length)));
  if (Object.keys(clean).length) a.ara = clean;
  return a;
}
const classAttr = (c) => (c ? ` class="${esc(c)}"` : "");

/* ───── blocks ───── */
function paragraph(e, tag = e.name) {
  const c = cls(e);
  const attrs = withAra(c ? { className: c } : {}, { tag: tag !== "p" ? tag : null, attrs: extraAttrs(e) });
  return wrap("paragraph", attrs, `<p${classAttr(c)}>${inner(e)}</p>`);
}
function heading(e) {
  const level = +e.name[1];
  const c = cls(e);
  const attrs = withAra({ ...(level !== 2 ? { level } : {}), ...(c ? { className: c } : {}) }, { attrs: extraAttrs(e) });
  return wrap("heading", attrs, `<h${level} class="wp-block-heading${c ? " " + esc(c) : ""}">${inner(e)}</h${level}>`);
}
function group(e, tag = e.name, children = null) {
  const c = cls(e);
  const attrs = withAra({ ...(tag !== "div" ? { tagName: tag } : {}), ...(c ? { className: c } : {}) }, { attrs: extraAttrs(e) });
  const body = (children ?? blockChildren(e)).join("\n\n");
  return wrap("group", attrs, `<${tag} class="wp-block-group${c ? " " + esc(c) : ""}">${body ? "\n" + body + "\n" : ""}</${tag}>`);
}
function rawHtml(e) {
  return wrap("html", {}, clean(render(e, { encodeEntities: "utf8", decodeEntities: true })));
}
/** one image; `holder` is the element around it that the image block stands for (figure/div), or null */
function image(img, holder, tagOverride, picture = null) {
  const { name, url } = mapSrc(img.attribs.src);
  // <picture> with a separate crop for phones: kept in "ara" and rebuilt by the theme
  let phone = null;
  if (picture) {
    const source = kids(picture).find((n) => isEl(n) && n.name === "source");
    const ps = source && mapSrc(source.attribs.srcset || source.attribs.srcSet || "");
    if (ps && ps.name) phone = { phone: `{{imgid:${ps.name}}}`, phoneFor: `{{imgid:${name}}}`, phoneMedia: source.attribs.media };
  }
  if (name && img.attribs.alt && !alts[name]) alts[name] = img.attribs.alt;
  const c = holder ? cls(holder) : "";
  const imgExtra = extraAttrs(img, ["src", "alt", "width", "height", "decoding", "data-nimg"]);
  if (img.attribs.class) imgExtra.class = img.attribs.class;
  if (imgExtra.style === "color:transparent") delete imgExtra.style;
  const tag = tagOverride ?? (holder ? (holder.name === "figure" ? null : holder.name) : "unwrap");
  const attrs = withAra(
    { id: name ? `{{imgid:${name}}}` : undefined, sizeSlug: "full", linkDestination: "none", ...(c ? { className: c } : {}) },
    { tag, attrs: holder ? extraAttrs(holder) : {}, img: imgExtra, ...(phone || {}) },
  );
  if (!name) delete attrs.id;
  const src = name ? `{{img:${name}}}` : url;
  const alt = img.attribs.alt ?? "";
  const json = comment("image", attrs).replace(/"\{\{imgid:([^}]+)\}\}"/g, "{{imgid:$1}}");
  return `<!-- ${json} -->\n<figure class="wp-block-image size-full${c ? " " + esc(c) : ""}"><img src="${src}" alt="${esc(alt)}"${name ? ` class="wp-image-{{imgid:${name}}}"` : ""}/></figure>\n<!-- /wp:image -->`;
}
function button(a) {
  const c = cls(a);
  const arrow = du.findOne((x) => x.name === "svg", a.children, true) != null;
  const text = clean(render(a.children.filter((n) => n.name !== "svg"), { encodeEntities: "utf8", decodeEntities: true })).trim();
  const href = mapHref(a.attribs.href);
  const extra = extraAttrs(a, ["href", "title"]);
  const attrs = withAra({ ...(c ? { className: c } : {}), url: href, ...(a.attribs.title ? { title: a.attribs.title } : {}) }, { arrow: arrow || null, attrs: extra });
  return wrap(
    "button",
    attrs,
    `<div class="wp-block-button${c ? " " + esc(c) : ""}"><a class="wp-block-button__link wp-element-button" href="${esc(href)}"${a.attribs.title ? ` title="${esc(a.attribs.title)}"` : ""}>${text}</a></div>`,
  );
}
/** a container whose children are all button-links becomes the buttons block itself */
function buttons(e, unwrap) {
  const links = unwrap ? [e] : kids(e).filter(isEl);
  const c = unwrap ? "" : cls(e);
  const attrs = withAra(c ? { className: c } : {}, { tag: unwrap ? "unwrap" : e.name !== "div" ? e.name : null, attrs: unwrap ? {} : extraAttrs(e) });
  return wrap("buttons", attrs, `<div class="wp-block-buttons${c ? " " + esc(c) : ""}">\n${links.map(button).join("\n\n")}\n</div>`);
}
function list(e) {
  const c = cls(e);
  const ordered = e.name === "ol";
  const items = kids(e)
    .filter(isEl)
    .map((li) => {
      const lc = cls(li);
      const la = withAra(lc ? { className: lc } : {}, { attrs: extraAttrs(li) });
      return wrap("list-item", la, `<li${classAttr(lc)}>${inner(li)}</li>`);
    });
  const attrs = withAra({ ...(ordered ? { ordered: true } : {}), ...(c ? { className: c } : {}) }, { attrs: extraAttrs(e) });
  const tag = ordered ? "ol" : "ul";
  return wrap("list", attrs, `<${tag} class="wp-block-list${c ? " " + esc(c) : ""}">${items.join("\n\n")}</${tag}>`);
}

/* ───── special components (rebuilt by the theme on render) ───── */
function faq(e) {
  const items = kids(e).filter((n) => isEl(n) && hasCls(n, "faq-item"));
  const det = items.map((it, i) => {
    const q = du.findOne((x) => x.name === "button", [it], true);
    const qSpan = du.findOne((x) => x.name === "span" && !hasCls(x, "faq-icon"), q.children, true);
    const panel = du.findOne((x) => hasCls(x, "faq-panel"), [it], true);
    const p = du.findOne((x) => x.name === "p", [panel], true);
    const attrs = { ...(it.attribs["data-open"] === "true" ? { showContent: true } : {}), summary: inner(qSpan) };
    return wrap(
      "details",
      withAra(attrs, { attrs: { qclass: cls(qSpan) } }),
      `<details class="wp-block-details"${attrs.showContent ? " open" : ""}><summary>${inner(qSpan)}</summary>\n${paragraph(p)}\n</details>`,
    );
  });
  const c = cls(e);
  return wrap(
    "group",
    withAra({ className: ("ara-faq " + c).trim() }, { attrs: extraAttrs(e) }),
    `<div class="wp-block-group ara-faq${c ? " " + esc(c) : ""}">\n${det.join("\n\n")}\n</div>`,
  );
}
function bindBox(e) {
  const title = du.findOne((x) => hasCls(x, "bind-title"), [e], true);
  const body = du.findOne((x) => hasCls(x, "pb-1") && hasCls(x, "pt-5"), [e], true);
  const t = inner(title);
  return wrap(
    "details",
    { className: "ara-bind", summary: t },
    `<details class="wp-block-details ara-bind"><summary>${t}</summary>\n${blockChildren(body).join("\n\n")}\n</details>`,
  );
}
function newsletter() {
  return `<!-- wp:ara/newsletter /-->`;
}

/* ───── tree walk ───── */
function blockFor(e) {
  if (isText(e)) {
    if (e.data.trim()) warnings.push(`loose text: "${e.data.trim().slice(0, 50)}"`);
    return null;
  }
  if (!isEl(e)) return null;
  const c = cls(e);
  if (e.name === "form") return newsletter();
  if (hasCls(e, "bind-box")) return bindBox(e);
  if (kids(e).some((n) => isEl(n) && hasCls(n, "faq-item"))) return faq(e);
  if (hasCls(e, "ab2-timeline") || hasCls(e, "ab2-bar")) return rawHtml(e);
  if (e.name === "svg") return rawHtml(e);
  if (/^h[1-6]$/.test(e.name) && !kids(e).some((n) => isEl(n) && n.name === "button")) return heading(e);
  if (e.name === "img") return image(e, null);
  if (isButtonLink(e)) return buttons(e, true);
  // nothing to read and no picture: pure decoration, kept exactly as it is
  if (!textOf(e) && !hasImg(e)) return rawHtml(e);
  // one picture in a holder (figure / frame / background layer)
  const elKids = kids(e).filter(isEl);
  if (elKids.length === 1 && elKids[0].name === "img" && !kids(e).some((n) => isText(n) && n.data.trim())) return image(elKids[0], e);
  if (elKids.length === 1 && elKids[0].name === "picture" && !kids(e).some((n) => isText(n) && n.data.trim())) {
    const pic = elKids[0];
    const pimg = kids(pic).find((n) => isEl(n) && n.name === "img");
    if (pimg) return image(pimg, e, undefined, pic);
  }
  if ((e.name === "ul" || e.name === "ol") && elKids.every((li) => li.name === "li" && isInlineOnly(li))) return list(e);
  if (elKids.length && elKids.every(isButtonLink) && !kids(e).some((n) => isText(n) && n.data.trim())) return buttons(e, false);
  if (isInlineOnly(e)) return paragraph(e);
  if (e.name === "p") warnings.push(`p with block children: ${c}`);
  return group(e);
}
function blockChildren(e) {
  return kids(e).map(blockFor).filter(Boolean);
}

function meta(doc) {
  const title = du.textContent(du.findOne((x) => x.name === "title", doc.children, true) || { children: [] });
  const d = du.findOne((x) => x.name === "meta" && x.attribs.name === "description", doc.children, true);
  return { title, description: d ? d.attribs.content : "" };
}

/* ───── run ───── */
fs.mkdirSync(OUT, { recursive: true });
const manifest = { pages: {}, posts: {}, blogs: {}, images: [] };

for (const [file, info] of Object.entries(PAGES)) {
  const doc = hp.parseDocument(fs.readFileSync(path.join(SRC, file + ".html"), "utf8"));
  const main = du.findOne((x) => x.name === "main", doc.children, true);
  const html = blockChildren(main).join("\n\n") + "\n";
  fs.writeFileSync(path.join(OUT, info.key + ".html"), html);
  const h1 = du.findOne((x) => x.name === "h1", [main], true);
  manifest.pages[info.key] = { ...info, ...meta(doc), mainClass: cls(main), h1: h1 ? textOf(h1) : "" };
}

for (const [file, info] of Object.entries(POSTS)) {
  const doc = hp.parseDocument(fs.readFileSync(path.join(SRC, file + ".html"), "utf8"));
  const main = du.findOne((x) => x.name === "main", doc.children, true);
  const body = du.findOne((x) => hasCls(x, "post-body"), [main], true);
  const h1 = du.findOne((x) => x.name === "h1", [main], true);
  const img = du.findOne((x) => x.name === "img", [main], true);
  // the article is plain WordPress content: paragraphs, H2 and lists, no classes needed
  const out = [];
  const walk = (n) => {
    for (const c of kids(n)) {
      if (!isEl(c)) continue;
      if (c.name === "section") walk(c);
      else if (c.name === "p") out.push(wrap("paragraph", {}, `<p>${inner(c)}</p>`));
      else if (c.name === "h2") out.push(wrap("heading", {}, `<h2 class="wp-block-heading">${inner(c)}</h2>`));
      else if (c.name === "ul")
        out.push(wrap("list", {}, `<ul class="wp-block-list">${kids(c).filter(isEl).map((li) => wrap("list-item", {}, `<li>${inner(li)}</li>`)).join("\n\n")}</ul>`));
      else warnings.push(`post: ${c.name}`);
    }
  };
  walk(body);
  fs.writeFileSync(path.join(OUT, info.key + ".html"), out.join("\n\n") + "\n");
  const words = textOf(body).split(" ").length;
  manifest.posts[info.key] = { ...info, ...meta(doc), title: textOf(h1), seoTitle: meta(doc).title, image: mapSrc(img.attribs.src).name, alt: img.attribs.alt, words };
}

for (const [file, info] of Object.entries(BLOGS)) {
  const doc = hp.parseDocument(fs.readFileSync(path.join(SRC, file + ".html"), "utf8"));
  manifest.blogs[info.key] = { ...info, ...meta(doc) };
  // the opening lines shown on the blog overview become the article's excerpt
  const ex = du.findOne((x) => x.name === "p" && x.parent && hasCls(x.parent, "post-feature-card"), doc.children, true);
  const post = info.lang === "de" ? "post-de" : "post-en";
  if (ex && manifest.posts[post]) manifest.posts[post].excerpt = textOf(ex);
}

/* photos that go into the media library without being placed on a page, so she can swap them in herself:
   home-speaking-c1 is her other Speaking cut (C1; the page shows C5, home-speaking.jpg) */
const LIBRARY_ONLY = ["media/home-speaking-c1.jpg"];
manifest.images = [...new Set([...images, ...LIBRARY_ONLY])].sort();
manifest.alts = alts;
fs.writeFileSync(path.join(OUT, "manifest.json"), JSON.stringify(manifest, null, 2));
if (warnings.length) console.log([...new Set(warnings)].join("\n"));
console.log("pages", Object.keys(manifest.pages).length, "posts", Object.keys(manifest.posts).length, "images", manifest.images.length);
