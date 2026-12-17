/**
 * A.R. ASCENDANCY — motion and interaction, ported 1:1 from the design's React components
 * (Header, Reveal, Stagger, Drift, ScrollLine, Steps, Faq, BindingBox, OfferPlans, StoryPanel/StoryBar,
 * Newsletter). Plain JavaScript, no libraries. Everything honours prefers-reduced-motion through the CSS.
 */
(function () {
  "use strict";

  var doc = document;
  var $$ = function (sel, root) {
    return Array.prototype.slice.call((root || doc).querySelectorAll(sel));
  };
  var reduced = window.matchMedia("(prefers-reduced-motion: reduce)").matches;

  /** Run fn on scroll/resize, at most once per frame. */
  function onScrollFrame(fn) {
    var raf = 0;
    var tick = function () {
      if (!raf)
        raf = requestAnimationFrame(function () {
          raf = 0;
          fn();
        });
    };
    fn();
    window.addEventListener("scroll", tick, { passive: true });
    window.addEventListener("resize", tick);
  }

  /** Add a class once the element enters the viewport (threshold 0: tall blocks must work too). */
  function whenVisible(els, margin, cls) {
    if (!els.length) return;
    if (!("IntersectionObserver" in window)) {
      els.forEach(function (el) { el.classList.add(cls); });
      return;
    }
    var io = new IntersectionObserver(
      function (entries) {
        entries.forEach(function (e) {
          if (e.isIntersecting) {
            e.target.classList.add(cls);
            io.unobserve(e.target);
          }
        });
      },
      { rootMargin: "0px 0px " + margin + " 0px", threshold: 0 }
    );
    els.forEach(function (el) { io.observe(el); });
  }

  function swap(el, from, to) {
    (from || "").split(/\s+/).forEach(function (c) { if (c) el.classList.remove(c); });
    (to || "").split(/\s+/).forEach(function (c) { if (c) el.classList.add(c); });
  }

  /* ───── Header: background once scrolled, mobile menu ───── */
  function header() {
    var h = doc.querySelector(".site-header");
    if (!h) return;
    var scrolled = null;
    var open = false;
    var set = function () {
      var s = window.scrollY > 24;
      if (s === scrolled) return;
      scrolled = s;
      if (open) return; // the open phone menu keeps the plain cream header
      swap(h, s ? h.dataset.top : h.dataset.scrolled, s ? h.dataset.scrolled : h.dataset.top);
    };
    /* While the phone menu is open the header has no blur and no transition: a backdrop-filter makes the
       header the frame for the fixed full-screen menu, which then only covered the header and let the page
       show through (prototype, 17 Dec). */
    var FX = "transition-[background-color,box-shadow,backdrop-filter] duration-500";
    var plain = function (v) {
      var state = scrolled ? h.dataset.scrolled : h.dataset.top;
      if (v) swap(h, FX + " " + state, "bg-cream");
      else swap(h, "bg-cream", FX + " " + state);
    };
    set();
    window.addEventListener("scroll", set, { passive: true });

    var btn = h.querySelector(".menu-toggle");
    var menu = doc.getElementById("mobile-menu");
    if (!btn || !menu) return;

    // If the menu no longer fits next to the logo (longer labels, more items), use the phone menu instead
    var row = h.firstElementChild, nav = h.querySelector(".main-nav");
    var compact = function () {
      if (!row || !nav) return;
      h.classList.remove("nav-compact");
      if (getComputedStyle(nav).display === "none") return;
      if (row.scrollWidth > row.clientWidth + 1 || nav.getBoundingClientRect().right > doc.documentElement.clientWidth) h.classList.add("nav-compact");
    };
    compact();
    if (doc.fonts && doc.fonts.ready) doc.fonts.ready.then(compact);
    window.addEventListener("load", compact);
    var ct;
    window.addEventListener("resize", function () { clearTimeout(ct); ct = setTimeout(compact, 120); });
    var bars = $$("[data-open]", btn);
    var toggle = function (v) {
      if (v !== open) plain(v);
      open = v;
      btn.setAttribute("aria-expanded", String(v));
      btn.setAttribute("aria-label", v ? btn.dataset.labelClose : btn.dataset.labelOpen);
      bars.forEach(function (b) { swap(b, v ? "" : b.dataset.open, v ? b.dataset.open : ""); });
      swap(menu, v ? menu.dataset.closed : menu.dataset.open, v ? menu.dataset.open : menu.dataset.closed);
      doc.body.style.overflow = v ? "hidden" : "";
    };
    btn.addEventListener("click", function () { toggle(!open); });
    $$("a", menu).forEach(function (a) {
      a.addEventListener("click", function () { toggle(false); });
    });
  }

  /* ───── Consent: Google Analytics only after "Akzeptieren" (inc/consent.php) ───── */
  function consent() {
    var bar = doc.getElementById("ara-consent");
    if (!bar) return;
    var id = bar.dataset.ga, KEY = "ara_consent", YEAR = 365 * 864e5, loaded = false;
    var get = function () {
      try {
        var v = JSON.parse(localStorage.getItem(KEY) || "null");
        return v && v.t && Date.now() - v.t < YEAR ? v.c : null; // ask again after 12 months
      } catch (e) { return null; }
    };
    var put = function (c) {
      try { localStorage.setItem(KEY, JSON.stringify({ c: c, t: Date.now() })); } catch (e) {}
    };
    var load = function () {
      if (loaded || !id) return;
      loaded = true;
      window.dataLayer = window.dataLayer || [];
      window.gtag = function () { window.dataLayer.push(arguments); };
      window.gtag("js", new Date());
      window.gtag("config", id);
      var s = doc.createElement("script");
      s.async = true;
      s.src = "https://www.googletagmanager.com/gtag/js?id=" + encodeURIComponent(id);
      doc.head.appendChild(s);
    };
    // consent withdrawn: let Google's _ga cookies expire on this host and its parent domains
    var expire = function () {
      var parts = location.hostname.split(".");
      doc.cookie.split(";").forEach(function (c) {
        var n = c.split("=")[0].trim();
        if (!/^_ga/.test(n)) return;
        var gone = n + "=; expires=Thu, 01 Jan 1970 00:00:00 GMT; path=/";
        doc.cookie = gone;
        for (var i = 0; i < parts.length - 1; i++) doc.cookie = gone + "; domain=." + parts.slice(i).join(".");
      });
    };
    var show = function (v) {
      bar.hidden = !v;
      if (v) bar.focus({ preventScroll: true }); // the card, not a button: neither choice is pre-selected
    };
    bar.addEventListener("click", function (e) {
      var b = e.target.closest("[data-consent]");
      if (!b) return;
      var c = b.dataset.consent, was = get();
      put(c);
      show(false);
      if (c === "granted") load();
      else if (was === "granted" || loaded) { expire(); location.reload(); }
    });
    $$("[data-consent-open]").forEach(function (a) {
      a.addEventListener("click", function (e) { e.preventDefault(); show(true); });
    });
    var c = get();
    if (c === "granted") load();
    else if (!c) show(true);
  }

  /* ───── Reveal (fade-up, masked lines, image settle) ───── */
  function reveal() {
    whenVisible($$(".reveal, .lines, .img-reveal"), "-12%", "is-visible");
  }

  /* ───── Stagger: children with data-s animate in order ───── */
  function stagger() {
    var panels = $$(".stagger.offer-panel");
    $$(".stagger").forEach(function (el) {
      var step = parseInt(el.dataset.step || "95", 10);
      var base = el.dataset.base ? parseInt(el.dataset.base, 10) : panels.indexOf(el) > 0 ? panels.indexOf(el) * 120 : 0;
      $$("[data-s]", el).forEach(function (it, i) {
        it.style.setProperty("--d", base + i * step + "ms");
      });
    });
    whenVisible($$(".stagger"), "-14%", "is-visible");
  }

  /* ───── Drift: a few pixels of vertical movement for .drift pictures ───── */
  function drift() {
    if (reduced) return;
    var els = $$(".drift");
    if (!els.length) return;
    onScrollFrame(function () {
      var vh = window.innerHeight;
      els.forEach(function (el) {
        var r = el.getBoundingClientRect();
        if (r.bottom < -80 || r.top > vh + 80) return;
        var own = parseFloat(el.style.getPropertyValue("--drift")) || 0;
        var center = r.top - own + r.height / 2;
        var t = Math.max(-0.6, Math.min(0.6, (center - vh / 2) / vh));
        var next = Math.round(-t * 20);
        if (next !== own) el.style.setProperty("--drift", next + "px");
      });
    });
  }

  /* ───── Reading line along the top edge ───── */
  function scrollLine() {
    var el = doc.querySelector(".scroll-line");
    if (!el) return;
    onScrollFrame(function () {
      var max = doc.documentElement.scrollHeight - window.innerHeight;
      el.style.transform = "scaleX(" + (max > 0 ? Math.min(1, window.scrollY / max) : 0) + ")";
    });
  }

  /* ───── Process graphics: drawn in once ───── */
  function steps() {
    $$(".steps, .rings").forEach(function (ol) {
      var items = $$(":scope > li", ol);
      if (ol.classList.contains("steps")) ol.style.setProperty("--n", items.length);
      items.forEach(function (li, i) { li.style.setProperty("--i", i); });
      // numbering follows the order, also when a station is added or removed in the editor
      items.forEach(function (li, i) {
        var no = li.querySelector(".step-no, .ring");
        if (no && /^\d+$/.test(no.textContent.trim())) no.textContent = String(i + 1);
      });
    });
    whenVisible($$(".draws"), "-20%", "is-drawn");
  }

  /* ───── FAQ: one answer open at a time ───── */
  function faq() {
    var groups = [];
    $$(".faq-item").forEach(function (it) {
      var parent = it.parentNode;
      if (groups.indexOf(parent) < 0) groups.push(parent);
    });
    groups.forEach(function (g) {
      var items = $$(":scope > .faq-item", g);
      items.forEach(function (it) {
        var b = it.querySelector(".faq-btn");
        b.addEventListener("click", function () {
          var wasOpen = it.getAttribute("data-open") === "true";
          items.forEach(function (o) {
            o.setAttribute("data-open", "false");
            o.querySelector(".faq-btn").setAttribute("aria-expanded", "false");
          });
          if (!wasOpen) {
            it.setAttribute("data-open", "true");
            b.setAttribute("aria-expanded", "true");
          }
        });
      });
    });
  }

  /* ───── "Binding for all offers": open on wide screens, folded on phones ───── */
  function bindBox() {
    $$(".bind-box").forEach(function (box) {
      var b = box.querySelector(".bind-btn");
      var fold = box.querySelector(".fold");
      var set = function (v) {
        b.setAttribute("aria-expanded", String(v));
        fold.setAttribute("data-open", String(v));
      };
      if (window.matchMedia("(min-width: 1024px)").matches) set(true);
      b.addEventListener("click", function () { set(fold.getAttribute("data-open") !== "true"); });
    });
  }

  /* ───── Offers side by side: shorter cards stay in view beside the longest ───── */
  function plans() {
    var cards = $$(".plan.is-sticky");
    if (!cards.length) return;
    var wide = window.matchMedia("(min-width: 1024px)");
    var place = function () {
      var vh = window.innerHeight;
      cards.forEach(function (c) {
        c.style.top = wide.matches ? Math.min(112, vh - c.offsetHeight - 24) + "px" : "";
      });
    };
    place();
    if ("ResizeObserver" in window) {
      var ro = new ResizeObserver(place);
      cards.forEach(function (c) { ro.observe(c); });
    }
    window.addEventListener("resize", place);
  }

  /* ───── About: picture and timeline follow the part of the story being read ───── */
  function story() {
    var scenes = $$("[data-scene]");
    if (!scenes.length) return;
    var stacks = $$(".ab2-stack .frame");
    var lines = $$(".ab2-timeline");
    var cur = { photo: -1, year: -1 };

    var apply = function (photo, year) {
      stacks.forEach(function (f) {
        $$(":scope > img", f).forEach(function (img, i) {
          var on = i === photo;
          if (!img.dataset.alt) img.dataset.alt = img.getAttribute("alt") || img.dataset.altOrig || "";
          img.classList.toggle("is-on", on);
          img.setAttribute("alt", on ? img.dataset.alt : "");
          if (on) img.removeAttribute("aria-hidden");
          else img.setAttribute("aria-hidden", "true");
        });
      });
      lines.forEach(function (ol) {
        var items = $$(":scope > li", ol);
        var last = items.length - 1;
        ol.style.setProperty("--fill", (last > 0 ? (year / last) * 100 : 0) + "%");
        items.forEach(function (li, i) {
          li.classList.toggle("is-now", i === year);
          li.classList.toggle("is-past", i < year);
        });
      });
    };
    // the alt text of each stage picture is kept, the hidden ones are announced as decorative
    stacks.forEach(function (f) {
      $$(":scope > img", f).forEach(function (img) {
        img.dataset.alt = img.getAttribute("data-alt") || img.getAttribute("alt") || "";
      });
    });
    onScrollFrame(function () {
      var line = window.innerHeight * 0.6;
      var c = scenes[0];
      scenes.forEach(function (s) {
        if (s.getBoundingClientRect().top <= line) c = s;
      });
      var photo = Number(c.dataset.photo || 0);
      var year = Number(c.dataset.year || 0);
      if (photo === cur.photo && year === cur.year) return;
      cur = { photo: photo, year: year };
      apply(photo, year);
    });

    // phones and tablets: the timeline bar sits exactly under the header
    var bar = doc.querySelector(".ab2-bar");
    var h = doc.querySelector(".site-header");
    if (bar && h) {
      var setTop = function () {
        var adminBar = doc.getElementById("wpadminbar");
        var extra = adminBar && getComputedStyle(adminBar).position === "fixed" ? adminBar.offsetHeight : 0;
        bar.style.setProperty("--bar-top", Math.floor(h.getBoundingClientRect().height) + extra + "px");
      };
      setTop();
      if ("ResizeObserver" in window) new ResizeObserver(setTop).observe(h);
    }
  }

  /* ───── Newsletter: sign-up without leaving the page ───── */
  function newsletter() {
    $$("form.ara-newsletter").forEach(function (form) {
      var status = form.querySelector("[role=status]");
      var btn = form.querySelector("button[type=submit]");
      form.addEventListener("submit", function (e) {
        e.preventDefault();
        if (!window.fetch || !window.FormData) return form.submit();
        btn.disabled = true;
        fetch(form.getAttribute("action"), {
          method: "POST",
          body: new FormData(form),
          credentials: "same-origin",
          headers: { "X-Requested-With": "XMLHttpRequest" },
        })
          .then(function (r) { return r.json(); })
          .then(function (res) {
            status.textContent = res.message;
            swap(status, status.dataset.hidden, status.dataset.shown);
            if (res.ok) form.reset();
          })
          .catch(function () {
            status.textContent = form.dataset.error || "";
            swap(status, status.dataset.hidden, status.dataset.shown);
          })
          .then(function () { btn.disabled = false; });
      });
    });
  }

  /* ───── Edited texts: a line that no longer fits wraps instead of being cut off ─────
     Design lines are nowrap (some fit their column to the pixel). Only a line that is
     clearly too long, i.e. after an edit in WordPress, is allowed to wrap. */
  /* Texts the design keeps on one line (white-space: nowrap). If an edited text no longer fits, it may
     wrap instead of being cut off, pushing past the screen edge or widening its card. */
  function fitLines() {
    var sel = ".lines .line, .about-h1 > span, .ab2-byline > span, .pill-note.is-two > span, .about-say.is-pair > span," +
      " .plan-name, .gold-line-title > span, .pill-gold, .pill-note, .whitespace-nowrap, main .btn, .hero-sign";
    var els = $$(sel);
    if (!els.length) return;
    function fit() {
      els.forEach(function (el) { el.style.whiteSpace = ""; el.style.minWidth = ""; });
      var vw = doc.documentElement.clientWidth;
      els.forEach(function (el) {
        var cs = getComputedStyle(el);
        if (cs.whiteSpace !== "nowrap" || cs.display === "none") return;
        var r = el.getBoundingClientRect();
        if (!r.width) return;
        var over = cs.display === "inline"
          ? r.width - el.parentElement.clientWidth
          : el.scrollWidth - el.clientWidth;
        // pushing past the screen edge (a nowrap text can widen its whole card)
        if (!el.closest(".ab2-timeline") && cs.position !== "fixed") over = Math.max(over, r.right - vw, -r.left);
        if (over > 4) { el.style.whiteSpace = "normal"; el.style.minWidth = "0"; }
      });
      // the page still scrolls sideways: a one-line text has widened its card or column, so let the texts
      // inside every box that reaches past the screen edge wrap
      if (doc.documentElement.scrollWidth > vw + 1) {
        els.forEach(function (el) {
          if (el.style.whiteSpace || el.closest(".ab2-timeline")) return;
          for (var a = el.parentElement; a && a !== doc.body; a = a.parentElement) {
            if (a.getBoundingClientRect().right > vw + 1) { el.style.whiteSpace = "normal"; el.style.minWidth = "0"; return; }
          }
        });
      }
    }
    fit();
    // measure again once the web fonts are in: the fallback font has other widths
    if (doc.fonts && doc.fonts.ready) doc.fonts.ready.then(fit);
    if (doc.fonts && doc.fonts.addEventListener) doc.fonts.addEventListener("loadingdone", fit);
    window.addEventListener("load", fit);
    var t;
    window.addEventListener("resize", function () { clearTimeout(t); t = setTimeout(fit, 120); });
  }

  function init() {
    fitLines();
    header();
    reveal();
    stagger();
    drift();
    scrollLine();
    steps();
    faq();
    bindBox();
    plans();
    story();
    newsletter();
    consent();
  }
  if (doc.readyState === "loading") doc.addEventListener("DOMContentLoaded", init);
  else init();
})();
