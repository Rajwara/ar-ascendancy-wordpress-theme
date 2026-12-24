# A.R. ASCENDANCY – WordPress theme

WordPress version of the A.R. ASCENDANCY website (Next.js prototype). The layout, animations and
responsive behaviour match the prototype. Texts, images, colours and links can be edited in WordPress.
German is the main language and English lives under `/en/`.

The ready-to-upload theme is `dist/ar-ascendancy.zip` (build it with `npm install && npm run zip`).

---

## 1. Installation (about 10 minutes)

Needs WordPress 6.5 or newer (tested on 7.2) and PHP 7.4 or newer.

1. **Plugins → Add New**: install and activate these three free plugins:
   - **Polylang** (languages)
   - **Rank Math SEO** (search engines)
   - **MC4WP: Mailchimp for WordPress** (newsletter)

   Polylang and Rank Math each open a setup wizard. You can **skip both**: the next step configures everything.
2. **Appearance → Themes → Add New → Upload Theme**: upload `ar-ascendancy.zip`, then click **Activate**.
3. **Appearance → A.R. Setup**: click **Setup ausführen**. This creates:
   - the languages German (default, no prefix) and English (`/en/`)
   - all pages in both languages, linked as translations
   - the first blog article in DE and EN
   - all 20 design photos in the Media Library, with alt texts
   - the main menu and the legal menu for each language
   - Rank Math titles and descriptions, the front page, the blog page and the permalinks
   On shared hosting (IONOS and similar) the first run can stop after about 20 seconds with the message
   "Noch … Bilder offen": new photos take a few seconds each on the server. Click **Setup ausführen** again
   until the message is gone and "Fertig" appears; every run continues where the last one stopped.
4. Open the website. Done.

Running the setup again only adds what is missing. It also swaps in design photos that changed in a
theme update: the same Media Library item gets the new picture, so every page that shows it updates.
Photos Alina uploaded herself are never touched. Tick **Überschreiben** only if you want to reset the
pages to the original design content; any edits to those pages are lost.

| Page | German | English |
|---|---|---|
| Home | `/` | `/en/` |
| 1:1 offer | `/angebot/` | `/en/offers/` |
| About | `/about/` | `/en/about-me/` |
| Blog | `/blog/` | `/en/articles/` |
| Article | `/blog/<slug>/` | `/en/blog/<slug>/` |
| Legal notice | `/impressum/` | `/en/legal-notice/` |
| Privacy | `/datenschutz/` | `/en/privacy-policy/` |

The free version of Polylang needs a different slug for each language, so a few English URLs differ from
the prototype (`/en/about-me/`, `/en/articles/`).

## 2. After installation

- **Newsletter (Mailchimp)**:
  1. Go to **MC4WP → Mailchimp** and paste the Mailchimp API key.
  2. Go to **Appearance → Customize → A.R. ASCENDANCY → Newsletter** and pick the audience. If there is only one audience, it is used automatically.

  Sign-ups use double opt-in. They are tagged `website-de` or `website-en` and get the first name (FNAME) and language. Until Mailchimp is connected, the form shows "Die Anmeldung wird mit dem Launch der Website freigeschaltet."
