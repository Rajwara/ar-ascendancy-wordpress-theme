/**
 * Block editor additions:
 *  - every block keeps the design's extra attributes ("ara", see inc/blocks.php) when a page is saved
 *  - the newsletter form block
 */
(function (wp) {
  var el = wp.element.createElement;

  wp.hooks.addFilter("blocks.registerBlockType", "ara/attributes", function (settings) {
    settings.attributes = Object.assign({}, settings.attributes, { ara: { type: "object" } });
    return settings;
  });

  wp.blocks.registerBlockType("ara/newsletter", {
    apiVersion: 3,
    title: "Newsletter-Formular",
    description: "Anmeldeformular für den Newsletter (Mailchimp). Texte und Sprache kommen automatisch.",
    category: "widgets",
    icon: "email",
    supports: { html: false },
    edit: function () {
      var props = wp.blockEditor.useBlockProps({ className: "ara-newsletter-placeholder" });
      return el(
        "div",
        props,
        el("strong", null, "Newsletter-Formular"),
        el("p", null, "Vorname, E-Mail, Einwilligung und Button – auf der Website im Design. Mailchimp-Verbindung: Design → Customizer → A.R. ASCENDANCY → Newsletter.")
      );
    },
    save: function () {
      return null;
    },
  });

  /*
   * Design pages: a new paragraph (Enter at the end of a paragraph, the "+" inserter, pasted text) takes the
   * look of the paragraph it continues, like in a word processor. Without this it would come out as plain,
   * smaller text without spacing, as WordPress does not carry a paragraph's style over to the next one.
   */
  (function () {
    var data = wp.data, known = null, last = null;
    var sel = function () { return data.select("core/block-editor"); };
    var base = function (c) { return String(c || "").split(/\s+/).filter(function (x) { return x && !/^!?mt-/.test(x); }).sort().join(" "); };
    var styleOf = function (b) {
      var ara = b.attributes.ara || {}, keep = {};
      if (ara.tag) keep.tag = ara.tag;
      var at = {};
      Object.keys(ara.attrs || {}).forEach(function (k) { if (k === "data-s" || k === "style") at[k] = ara.attrs[k]; });
      if (Object.keys(at).length) keep.attrs = at;
      return { className: b.attributes.className, ara: Object.keys(keep).length ? keep : undefined };
    };
    var isDesign = function () {
      var ed = data.select("core/editor");
      if (!ed || ed.getCurrentPostType() !== "page") return false;
      return sel().getClientIdsWithDescendants().some(function (id) { var b = sel().getBlock(id); return b && b.attributes.ara; });
    };
    var design = null;
    data.subscribe(function () {
      var ids = sel().getClientIdsWithDescendants();
      if (ids === last) return;
      last = ids;
      if (!ids.length) return;
      if (known === null) { known = new Set(ids); design = isDesign(); return; }
      var fresh = ids.filter(function (id) { return !known.has(id); });
      ids.forEach(function (id) { known.add(id); });
      if (!design || !fresh.length) return;
      fresh.forEach(function (id) {
        var b = sel().getBlock(id);
        if (!b || b.name !== "core/paragraph" || b.attributes.className || b.attributes.ara) return;
        var root = sel().getBlockRootClientId(id), order = sel().getBlockOrder(root), i = order.indexOf(id);
        var prev = i > 0 ? sel().getBlock(order[i - 1]) : null, next = i < order.length - 1 ? sel().getBlock(order[i + 1]) : null;
        var p = prev && prev.name === "core/paragraph" && prev.attributes.className ? prev : null;
        var n = next && next.name === "core/paragraph" && next.attributes.className ? next : null;
        // between two paragraphs of one kind: the spacing of the following one; otherwise the one above
        var src = p && n && base(p.attributes.className) === base(n.attributes.className) ? n : p || n;
        if (!src) return;
        var d = data.dispatch("core/block-editor");
        if (d.__unstableMarkNextChangeAsNotPersistent) d.__unstableMarkNextChangeAsNotPersistent();
        d.updateBlockAttributes(id, styleOf(src));
      });
    });
  })();
})(window.wp);
