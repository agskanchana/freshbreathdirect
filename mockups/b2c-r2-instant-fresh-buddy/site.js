/* Fresh Breath Direct B2C design: basket, product gallery, filters, quiz, forms, mobile menu.
   Product data comes from catalog.js (built by _src/build.py). */
(function () {
  "use strict";
  var P = window.FBD_PRODUCTS || {};
  var KEY = "fbd-basket", CODE_KEY = "fbd-code", DEMO_CODE = "FRESH10";
  var memory = { basket: [], code: "" };

  function $(sel, root) { return (root || document).querySelector(sel); }
  function $$(sel, root) { return Array.prototype.slice.call((root || document).querySelectorAll(sel)); }
  function money(n) { return "£" + n.toFixed(2); }
  function esc(s) { return String(s).replace(/[&<>"]/g, function (c) { return { "&": "&amp;", "<": "&lt;", ">": "&gt;", '"': "&quot;" }[c]; }); }

  /* ---------- Storage (falls back to memory if the browser blocks it) ---------- */
  function read(key, fallback) {
    try { var v = localStorage.getItem(key); return v === null ? fallback : JSON.parse(v); } catch (e) { return fallback; }
  }
  function write(key, value) { try { localStorage.setItem(key, JSON.stringify(value)); } catch (e) { /* memory only */ } }
  function getBasket() {
    var b = read(KEY, memory.basket);
    if (!Array.isArray(b)) b = [];
    return b.filter(function (l) { return P[l.id] && l.qty > 0; });
  }
  function setBasket(b) { memory.basket = b; write(KEY, b); paintCount(true); }
  function getCode() { return read(CODE_KEY, memory.code) || ""; }
  function setCode(c) { memory.code = c; write(CODE_KEY, c); }

  function addToBasket(id, qty) {
    var b = getBasket(), line = null;
    b.forEach(function (l) { if (l.id === id) line = l; });
    if (line) line.qty = Math.min(99, line.qty + qty); else b.push({ id: id, qty: qty });
    setBasket(b);
  }
  function itemCount(b) { return b.reduce(function (n, l) { return n + l.qty; }, 0); }
  function paintCount(bump) {
    var n = itemCount(getBasket());
    $$("[data-basket-count]").forEach(function (el) {
      el.textContent = n;
      el.hidden = n === 0;
      if (bump && n) { el.classList.remove("bump"); void el.offsetWidth; el.classList.add("bump"); }
    });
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
    toastTimer = setTimeout(function () { toast.classList.remove("is-on"); }, 3200);
  }
  window.FBD = { say: say, add: addToBasket };

  /* ---------- Clicks ---------- */
  document.addEventListener("click", function (e) {
    var add = e.target.closest("[data-add]");
    if (add) {
      e.preventDefault();
      var id = add.getAttribute("data-add"), p = P[id];
      if (!p) return;
      var qty = 1, from = add.getAttribute("data-qty-from");
      if (from && $(from)) qty = Math.max(1, Math.min(99, parseInt($(from).value, 10) || 1));
      addToBasket(id, qty);
      if (document.body.querySelector("[data-basket-lines]")) renderBasket();
      say("Added to your basket", (qty > 1 ? qty + " × " : "") + p.name, p.img, { href: "basket.html", label: "View basket" });
      return;
    }
    var step = e.target.closest("[data-qty]");
    if (step) {
      var input = step.parentNode.querySelector("input");
      var v = Math.max(1, Math.min(99, (parseInt(input.value, 10) || 1) + parseInt(step.getAttribute("data-qty"), 10)));
      input.value = v;
      input.dispatchEvent(new Event("change", { bubbles: true }));
      return;
    }
    var thumb = e.target.closest(".pd-thumbs button");
    if (thumb) {
      var main = $("#pd-img");
      main.src = thumb.getAttribute("data-src");
      main.alt = thumb.getAttribute("data-alt");
      main.className = thumb.getAttribute("data-cut") === "1" ? "cut" : "";
      $$(".pd-thumbs button").forEach(function (t) { t.setAttribute("aria-pressed", t === thumb ? "true" : "false"); });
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
    if (soon) {
      e.preventDefault();
      var what = soon.getAttribute("data-soon") || "This page";
      say(what + " goes live with the full site", "It's part of the WordPress build.");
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

  /* ---------- Product filter tabs (home + shop), ?cat= preselects ---------- */
  var tabs = $$("[data-filter]");
  function filter(f) {
    var shown = 0;
    tabs.forEach(function (t) { t.setAttribute("aria-selected", t.getAttribute("data-filter") === f ? "true" : "false"); });
    $$(".shop .product").forEach(function (p) {
      var on = f === "all" || p.getAttribute("data-type").split(" ").indexOf(f) > -1;
      p.hidden = !on;
      if (on) shown++;
    });
    var rc = $("[data-result-count]");
    if (rc) rc.textContent = shown + (shown === 1 ? " product" : " products");
  }
  if (tabs.length) {
    tabs.forEach(function (tab) { tab.addEventListener("click", function () { filter(tab.getAttribute("data-filter")); }); });
    var m = /[?&]cat=(caps|strips|spray)/.exec(location.search);
    if (m) filter(m[1]);
  }
  // On the shop page, format cards filter in place instead of reloading
  $$("[data-filter-link]").forEach(function (a) {
    a.addEventListener("click", function (e) {
      if (!tabs.length) return;
      e.preventDefault();
      filter(a.getAttribute("data-filter-link"));
      history.replaceState(null, "", a.getAttribute("href"));
      $("#shop").scrollIntoView({ behavior: "smooth" });
    });
  });

  /* ---------- Forms ---------- */
  $$("form[data-club]").forEach(function (f) {
    f.addEventListener("submit", function (e) {
      e.preventDefault();
      say("Welcome to Buddy's Fresh Club", "Your 10% code is " + DEMO_CODE + ". Use it in your basket.", "../shared/img/web/buddy-thumbs.webp");
      f.reset();
    });
  });
  $$("form[data-contact]").forEach(function (f) {
    f.addEventListener("submit", function (e) {
      e.preventDefault();
      say("Message sent", "Thanks! We'll get back to you soon.", "../shared/img/web/buddy-coffee.webp");
      f.reset();
    });
  });

  /* ---------- Basket page ---------- */
  function renderBasket() {
    var list = $("[data-basket-lines]");
    if (!list) return;
    var b = getBasket(), sub = 0;
    $("[data-basket-empty]").hidden = b.length > 0;
    $("[data-basket-full]").hidden = b.length === 0;
    list.innerHTML = b.map(function (l) {
      var p = P[l.id], total = p.price * l.qty;
      sub += total;
      return '<li class="b-line" data-line="' + l.id + '">' +
        '<a class="b-img ' + p.tile + '" href="' + p.url + '" tabindex="-1" aria-hidden="true"><img src="' + esc(p.img) + '" alt=""></a>' +
        '<div><a class="b-name" href="' + p.url + '">' + esc(p.card) + '</a><p class="b-meta">' + esc(p.pack) + " · " + money(p.price) + ' each</p>' +
        '<button class="b-remove" type="button" data-remove="' + l.id + '">Remove<span class="sr-only"> ' + esc(p.card) + "</span></button></div>" +
        '<div class="qty"><button type="button" data-qty="-1" aria-label="One fewer ' + esc(p.card) + '">−</button>' +
        '<input type="number" inputmode="numeric" min="1" max="99" value="' + l.qty + '" aria-label="Quantity of ' + esc(p.card) + '" data-line-qty="' + l.id + '">' +
        '<button type="button" data-qty="1" aria-label="One more ' + esc(p.card) + '">+</button></div>' +
        '<span class="b-total">' + money(total) + "</span></li>";
    }).join("");
    var code = getCode(), discount = code === DEMO_CODE ? Math.round(sub * 10) / 100 : 0;
    $("[data-sum-sub]").textContent = money(sub);
    $("[data-sum-discount-row]").hidden = !discount;
    $("[data-sum-discount]").textContent = "−" + money(discount);
    $("[data-sum-total]").textContent = money(sub - discount);
    $("[data-club-nudge]").hidden = !!discount;
    if (code === DEMO_CODE) { $("#code").value = code; }
  }
  if ($("[data-basket-lines]")) {
    renderBasket();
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
      say("Removed from your basket", P[id].name);
      var next = $(".b-remove") || $("[data-basket-empty] .btn");
      if (next) next.focus();
    });
    $("[data-code-form]").addEventListener("submit", function (e) {
      e.preventDefault();
      var v = $("#code").value.trim().toUpperCase(), msg = $("[data-code-msg]");
      if (v === DEMO_CODE) {
        setCode(v); msg.textContent = "Code applied: 10% off your first order."; msg.classList.remove("bad");
      } else {
        msg.textContent = v ? "That code isn't valid. Try " + DEMO_CODE + "." : "Enter a code first."; msg.classList.add("bad");
      }
      renderBasket();
    });
  }

  /* ---------- Help page: highlight the topic in view ---------- */
  var helpLinks = $$(".help-nav a");
  if (helpLinks.length && "IntersectionObserver" in window) {
    var io = new IntersectionObserver(function (entries) {
      entries.forEach(function (en) {
        if (!en.isIntersecting) return;
        helpLinks.forEach(function (a) { a.classList.toggle("on", a.getAttribute("href") === "#" + en.target.id); });
      });
    }, { rootMargin: "-30% 0px -60% 0px" });
    $$(".help-sec").forEach(function (s) { io.observe(s); });
  }

  /* ---------- Buddy's "Find your fresh" quiz (home) ---------- */
  var quiz = $(".quiz");
  if (quiz) {
    var B = "../shared/img/web/";
    var WHEN = {
      meeting: "Before a meeting, pop one in the lift. Nobody sees a thing.",
      food: "After coffee or a big lunch, you'll be fresh again in seconds.",
      night: "Slips into a pocket or clutch, so you're ready when things get close.",
      keto: "Sugar free and keto friendly, with less than half a calorie a pearl."
    };
    var BUDDY = { meeting: "buddy-meeting", food: "buddy-coffee", night: "buddy-love", keto: "buddy-gym" };
    var ans = {};
    var steps = $$(".q", quiz), dots = $$(".quiz-dots li", quiz), result = $(".result", quiz), buddyImg = $("#quiz-buddy-img");
    var show = function (n) {
      steps.forEach(function (s) { s.hidden = parseInt(s.getAttribute("data-step"), 10) !== n; });
      dots.forEach(function (d, i) { d.classList.toggle("on", i < Math.min(n, 3)); });
      result.hidden = n !== 4;
    };
    var pick = function () {
      var f = ans.format, fl = ans.flavour, w = ans.when;
      if (f === "spray") return { id: "spray", note: fl === "strawberry" ? " The spray comes in mint only, and it's very fresh." : "" };
      if (f === "strip") return { id: fl === "strawberry" ? "strips-straw" : "strips-mint", note: "" };
      if (fl === "strawberry") return { id: "tube-straw", note: "" };
      if (w === "keto") return { id: "twist", note: " The Twist holds 60, so it lasts." };
      if (w === "food") return { id: "tube-mint", note: "" };
      return { id: "tin", note: "" };
    };
    $$(".opts button", quiz).forEach(function (b) {
      b.addEventListener("click", function () {
        ans[b.getAttribute("data-k")] = b.getAttribute("data-v");
        var stepN = parseInt(b.closest(".q").getAttribute("data-step"), 10);
        if (stepN === 1 && BUDDY[ans.when]) buddyImg.src = B + BUDDY[ans.when] + ".webp";
        if (stepN < 3) { show(stepN + 1); var nb = $('.q[data-step="' + (stepN + 1) + '"] button', quiz); if (nb) nb.focus(); return; }
        var r = pick(), p = P[r.id];
        $("#r-img").src = p.img;
        $("#r-img").alt = p.name;
        $("#r-name").innerHTML = '<a href="' + p.url + '">' + esc(p.card) + "</a>";
        $("#r-why").textContent = WHEN[ans.when] + r.note + " " + money(p.price) + ".";
        $("#r-add").setAttribute("data-add", r.id);
        buddyImg.src = B + "buddy-thumbs.webp";
        show(4);
        $("#r-add").focus();
      });
    });
    $("#r-again").addEventListener("click", function () { ans = {}; buddyImg.src = B + "buddy-thumbs.webp"; show(1); });
  }

  paintCount(false);
})();