- **Calendly**: all "Kostenfreies Erstgespräch" buttons use one link: **Customize → A.R. ASCENDANCY → Links**. It is currently a placeholder; paste the real Calendly link there. LinkedIn, YouTube and the e-mail address are in the same section.
- **Google Analytics 4 (optional)**: paste the Measurement ID (`G-…`) under **Customize → A.R. ASCENDANCY → Analytics**. Only then does the site show a small cookie banner ("Ablehnen" / "Akzeptieren", both equal). Google is loaded only after "Akzeptieren"; nothing is sent before. A "Cookie-Einstellungen" link in the footer lets visitors change their choice; withdrawing removes the `_ga` cookies. In Google Analytics, set data retention to 14 months (Admin → Data collection → Data retention) and accept the data processing terms. Without an ID there is no banner and no Google request. The privacy policy already describes GA4 this way.
- **SEO (Rank Math)**: finish Rank Math's setup wizard first (connect a free account or click "Skip"); until then it outputs no titles, descriptions or previews at all. Then run A.R. Setup once more: it sets the brand, logo, LinkedIn and the share pictures. Each page's title and description are in the Rank Math box under the editor.
- **Google Search Console** needs no code in the theme: verify the domain with a DNS TXT record at IONOS, or paste the HTML tag into Rank Math → General Settings → Webmaster Tools.
- **Before launch**: under **Settings → Reading**, keep "Discourage search engines" on while testing and turn it off at launch. The privacy policy (DE and EN) is complete but still a draft for Alina to review. Once she has approved the text, delete the grey "Entwurf"/"Draft" note at the top and the four small "Ergänzt von PENAXIS · bitte prüfen" / "Added by PENAXIS · please review" marks (sections 6–9) in the editor: each is its own paragraph block, so select it and remove it. If the IONOS data processing agreement (AVV) is signed by then, update the hosting section to say so.

- **Coming soon page**: install the separate plugin `dist/ar-coming-soon.zip` (Plugins → Add New → Upload Plugin), then switch it on under **Settings → Coming Soon**. Visitors see a page in the A.R. ASCENDANCY design (DE, and EN under /en/) with e-mail, LinkedIn, an optional countdown ("In 24 Stunden" button, can switch the site on by itself), a login link and an optional newsletter form; logged-in editors see the real site, Impressum and Datenschutz open inside the coming soon frame without the site menu, and a guest preview link shows the site to others without a login. For the launch, untick and save. Details in `ar-coming-soon/readme.txt`.

## 3. Editing guide (for Alina)

| What | Where |
|---|---|
| Page texts and images | **Pages** → open the page → click the text or image and change it. Use **Replace** on an image to pick a new photo. |
| English version of a page | Pages list → the EN column (pencil icon), or the language box in the editor sidebar |
| Brand colours | **Appearance → Customize → A.R. ASCENDANCY → Farben**. Changes apply to the whole site. |
| Header and footer texts, slogan, newsletter texts | **Customize → A.R. ASCENDANCY → Texte**, for each language |
| Menus | **Appearance → Menus** (Hauptmenü, Rechtliches, Main menu, Legal) |
| New blog article | **Posts → Add New**: title, text and a **featured image** (shown at the top and in the overview). The excerpt is used as the teaser. Then click "+" in the language box to write the English version. |
| SEO title and description | Rank Math box below the editor |
| Favicon (browser tab, phone home screen) | Set to the gold monogram on brown by A.R. Setup. To change it: **Customize → Site Identity → Site Icon** (square picture, at least 512 × 512 px). Without one, the theme's icon is used. |

Tips:
- **Line breaks in headings: Shift+Enter.** The big headings are shown line by line, with each line
  sliding in. Each Shift+Enter line becomes one animated line on the site. Plain Enter would start a new
  block instead. The gold separator "•" is just typed as a normal character. If a line ends up too long
  for the column, it wraps instead of being cut off.
- Editing text inside existing blocks is safe. The design is built from normal WordPress blocks with extra
  design settings, so you can also duplicate, move or delete blocks.
- **New paragraph:** pressing Enter at the end of a paragraph (or adding one with "+") gives the new paragraph
  the same look as the one before it, as in a word processor.
- **More FAQ questions, list points, buttons:** select one and use **Duplicate** (⋮ menu or Ctrl+Shift+D),
  then change the text. The copy keeps the design.
- **Longer texts are fine.** Headings, price boxes and labels that are normally kept on one line move to a
  second line when an edited text no longer fits, instead of being cut off or pushing past the screen edge.
- **Renaming a page** does not change the menu. Menu labels are edited in **Appearance → Menus**. If the
  menu gets too long for the header, the site switches to the ☰ menu automatically.
- Animations are switched off in the editor so every element is visible. They run on the live site.
- The page template "Design – volle Breite" is for the design pages. A new page without it gets a simple text layout, like Impressum.

