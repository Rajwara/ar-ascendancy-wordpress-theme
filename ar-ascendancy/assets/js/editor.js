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
})(window.wp);
