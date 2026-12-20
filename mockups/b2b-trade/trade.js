/* Fresh Breath Direct Trade (B2B) demo: session, trade basket, 5+ case pricing,
   free counter display progress, quick-order table, forms, gallery and mobile menu.
   Product data comes from catalog.js (built by _src/build.py). */
(function () {
  "use strict";
  var DATA = window.FBD_TRADE || {};
  var P = DATA.products || {};
  var LINES = DATA.lines || {};
  var RULES = DATA.rules || { mov: 50, freeDelivery: 75, deliveryCost: 5.95, vatRate: 0.2, tierQty: 5 };

  var SESSION_KEY = "fbd-trade-session";
  var BASKET_KEY = "fbd-trade-basket";
  var memory = { approved: false, basket: [] };

  function $(sel, root) { return (root || document).querySelector(sel); }
  function $$(sel, root) { return Array.prototype.slice.call((root || document).querySelectorAll(sel)); }
  function round2(n) { return Math.round(n * 100) / 100; }
  function money(n) { return "£" + n.toFixed(2); }
  function esc(s) {
    return String(s).replace(/[&<>"]/g, function (c) {
      return { "&": "&amp;", "<": "&lt;", ">": "&gt;", '"': "&quot;" }[c];
    });
  }

  /* ---------- Storage (wrapped in try/catch for file:// and privacy modes) ---------- */
  function isApproved() {
    try {
      var v = localStorage.getItem(SESSION_KEY);
      if (v !== null) return v === "approved";
    } catch (e) { /* memory fallback */ }
    return memory.approved;
  }
  function setApproved(on) {
    memory.approved = !!on;
    try {
      if (on) localStorage.setItem(SESSION_KEY, "approved");
      else localStorage.removeItem(SESSION_KEY);
    } catch (e) { /* memory only */ }
    applySession();
  }
  function getBasket() {
    var b = memory.basket;
    try {
      var raw = localStorage.getItem(BASKET_KEY);
      if (raw !== null) b = JSON.parse(raw);
    } catch (e) { /* memory fallback */ }
    if (!Array.isArray(b)) b = [];
    return b.filter(function (l) { return l && P[l.id] && parseInt(l.qty, 10) > 0; }).map(function (l) {
      return { id: l.id, qty: Math.min(99, parseInt(l.qty, 10)) };
    });
  }
  function setBasket(b) {
    memory.basket = b;
    try { localStorage.setItem(BASKET_KEY, JSON.stringify(b)); } catch (e) { /* memory only */ }
    paintHeaderBasket(true);
  }
  function addToBasket(id, qty) {
    if (!P[id] || qty <= 0) return;
    var b = getBasket(), line = null;
    b.forEach(function (l) { if (l.id === id) line = l; });
    if (line) line.qty = Math.min(99, line.qty + qty);
    else b.push({ id: id, qty: Math.min(99, qty) });
    setBasket(b);
  }

  /* ---------- Trade pricing, 5+ tier, delivery, VAT & free display ---------- */
  function calcOrder(b) {
    var lineCounts = {};
    b.forEach(function (l) {
      var p = P[l.id];
      if (!p || !p.price5) return;
      lineCounts[p.line] = (lineCounts[p.line] || 0) + l.qty;
    });

    var sub = 0, cases = 0;
    var hasStarter = false, hasSpray = false, hasStrips = false, hasCaps = false;
    var rows = b.map(function (l) {
      var p = P[l.id];
      cases += l.qty;
      if (p.id === "starter-kit") hasStarter = true;
      if (p.family === "spray") hasSpray = true;
      if (p.family === "strips") hasStrips = true;
      if (p.family === "caps" && p.line !== "twist") hasCaps = true; // display holds 18s tubes + 40s tins

      var lineQty = lineCounts[p.line] || 0;
      var tierApplied = !!(p.price5 && lineQty >= RULES.tierQty);
      var casePrice = tierApplied ? p.price5 : p.price;
      var lineTotal = round2(casePrice * l.qty);
      sub = round2(sub + lineTotal);

      var hint = "";
      if (p.price5 && !tierApplied && lineQty > 0) {
        var need = RULES.tierQty - lineQty;
        var lineName = (LINES[p.line] && LINES[p.line].name) || p.shortName;
        hint = "Add " + need + " more " + (need === 1 ? "case" : "cases") + " of " + lineName + " for " + money(p.price5) + " a case";
      }
      return {
        id: l.id,
        qty: l.qty,
        product: p,
        casePrice: casePrice,
        tierApplied: tierApplied,
        lineTotal: lineTotal,
        hint: hint
      };
    });

    var delivery = cases === 0 ? 0 : (sub >= RULES.freeDelivery ? 0 : RULES.deliveryCost);
    var vat = round2((sub + delivery) * RULES.vatRate);
    var total = round2(sub + delivery + vat);
    var movShort = sub < RULES.mov ? round2(RULES.mov - sub) : 0;
    var freeShipShort = sub < RULES.freeDelivery ? round2(RULES.freeDelivery - sub) : 0;

    var qualifiesByMix = hasSpray && hasStrips && hasCaps;
    var qualifiesDisplay = qualifiesByMix || hasStarter;
    var displayMsg = "";
    if (qualifiesByMix) {
      displayMsg = "Free counter display unit included with your order.";
    } else if (hasStarter) {
      displayMsg = "Your Pharmacy Counter Starter Kit includes a free counter display unit.";
    } else if (cases > 0) {
      var missing = [];
      if (!hasSpray) missing.push("a Mouth Spray outer");
      if (!hasStrips) missing.push("a Breath Strips outer");
      if (!hasCaps) missing.push("a CoolCaps tube or tin outer");
      if (missing.length === 1) {
        displayMsg = "You're 1 outer away from a free counter display: add " + missing[0] + ".";
      } else if (missing.length === 2) {
        displayMsg = "You're 2 outers away from a free counter display: add " + missing[0] + " and " + missing[1] + ".";
      } else {
        displayMsg = "Add 1 outer each of Mouth Spray, Breath Strips and CoolCaps (tubes or tin) for a free counter display.";
      }
    }

    return {
      rows: rows,
      cases: cases,
      sub: sub,
      delivery: delivery,
      vat: vat,
      total: total,
      movShort: movShort,
      freeShipShort: freeShipShort,
      qualifiesDisplay: qualifiesDisplay,
      qualifiesByMix: qualifiesByMix,
      hasStarter: hasStarter,
      displayMsg: displayMsg
    };
  }

  function paintHeaderBasket(bump) {
    var o = calcOrder(getBasket());
    $$("[data-basket-count]").forEach(function (el) {
      el.textContent = o.cases;
      if (bump && o.cases) {
        el.classList.remove("bump");
        void el.offsetWidth;
        el.classList.add("bump");
      }
    });
    $$("[data-basket-sub]").forEach(function (el) {
      el.innerHTML = money(o.sub) + " <small>ex VAT</small>";
    });
  }

  function applySession() {
    var on = isApproved();
    document.documentElement.classList.toggle("is-approved", on);
    paintHeaderBasket(false);
    if ($("[data-basket-lines]")) renderBasket();
  }

  /* ---------- Toast ---------- */
  var toast, toastTimer;
  function say(title, detail, img, link) {
    if (!toast) {
      toast = document.createElement("div");
      toast.className = "toast";
      toast.setAttribute("role", "status");
      toast.setAttribute("aria-live", "polite");
      document.body.appendChild(toast);
    }
    toast.innerHTML = (img ? '<img src="' + esc(img) + '" alt="">' : "") +
      "<div><b>" + esc(title) + "</b>" + (detail ? "<small>" + esc(detail) + "</small>" : "") + "</div>" +
      (link ? '<a href="' + esc(link.href) + '">' + esc(link.label) + "</a>" : "");
    toast.classList.add("is-on");
    clearTimeout(toastTimer);
    toastTimer = setTimeout(function () { toast.classList.remove("is-on"); }, 3600);
  }

  window.FBD_TRADE_APP = { say: say, add: addToBasket, isApproved: isApproved, setApproved: setApproved };

  /* ---------- Global click handlers ---------- */
  document.addEventListener("click", function (e) {
    var add = e.target.closest("[data-add]");
    if (add) {
      e.preventDefault();
      if (!isApproved()) {
        say("Log in to order", "Trade accounts must be approved before placing an order.", "", { href: "login.html", label: "Log in" });
        return;
      }
      var id = add.getAttribute("data-add"), p = P[id];
      if (!p) return;
      var qty = 1, from = add.getAttribute("data-qty-from");
      if (from && $(from)) {
        var parsed = parseInt($(from).value, 10);
        qty = Math.max(1, Math.min(99, isNaN(parsed) || parsed < 1 ? 1 : parsed));
      }
      addToBasket(id, qty);
      if ($("[data-basket-lines]")) renderBasket();
      var unitWord = p.id === "starter-kit" ? (qty === 1 ? "kit" : "kits") : (qty === 1 ? "case" : "cases");
      say("Added to your trade order", qty + " × " + p.name + " (" + unitWord + ")", p.img, { href: "basket.html", label: "View order" });
      return;
    }

    var addRow = e.target.closest("[data-add-row]");
    if (addRow) {
      e.preventDefault();
      if (!isApproved()) return;
      var rid = addRow.getAttribute("data-add-row"), rp = P[rid];
      if (!rp) return;
      var row = addRow.closest("tr");
      var inp = row && row.querySelector("[data-qo-qty]");
      var rv = inp ? parseInt(inp.value, 10) : 1;
      if (isNaN(rv) || rv < 1) rv = 1;
      rv = Math.min(99, rv);
      addToBasket(rid, rv);
      if (inp) inp.value = 0;
      paintAddAllState();
      say("Added to your trade order", rv + " × " + rp.name, rp.img, { href: "basket.html", label: "View order" });
      return;
    }

    var addAll = e.target.closest("[data-add-all]");
    if (addAll) {
      e.preventDefault();
      if (!isApproved()) return;
      var totalAdded = 0, linesAdded = 0;
      $$("[data-qo-qty]").forEach(function (inp) {
        var v = parseInt(inp.value, 10) || 0;
        var qid = inp.getAttribute("data-qo-qty");
        if (v > 0 && P[qid]) {
          addToBasket(qid, Math.min(99, v));
          totalAdded += Math.min(99, v);
          linesAdded++;
          inp.value = 0;
        }
      });
      paintAddAllState();
      if (totalAdded > 0) {
        say("Added " + totalAdded + (totalAdded === 1 ? " case" : " cases") + " to your order",
          linesAdded + (linesAdded === 1 ? " line" : " lines") + " added.", "", { href: "basket.html", label: "View order" });
      } else {
        say("Choose a quantity first", "Use the + buttons in the table to pick how many cases you want.");
      }
      return;
    }

    var step = e.target.closest("[data-qty]");
    if (step) {
      var input = step.parentNode.querySelector("input");
      if (!input) return;
      var minVal = parseInt(input.getAttribute("min"), 10);
      if (isNaN(minVal)) minVal = 1;
      var cur = parseInt(input.value, 10);
      if (isNaN(cur)) cur = minVal;
      var delta = parseInt(step.getAttribute("data-qty"), 10) || 0;
      var next = Math.max(minVal, Math.min(99, cur + delta));
      input.value = next;
      input.dispatchEvent(new Event("change", { bubbles: true }));
      return;
    }

    var thumb = e.target.closest(".pd-thumbs button");
    if (thumb) {
      var main = $("#pd-img");
      if (main) {
        main.src = thumb.getAttribute("data-src");
        main.alt = thumb.getAttribute("data-alt");
        main.className = thumb.getAttribute("data-cut") === "1" ? "cut" : "";
      }
      $$(".pd-thumbs button").forEach(function (t) {
        t.setAttribute("aria-pressed", t === thumb ? "true" : "false");
      });
      return;
    }

    var logout = e.target.closest("[data-logout]");
    if (logout) {
      e.preventDefault();
      setApproved(false);
      closeNav();
      say("You're logged out", "Trade prices are hidden until you log back in.");
      return;
    }

    var checkout = e.target.closest("[data-checkout]");
    if (checkout) {
      e.preventDefault();
      if (checkout.disabled) return;
      say("Card checkout goes live with the full site", "Orders are paid by card via Stripe or PayPal.");
      return;
    }

    var toggle = e.target.closest("[data-nav-toggle]");
    if (toggle) {
      var open = document.body.classList.toggle("nav-open");
      toggle.setAttribute("aria-expanded", open ? "true" : "false");
      return;
    }

    if (document.body.classList.contains("nav-open") && e.target.closest(".main-nav a")) closeNav();

    var soon = e.target.closest('a[href="#"]');
    if (soon && !soon.hasAttribute("data-logout")) {
      e.preventDefault();
      var what = soon.getAttribute("data-soon") || "This feature";
      say(what + " goes live with the full site", "It's part of the WordPress + WooCommerce build.");
    }
  });

  function closeNav() {
    document.body.classList.remove("nav-open");
    var t = $("[data-nav-toggle]");
    if (t) t.setAttribute("aria-expanded", "false");
  }
  document.addEventListener("keydown", function (e) {
    if (e.key === "Escape" && document.body.classList.contains("nav-open")) closeNav();
  });

  /* ---------- Quick-order page: filter tabs + selected counter ---------- */
  function paintAddAllState() {
    var sum = 0;
    $$("[data-qo-qty]").forEach(function (inp) {
      var v = parseInt(inp.value, 10) || 0;
      if (v > 0) sum += v;
    });
    $$("[data-add-all]").forEach(function (btn) {
      btn.textContent = sum > 0 ? "Add all to order (" + sum + (sum === 1 ? " case)" : " cases)") : "Add all to order";
    });
  }
  var qoTable = $("[data-qo-table]");
  if (qoTable) {
    qoTable.addEventListener("change", function (e) {
      if (e.target && e.target.hasAttribute("data-qo-qty")) {
        var v = parseInt(e.target.value, 10);
        if (isNaN(v) || v < 0) v = 0;
        if (v > 99) v = 99;
        e.target.value = v;
        paintAddAllState();
      }
    });
    qoTable.addEventListener("input", function (e) {
      if (e.target && e.target.hasAttribute("data-qo-qty")) paintAddAllState();
    });
    paintAddAllState();
  }

  var tabs = $$("[data-filter]");
  function applyFilter(f) {
    var shown = 0;
    tabs.forEach(function (t) {
      t.setAttribute("aria-selected", t.getAttribute("data-filter") === f ? "true" : "false");
    });
    $$("[data-qo-row]").forEach(function (row) {
      var types = (row.getAttribute("data-type") || "").split(" ");
      var on = f === "all" || types.indexOf(f) > -1;
      row.hidden = !on;
      if (on) shown++;
    });
    var rc = $("[data-result-count]");
    if (rc) rc.textContent = shown + (shown === 1 ? " trade line" : " trade lines");
  }
  if (tabs.length) {
    tabs.forEach(function (tab) {
      tab.addEventListener("click", function () { applyFilter(tab.getAttribute("data-filter")); });
    });
    var m = /[?&]cat=(caps|strips|spray)/.exec(location.search);
    if (m) applyFilter(m[1]);
  }

  /* ---------- Basket page ---------- */
  function renderBasket() {
    var list = $("[data-basket-lines]");
    if (!list) return;
    var b = getBasket();
    var o = calcOrder(b);

    var emptyEl = $("[data-basket-empty]");
    var fullEl = $("[data-basket-full]");
    if (emptyEl) emptyEl.hidden = o.cases > 0;
    if (fullEl) fullEl.hidden = o.cases === 0;
    if (o.cases === 0) return;

    list.innerHTML = o.rows.map(function (r) {
      var p = r.product;
      var priceHtml = r.tierApplied
        ? '<s class="b-was-unit">' + money(p.price) + "</s> <b>" + money(r.casePrice) + "</b> per case ex VAT"
        : money(r.casePrice) + " per case ex VAT";
      var tierHtml = "";
      if (r.tierApplied) {
        tierHtml = '<span class="b-line-badge">5+ cases price applied</span>';
      } else if (r.hint) {
        tierHtml = '<p class="b-line-hint">' + esc(r.hint) + "</p>";
      }
      return '<li class="b-line" data-line="' + esc(r.id) + '">' +
        '<a class="b-img ' + esc(p.tile || "") + '" href="' + esc(p.url) + '" tabindex="-1" aria-hidden="true"><img src="' + esc(p.img) + '" alt=""></a>' +
        '<div><a class="b-name" href="' + esc(p.url) + '">' + esc(p.name) + "</a>" +
        '<p class="b-meta">' + esc(p.caseText) + " · " + priceHtml + "</p>" +
        tierHtml +
        '<div><button class="b-remove" type="button" data-remove="' + esc(r.id) + '">Remove<span class="sr-only"> ' + esc(p.name) + "</span></button></div></div>" +
        '<div class="qty"><button type="button" data-qty="-1" aria-label="One fewer case of ' + esc(p.name) + '">−</button>' +
        '<input type="number" inputmode="numeric" min="1" max="99" value="' + r.qty + '" aria-label="Cases of ' + esc(p.name) + '" data-line-qty="' + esc(r.id) + '">' +
        '<button type="button" data-qty="1" aria-label="One more case of ' + esc(p.name) + '">+</button></div>' +
        '<span class="b-total">' + money(r.lineTotal) + "</span></li>";
    }).join("");

    var freeLine = $("[data-free-display-line]");
    if (freeLine) {
      freeLine.hidden = !o.qualifiesDisplay;
      var freeNote = $("[data-free-display-note]");
      if (freeNote) {
        freeNote.textContent = o.qualifiesByMix
          ? "Qualified with Mouth Spray, Breath Strips and CoolCaps outers"
          : "Included with your Pharmacy Counter Starter Kit";
      }
    }

    var banner = $("[data-display-banner]");
    if (banner) {
      banner.classList.toggle("is-qualified", o.qualifiesDisplay);
      banner.innerHTML = esc(o.displayMsg) + (o.qualifiesDisplay ? "" : ' <a href="range.html">Add from the range</a>');
    }

    $("[data-sum-sub]").textContent = money(o.sub);
    $("[data-sum-ship]").textContent = o.delivery === 0 ? "Free" : money(o.delivery);
    var shipLabel = $("[data-sum-ship-label]");
    if (shipLabel) shipLabel.textContent = o.delivery === 0 ? "UK next-day delivery" : "Tracked DPD or Royal Mail";
    $("[data-sum-vat]").textContent = money(o.vat);
    $("[data-sum-total]").textContent = money(o.total);

    var shipNudge = $("[data-ship-nudge]");
    if (shipNudge) {
      shipNudge.classList.toggle("free", o.delivery === 0);
      shipNudge.textContent = o.delivery === 0
        ? "You've got free UK next-day delivery."
        : "Add " + money(o.freeShipShort) + " ex VAT more for free UK next-day delivery.";
    }

    var movEl = $("[data-mov-msg]");
    var checkoutBtn = $("[data-checkout]");
    var underMov = o.movShort > 0;
    if (movEl) {
      movEl.hidden = !underMov;
      movEl.textContent = underMov
        ? "Minimum order is " + money(RULES.mov) + " ex VAT. Add " + money(o.movShort) + " ex VAT more to check out."
        : "";
    }
    if (checkoutBtn) {
      checkoutBtn.disabled = underMov;
      checkoutBtn.setAttribute("aria-disabled", underMov ? "true" : "false");
    }
  }

  if ($("[data-basket-lines]")) {
    document.addEventListener("change", function (e) {
      var id = e.target.getAttribute && e.target.getAttribute("data-line-qty");
      if (!id) return;
      var v = Math.max(1, Math.min(99, parseInt(e.target.value, 10) || 1));
      setBasket(getBasket().map(function (l) { if (l.id === id) l.qty = v; return l; }));
      renderBasket();
      var input = $('[data-line-qty="' + id + '"]');
      if (input) input.focus();
    });
    document.addEventListener("click", function (e) {
      var rm = e.target.closest("[data-remove]");
      if (!rm) return;
      var id = rm.getAttribute("data-remove");
      setBasket(getBasket().filter(function (l) { return l.id !== id; }));
      renderBasket();
      if (P[id]) say("Removed from your order", P[id].name);
      var next = $(".b-remove") || $("[data-basket-empty] .btn");
      if (next) next.focus();
    });
  }

  /* ---------- Login form ---------- */
  var loginForm = $("form[data-login-form]");
  if (loginForm) {
    loginForm.addEventListener("submit", function (e) {
      e.preventDefault();
      var email = ($("#l-email").value || "").trim();
      var pass = ($("#l-pass").value || "").trim();
      var err = $("[data-login-error]");
      if (!email || !pass) {
        if (err) {
          err.textContent = "Please enter an email address and password.";
          err.hidden = false;
        }
        return;
      }
      if (err) err.hidden = true;
      setApproved(true);
      loginForm.reset();
      say("Demo: you're logged in as an approved trade account", "All trade prices and ordering controls are now unlocked.", "../shared/img/web/buddy-thumbs.webp", { href: "range.html", label: "Order now" });
    });
  }

  /* ---------- Apply form ---------- */
  var applyForm = $("form[data-apply-form]");
  if (applyForm) {
    applyForm.addEventListener("submit", function (e) {
      e.preventDefault();
      var err = $("[data-apply-error]");
      var required = [
        ["#a-biz", "your business name"],
        ["#a-type", "your business type"],
        ["#a-name", "your contact name"],
        ["#a-email", "your email address"],
        ["#a-phone", "your phone number"],
        ["#a-addr1", "address line 1"],
        ["#a-town", "your town or city"],
        ["#a-post", "your postcode"]
      ];
      for (var i = 0; i < required.length; i++) {
        var el = $(required[i][0]);
        if (!el || !el.value.trim()) {
          if (err) { err.textContent = "Please enter " + required[i][1] + "."; err.hidden = false; }
          if (el) el.focus();
          return;
        }
      }
      var ch = ($("#a-ch").value || "").trim();
      var vat = ($("#a-vat").value || "").trim();
      if (!ch && !vat) {
        if (err) {
          err.textContent = "Please provide either your Companies House number or your VAT number.";
          err.hidden = false;
        }
        $("#a-ch").focus();
        return;
      }
      var terms = $("#a-terms");
      if (terms && !terms.checked) {
        if (err) {
          err.textContent = "Please tick the box to agree to our trade terms and conditions.";
          err.hidden = false;
        }
        terms.focus();
        return;
      }
      if (err) err.hidden = true;

      var biz = $("#a-biz").value.trim();
      var email = $("#a-email").value.trim();
      var done = $("[data-apply-done]");
      if ($("[data-done-biz]")) $("[data-done-biz]").textContent = biz;
      if ($("[data-done-email]")) $("[data-done-email]").textContent = email;
      applyForm.hidden = true;
      if (done) {
        done.hidden = false;
        done.focus();
      }
      say("Application received", "We check every application and email you when your account is approved.", "../shared/img/web/buddy-thumbs.webp");
    });
  }

  /* ---------- Contact form (help page) ---------- */
  $$("form[data-contact]").forEach(function (f) {
    f.addEventListener("submit", function (e) {
      e.preventDefault();
      say("Message sent", "Thanks. We'll get back to you as soon as we can.", "../shared/img/web/buddy-coffee.webp");
      f.reset();
    });
  });

  /* ---------- Help page: highlight topic in view ---------- */
  var helpLinks = $$(".help-nav a");
  if (helpLinks.length && "IntersectionObserver" in window) {
    var io = new IntersectionObserver(function (entries) {
      entries.forEach(function (en) {
        if (!en.isIntersecting) return;
        helpLinks.forEach(function (a) {
          a.classList.toggle("on", a.getAttribute("href") === "#" + en.target.id);
        });
      });
    }, { rootMargin: "-30% 0px -60% 0px" });
    $$(".help-sec").forEach(function (s) { io.observe(s); });
  }

  applySession();
})();