Writing blog articles:
- The editor shows the article as it will look on the site: centred column, title, headings and lists.
- **Heading (H2)** gets the large Bodoni initial letter of the design. Use **H3** for a smaller subheading without it.
- Paragraphs, lists, quotes, pull quotes, images with captions, galleries, columns, tables, buttons,
  separators, left/right aligned images and YouTube embeds are all styled. Other blocks show in a plain layout.
- **Featured image** (sidebar → Post): shown at the top of the article and in the overview. Without one,
  the overview shows the monogram instead.
- **Excerpt** (sidebar → Post): the teaser in the overview. If left empty, the first sentences are used.
- **English version:** in **Posts**, click the **+** in the EN column of the article (or the "+" in the
  language box in the editor). This links the two versions, so the DE/EN switch on the article jumps to the
  translation. The featured image is copied over. An English post created via "Add New" on its own is
  not linked.
- The overview shows 10 articles per page (Settings → Reading), then page numbers appear.

## 4. For developers

Changes in 1.4.2: privacy policy approved by Alina: the draft note at the top and the four "Ergänzt von PENAXIS ·
bitte prüfen" / "Added by PENAXIS · please review" lines (sections 6 to 9) removed in DE and EN. The article
"Zwischen zwei Realitäten" is on hold ("hold" in manifest.json): A.R. Setup neither creates nor changes it until
it is approved; remove "hold" to bring it back.

Changes in 1.4.1: blog article per Alina's feedback of 24 Dec: her explanation paragraph (summer without money,
Jobcenter), "No way!" and "Exactly." removed (they were notes, not article text); CLARITY · DECISION · ASCENT centred.
Run A.R. Setup with "overwrite".

Changes in 1.4.0: the article "Zwischen zwei Realitäten" / "Between two realities" with Alina's corrections (DE first,
then the English translation, from Akram's updated file of 24 Dec): new passages, her standards paragraph, CLARITY ·
DECISION · ASCENT, the signature "Xo, Alina." in her script and burgundy, new meta descriptions, "persönliche
Veränderung" / "personal transition" as second focus keyword. Run A.R. Setup with "overwrite" to replace the text.

Changes in 1.3.9: second blog article (DE/EN), "Zwischen zwei Realitäten" / "Between two realities", with its SEO title,
description and focus keyword, scheduled for Friday 25 Dec 2026, 14:00 (site time zone); WordPress publishes it then by
itself. Its photo follows (the importer leaves articles without a photo file alone). Design buttons inside articles keep
their own colours. Run A.R. Setup once (no "overwrite" needed: new articles are always created).

Changes in 1.3.8: Google Search Console verification without uploading a file: the site answers
/googleae0531594a06921d.html (only that name) with Google's verification line, also behind the Coming Soon page.

Changes in 1.3.7: 1.3.6 undone (client): "Her Ascendancy" centred under the claim again, as before 1.3.6.

Changes in 1.3.5: 1.3.4 undone. The gold edge did not stop Safari's white frame in dark mode (Safari frames dark
tab icons whatever their outline), so the favicon is the plain brown tile again, exactly as before 1.3.4.

Changes in 1.3.3: 1.3.2 undone ("Berlin" stays in all descriptions and the footer line, as before).

Changes in 1.3.1: the client's German SEO changes mirrored in English (About "storytelling", blog page, first article).

Changes in 1.3.0 (client, 23 Dec): new SEO description for the German blog page ("Blog von Alina Rogall: …").

Changes in 1.2.9 (client, 23 Dec): the homepage card on phones uses the uncropped original of the vest photo,
exactly as in the Friday version (face at the top, vest and bag below), with the heading below her chin on every phone.

Changes in 1.2.8 (client, 23 Dec): "Ready for your new reality?" card on phones like the Friday version: her face
at the top, the heading always below her chin on every phone, heading size follows the screen width.

Changes in 1.2.7 (client feedback, 23 Dec): "Her Ascendancy" back under the slogan (1.2.6 undone); Speaking photo
back to the original; 1:1 page on phones text first again; pain points on phones: her photo whole at the top, the
canvas below it, no overlap; English Clarity Mirror text keeps "It supports" together; SEO descriptions for About
("Storytelling") and the first blog article ("(kurze) Auszeiten"). Run A.R. Setup with "overwrite" after updating.

Changes in 1.2.6: homepage, "Her Ascendancy" moved out of the text column and centred on its own above
"Ready to meet the standard?" (DE/EN). Run A.R. Setup with "overwrite" after updating.

Changes in 1.2.5: on phones the same photo fills the whole "Ready for your new reality?" card from the top, without
the empty strip of 1.2.4.

Changes in 1.2.4: on phones the "Ready for your new reality?" card on the homepage shows Alina's photo at the top
with her whole face free, and the heading starts below her chin. Desktop unchanged.

Changes in 1.2.3 (client feedback, 22 Dec): 1:1 page – Clarity Mirror and Priority Support Slot headings in the
same type as "Investition" (no more Caviar Dreams); "24 Std.", "Montag-Freitag", "angegebenen Geschäftszeiten" and
the English equivalents in bold; Alina's new English texts for both tools; on phones two line breaks in the German
Clarity Mirror text, the photo before the text at the top of the page, and her photo alone filling the pain points
section. Homepage – the Speaking photo slightly warmer. WebP copies are renewed when an original is replaced.
Run A.R. Setup with "overwrite" after updating, so the page texts and the Speaking photo are refreshed.

Changes in 1.2.2 (speed, `inc/webp.php`): every JPEG/PNG in the media library gets a WebP copy next to it
(`name.jpg.webp`, about 35-40 % smaller at the same look), made on upload/edit and for existing pictures by
A.R. Setup (re-run it once after updating; in portions if the server is slow). The site serves the copies by
rewriting only the `src`/`srcset` addresses, so markup, layout and animations are unchanged; the originals stay
for share images, the editor and downloads. A tiny inline script puts the original back in the rare browser
without WebP. Deleting a picture deletes its copy. Fonts are unchanged. Also: the share-image language swap now
works in both directions (German pages showed the English picture once the English one had been stored).

Changes in 1.2.1 (on-page SEO, `inc/seo.php`): A.R. Setup configures Rank Math once (brand as organisation with
logo and LinkedIn, branded share pictures `assets/images/share-de.jpg` / `share-en.jpg` as default preview image
per language, no author labels in link previews, author archive off so the login name is never public), normal
pages carry WebPage data without "Article"/author, articles name Alina Rogall as author. The setup page warns when
Rank Math's own setup (account or "Skip") is not finished: until then Rank Math prints nothing at all.

Changes in 1.2.0 (prototype update 7): offers page texts (Clarity Mirror and Priority Support Slot rewritten,
tool names in Caviar Dreams, WhatsApp Business instead of Telegram, contract matters via e-mail), the golden
canvas behind the pain points on phones (`.haltung-bg.phone-fill`), privacy policy (phone calls for first
conversations, WhatsApp Business section instead of Telegram), six refreshed photos (about-2023, about-heute,
about-heute-d, home-cta-m, offer-hero, offer-quote; A.R. Setup replaces them in place), square favicon with a larger mark.

Changes in 1.1.9 (prototype update 6): about page (photo position on phones and tablets), offers wording,
privacy policy (GA4 after consent, Search Console, Zoom, Telegram Business, IONOS AVV, highlighted Art. 21 box),
cookie banner for GA4 (`inc/consent.php`, `consent()` in theme.js), new favicon (flat gold mark on brown; A.R. Setup
updates the theme's own icon but never one chosen by hand), phone menu without blur while open. Speed: leaner
`<head>` (no RSD/shortlink/REST/oEmbed discovery links or comments feed), WordPress's unused default colour and
gradient presets removed from the inline styles (about 7 KB less HTML per page), header monogram served at its
shown size, logo link name starts with its visible text.

```
ar-ascendancy/            the theme (this folder is what gets zipped)
  functions.php           loads inc/*
  inc/setup.php           theme supports, assets, front-end CSS clean-up
  inc/blocks.php          render filter: turns block output back into the prototype markup
  inc/template.php        menus, language switch, page lookup helpers
  inc/i18n.php            DE/EN interface texts (some editable in the Customizer)
  inc/customizer.php      colours, links, texts
  inc/newsletter.php      newsletter form + Mailchimp (MC4WP) AJAX handler
  inc/importer.php        A.R. Setup page and `wp ara setup [--overwrite]`
  header.php footer.php page.php single.php home.php 404.php
  assets/js/theme.js      all animations and interactions (no dependencies)
  assets/js/theme.min.js  minified copy that the site loads (`npm run build:js`; the source is used if it is newer)
  assets/js/editor.js     registers the extra "ara" block attribute in the editor
  src/theme.css           Tailwind source (prototype globals.css + WordPress additions)
  assets/css/theme.css    compiled CSS (commit after `npm run build:css`)
  content/                page/post content in block markup + images, used by the importer
  content/image-sizes.json  how wide each design photo is shown (the `sizes` hint for srcset)
tools/convert/convert.mjs converts rendered prototype HTML into content/*.html
tools/sizes/build.mjs     builds content/image-sizes.json from measured photo widths
tools/zip.sh              builds CSS + minified JS and dist/ar-ascendancy.zip (src/ is left out)
```

- Privacy (must stay true for the privacy policy): the front end loads nothing from other servers (fonts,
  scripts and pictures are local; Calendly and LinkedIn are plain links), sets no cookies for visitors (the
  Polylang language cookie is switched off in `inc/setup.php`, the language comes from the address), and accepts
  no comments or pingbacks. Do not add analytics, embeds (YouTube, Calendly widget) or tracking plugins without
  updating the privacy policy, and keep Rank Math's Analytics module disconnected.
- Page weight: fonts are WOFF2 (all characters kept), logos are sized to 3× their largest display size, and
  design photos get exact `sizes` hints, so phones and desktops download only the photo size they show.
  After a layout change that alters photo widths, measure the displayed width of each design photo at several
  viewport widths (`{"photo.jpg": {"390": 348, "1440": 498, …}}`) and run
  `npm run sizes -- measure.json ar-ascendancy/content/image-sizes.json`.

- Uses Tailwind 4: after adding new utility classes in PHP or content, run `npm run build:css`. Classes typed in the editor's "Additional CSS class" field only work if they already exist in the compiled CSS.
- On the front end, WordPress's own block CSS is removed. The theme renders the exact prototype markup, and
  core's unlayered rules would otherwise override the layered Tailwind styles. Colour and font-size preset
  classes are kept.
- Design texts whose lines are wrapper spans (`.lines` headings, `.about-h1`, `.ab2-byline`, …) are stored as
  plain text with `<br>` and rebuilt on output (`ara_text_structure()` in `inc/blocks.php`, and the same
  list in `tools/convert/simplify.mjs`). Older content that still holds the spans is read the same way. In
  `theme.js`, `fitLines()` lets a nowrap line wrap only when it is clearly too long, which only happens
  after an edit.
- Background photos with a separate phone crop (`<picture>`) keep the phone version in `ara.phone`. It is
  only used while the block still shows the photo it was cut from (`ara.phoneFor`). After the photo is
  replaced, the new one is shown on all screens.
- Photos that should be in the media library without being on a page (her alternatives) are listed in
  `LIBRARY_ONLY` in `tools/convert/convert.mjs` (currently `home-speaking-c1.jpg`, the C1 Speaking cut).
- Updating from a new prototype version: render its pages to HTML, run `npm run convert -- <html dir>
  ar-ascendancy/content`, then `npm run simplify`, copy the changed photos into `content/media`, and port
  CSS changes from `globals.css` into `src/theme.css`.
- Each block can carry an `ara` attribute (`tag`, `attrs`, `arrow`). The render filter uses it to output the
  original element, for example a `<span>` instead of a `<p>`, plus `style` and `data-*` attributes, without
  breaking block validation.
- The prototype's internal pages (/typografie, /zugang, /bilder, /about-v2) and the access-key gate were
  left out on purpose.
