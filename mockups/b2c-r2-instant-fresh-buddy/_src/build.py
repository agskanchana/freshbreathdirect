"""Builds the Fresh Breath Direct B2C design from one set of partials.

    python _src/build.py

Writes the pages, catalog.js and style.css into the folder above _src/.
Edit the partials, product data and page fragments here, never the built files.
(GitHub Pages skips folders that start with an underscore, so _src/ is not published.)
"""
import html
import json
import os
import re

SRC = os.path.dirname(os.path.abspath(__file__))
OUT = os.path.dirname(SRC)
IMG = "../shared/img/"


def esc(s):
    return html.escape(s, quote=True)


def money(n):
    return "£%.2f" % n


# --------------------------------------------------------------------------
# Product data: the single source for cards, product pages, basket and quiz.
# Prices are Gareth's RRPs (confirmed 2026-12-09: Twist £6.89, Fresh Kit = one of each less 10%, £21.99).
# --------------------------------------------------------------------------
CAPS_HOW = [
    ("Pop a pearl on your tongue.", "No water needed, nothing to chew."),
    ("Let the outer pearl melt.", "A burst of mint freshens your mouth in seconds."),
    ("Swallow the inner pearl.", "It opens in your stomach, where some odours start, for longer-lasting fresh breath."),
]
STRIP_HOW = [
    ("Flip the pack open.", "Take one paper-thin strip."),
    ("Put it on your tongue.", "It melts away in seconds."),
    ("That's it.", "Nothing to chew, nothing to bin."),
]
SPRAY_HOW = [
    ("Pop the cap.", "Point the nozzle into your mouth."),
    ("One or two sprays.", "Fresh straight away."),
    ("Back in your pocket.", "200 sprays in every pack."),
]
CAPS_ALLERGY = ("<p><b>Allergens:</b> contains soy. Contains a source of phenylalanine (aspartame).</p>"
                "<p>Made with bovine gelatin. Halal, gluten free, sugar free and alcohol free. 0.48 kcal per pearl.</p>"
                "<p>The full ingredient list is printed on every pack.</p>")
STRIP_ALLERGY = ("<p><b>Allergens:</b> contains milk (casein).</p>"
                 "<p>Sugar free. The full ingredient list is printed on every pack.</p>")
SPRAY_ALLERGY = ("<p>Sugar free and 0% alcohol. Made in Belgium.</p>"
                 "<p>The full ingredient list is printed on every pack.</p>")
KIT_ALLERGY = ("<p><b>CoolCaps:</b> contain soy and a source of phenylalanine (aspartame). Made with bovine gelatin.</p>"
               "<p><b>Strips:</b> contain milk (casein).</p>"
               "<p>The full ingredient list is printed on every pack.</p>")

PRODUCTS = [
    dict(id="tube-mint", url="product-coolcaps-mint.html", cat="caps", types="caps",
         name="CoolCaps Mint, tube of 18", card="CoolCaps Mint", h1="CoolCaps Mint", flavour="Mint",
         pack="Tube of 18 double pearls", price=2.25, img="picflow/pack-tube-mint.webp",
         alt="PaperMints CoolCaps Mint tube of 18 pearls",
         short="Tube of 18 pearls. Strong peppermint.",
         lead="The classic. A slim tube of 18 double pearls that slips into any pocket. Strong peppermint, and nobody sees you chewing because there's nothing to chew.",
         chips=["Sugar free", "No chewing", "Keto friendly", "Halal"],
         gallery=[("picflow/pack-tube-mint.webp", "CoolCaps Mint tube", 1),
                  ("picflow/life-pocket.webp", "A CoolCaps tube in the back pocket of jeans", 0),
                  ("picflow/life-pub.webp", "A CoolCaps tube on a pub table beside a pint", 0),
                  ("picflow/life-fries.webp", "A CoolCaps tube next to fries and a drink", 0)],
         tip="Keep one in your jacket and one in the car. Nobody sees you take one.", buddy="buddy-coffee",
         variants=[("Mint", "tube-mint"), ("Strawberry", "tube-straw")],
         related=["tin", "strips-mint", "spray", "kit"]),
    dict(id="tin", url="product-coolcaps-tin.html", cat="caps", types="caps",
         name="CoolCaps Tin, 40 pearls", card="CoolCaps Tin", h1="CoolCaps Tin", flavour="Mint",
         pack="Slide-open tin of 40 double pearls", price=4.48, img="picflow/pack-tin.webp",
         alt="PaperMints CoolCaps slide-open tin of 40 pearls", flag="Best seller",
         short="40 pearls. Slide it open, one at a time.",
         lead="40 double pearls in a slim slide-open tin. Made for desk drawers, handbags and glove boxes, so fresh breath is always in reach.",
         chips=["Sugar free", "No chewing", "Keto friendly", "Halal"],
         gallery=[("picflow/pack-tin.webp", "CoolCaps tin", 1),
                  ("picflow/life-coffee.webp", "Friends at a café table opening CoolCaps next to their coffee", 0),
                  ("picflow/life-friends.webp", "Friends laughing on a park bench sharing PaperMints", 0)],
         tip="Leave one on your desk. Pop a pearl after lunch and you're ready for the 2pm meeting.", buddy="buddy-meeting",
         related=["tube-mint", "twist", "strips-mint", "kit"]),
    dict(id="tube-straw", url="product-coolcaps-strawberry.html", cat="caps", types="caps",
         name="CoolCaps Strawberry, tube of 18", card="CoolCaps Strawberry", h1="CoolCaps Strawberry", flavour="Strawberry",
         pack="Tube of 18 double pearls", price=2.25, img="picflow/pack-tube-straw.webp", tile="pink",
         alt="PaperMints CoolCaps Strawberry tube of 18 pearls",
         short="Tube of 18 pearls. Smooth and fruity.",
         lead="All the CoolCaps fresh, with a smooth strawberry taste. For anyone who finds strong mint a bit much.",
         chips=["Sugar free", "No chewing", "Keto friendly", "Halal"],
         gallery=[("picflow/pack-tube-straw.webp", "CoolCaps Strawberry tube", 1),
                  ("picflow/post-beach.webp", "A strawberry CoolCaps tube on a tiny beach deckchair", 0),
                  ("picflow/post-straw-splash.webp", "A strawberry CoolCaps tube splashing into water with strawberries", 0),
                  ("picflow/life-lake.webp", "A woman by a lake holding up a CoolCaps tube", 0)],
         tip="Strawberry is the one people pinch from your bag. Maybe buy two.", buddy="buddy-love",
         variants=[("Mint", "tube-mint"), ("Strawberry", "tube-straw")],
         related=["strips-straw", "tube-mint", "spray", "kit"]),
    dict(id="twist", url="product-coolcaps-twist.html", cat="caps", types="caps",
         name="CoolCaps Twist, 60 pearls", card="CoolCaps Twist", h1="CoolCaps Twist", flavour="Mint",
         pack="Twist-top tube of 60 double pearls", price=6.89, img="picflow/pack-twist.webp",
         alt="PaperMints CoolCaps Twist tube of 60 pearls",
         short="60 pearls in a twist-top tube. Our biggest pack.",
         lead="Our biggest pack: 60 double pearls in a twist-top tube. One for the gym bag, the car or the office, so you're not running out.",
         chips=["Sugar free", "No chewing", "Keto friendly", "Halal"],
         gallery=[("picflow/pack-twist.webp", "CoolCaps Twist tube", 1),
                  ("web/obj-pearl.webp", "A CoolCaps double pearl, close up", 1),
                  ("web/obj-pearls-scatter.webp", "CoolCaps pearls scattered", 1)],
         tip="Doing keto or fasting? Each pearl is under half a calorie.", buddy="buddy-gym",
         related=["tin", "tube-mint", "spray", "kit"]),
    dict(id="strips-mint", url="product-strips-mint.html", cat="strips", types="strips",
         name="PaperMints Strips Mint, 24", card="Strips Mint", h1="Strips Mint", flavour="Mint",
         pack="Pocket pack of 24 strips", price=2.25, img="picflow/pack-strips-mint.webp",
         alt="PaperMints 24 mint breath strips",
         short="24 strips that melt on your tongue.",
         lead="Paper-thin mint strips that melt on your tongue in seconds. 24 in a flat pocket pack that fits a wallet, a phone case or a clutch.",
         chips=["Sugar free", "No chewing", "Melts in seconds"],
         gallery=[("picflow/pack-strips-mint.webp", "PaperMints Strips Mint pack", 1),
                  ("picflow/girl-strip-mouth.webp", "A woman placing a PaperMints strip on her tongue", 1),
                  ("picflow/life-strips-car.webp", "A driver holding a PaperMints strips pack at the wheel", 0),
                  ("picflow/post-strips-snow.webp", "A PaperMints strips pack in fresh snow", 0)],
         tip="Slip a pack behind your phone. A strip before a call and you're good to go.", buddy="buddy-meeting",
         variants=[("Mint", "strips-mint"), ("Strawberry", "strips-straw")],
         related=["strips-straw", "tube-mint", "spray", "kit"]),
    dict(id="strips-straw", url="product-strips-strawberry.html", cat="strips", types="strips",
         name="PaperMints Strips Strawberry, 24", card="Strips Strawberry", h1="Strips Strawberry", flavour="Strawberry",
         pack="Pocket pack of 24 strips", price=2.25, img="picflow/pack-strips-straw.webp", tile="pink",
         alt="PaperMints 24 strawberry breath strips", flag="New", flag_red=True,
         short="24 strips. A softer, fruity fresh.",
         lead="The new strawberry strips: the same melt-in-seconds fresh with a softer, fruity taste. 24 in a flat pocket pack.",
         chips=["Sugar free", "No chewing", "Melts in seconds"],
         gallery=[("picflow/pack-strips-straw.webp", "PaperMints Strips Strawberry pack", 1),
                  ("picflow/girl-strip-hand.webp", "A smiling woman holding up a PaperMints strips pack", 1),
                  ("picflow/life-strips-ladies.webp", "Two friends holding PaperMints strips packs", 0),
                  ("picflow/life-strips-smile.webp", "A woman smiling with a PaperMints strips pack", 0)],
         tip="Date night? One strip in the taxi. Nobody needs to know.", buddy="buddy-love",
         variants=[("Mint", "strips-mint"), ("Strawberry", "strips-straw")],
         related=["strips-mint", "tube-straw", "spray", "kit"]),
    dict(id="spray", url="product-mouth-spray.html", cat="spray", types="spray",
         name="PaperMints Mouth Spray, 200 sprays", card="Mouth Spray", h1="Mouth Spray", flavour="Mint",
         pack="200 sprays", price=3.99, img="picflow/pack-spray.webp",
         alt="PaperMints Mouth Spray, 200 sprays",
         short="200 sprays. No alcohol, natural mint extracts.",
         lead="The fastest fresh there is. One or two sprays and you're done. Alcohol free with natural mint extracts, made in Belgium.",
         chips=["Sugar free", "0% alcohol", "Made in Belgium"],
         gallery=[("picflow/pack-spray.webp", "PaperMints Mouth Spray", 1),
                  ("picflow/girl-spray.webp", "A smiling woman holding PaperMints Mouth Spray", 1),
                  ("picflow/life-spray-street.webp", "A woman using PaperMints Mouth Spray in the street", 0),
                  ("picflow/post-spray-flatlay.webp", "PaperMints Mouth Spray with keys, sunglasses and a watch", 0)],
         tip="Two sprays before you walk into the room. Takes less time than checking your hair.", buddy="buddy-surf",
         related=["tube-mint", "strips-mint", "tin", "kit"]),
    dict(id="kit", url="product-fresh-kit.html", cat="kit", types="caps strips spray kit",
         name="Buddy's Fresh Kit", card="Buddy's Fresh Kit", h1="Buddy's Fresh Kit", flavour="Mint and strawberry",
         pack="One of every PaperMints, 7 packs", price=21.99, img="picflow/kit-all.webp", tile="indigo",
         alt="One of every PaperMints pack together: CoolCaps tubes, tin and Twist, both strips and the mouth spray",
         flag="Save 10%",
         short="One of every PaperMints. Seven packs in one box, for less than buying them separately.",
         lead="Can't decide? Get one of everything: four kinds of CoolCaps, both strips and the mouth spray. A great way to find your favourite, a good gift, and cheaper than buying them one by one.",
         chips=["7 packs", "Mint and strawberry", "Sugar free"],
         gallery=[("picflow/kit-all.webp", "Everything in Buddy's Fresh Kit", 1),
                  ("picflow/post-mix.webp", "Mint and strawberry CoolCaps tubes with strawberries and ice", 0),
                  ("picflow/post-water.webp", "CoolCaps and strips floating on water with a mint leaf", 0)],
         tip="Try them all, then tell me your favourite. Mine's the one you've got with you.", buddy="buddy-thumbs",
         contents=["tube-mint", "tube-straw", "tin", "twist", "strips-mint", "strips-straw", "spray"],
         related=["tin", "twist", "strips-mint", "spray"]),
]
BY_ID = {p["id"]: p for p in PRODUCTS}
# What the kit would cost bought pack by pack, for the "worth" line on its page.
KIT_WORTH = round(sum(BY_ID[i]["price"] for i in BY_ID["kit"]["contents"]), 2)
BY_ID["kit"]["flag"] = "Save " + money(KIT_WORTH - BY_ID["kit"]["price"])  # £2.37 off, about 10%
CAT = {"caps": ("CoolCaps", "shop.html?cat=caps"), "strips": ("Strips", "shop.html?cat=strips"),
       "spray": ("Mouth Spray", "shop.html?cat=spray"), "kit": ("Bundles", "shop.html")}

# --------------------------------------------------------------------------
# Partials
# --------------------------------------------------------------------------
SPRITE = """<svg width="0" height="0" style="position:absolute" aria-hidden="true">
  <symbol id="i-search" viewBox="0 0 24 24"><circle cx="11" cy="11" r="7" fill="none" stroke="currentColor" stroke-width="2.2"/><path d="M20 20l-4-4" stroke="currentColor" stroke-width="2.2" stroke-linecap="round"/></symbol>
  <symbol id="i-user" viewBox="0 0 24 24"><circle cx="12" cy="8" r="4" fill="none" stroke="currentColor" stroke-width="2.2"/><path d="M4 21c1.5-4 4.5-6 8-6s6.5 2 8 6" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round"/></symbol>
  <symbol id="i-bag" viewBox="0 0 24 24"><path d="M5 8h14l-1.2 12.2a2 2 0 0 1-2 1.8H8.2a2 2 0 0 1-2-1.8z" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linejoin="round"/><path d="M9 8V6a3 3 0 0 1 6 0v2" fill="none" stroke="currentColor" stroke-width="2.2"/></symbol>
  <symbol id="i-menu" viewBox="0 0 24 24"><path d="M4 7h16M4 12h16M4 17h16" stroke="currentColor" stroke-width="2.4" stroke-linecap="round"/></symbol>
  <symbol id="i-star" viewBox="0 0 24 24"><path d="M12 2.8l2.8 5.9 6.4.8-4.7 4.4 1.2 6.4L12 17.2l-5.7 3.1 1.2-6.4-4.7-4.4 6.4-.8z"/></symbol>
  <symbol id="i-yes" viewBox="0 0 24 24"><circle cx="12" cy="12" r="11"/><path d="M7 12.5l3.2 3.2L17.5 8.5" fill="none" stroke="#fff" stroke-width="2.6" stroke-linecap="round" stroke-linejoin="round"/></symbol>
  <symbol id="i-no" viewBox="0 0 24 24"><circle cx="12" cy="12" r="11"/><path d="M8.5 8.5l7 7M15.5 8.5l-7 7" stroke="#fff" stroke-width="2.6" stroke-linecap="round"/></symbol>
  <symbol id="i-insta" viewBox="0 0 24 24"><rect x="3" y="3" width="18" height="18" rx="5" fill="none" stroke="currentColor" stroke-width="2"/><circle cx="12" cy="12" r="4" fill="none" stroke="currentColor" stroke-width="2"/><circle cx="17.3" cy="6.7" r="1.2" fill="currentColor"/></symbol>
  <symbol id="i-tiktok" viewBox="0 0 24 24"><path d="M14 3v11.5a3.5 3.5 0 1 1-3.5-3.5" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round"/><path d="M14 3c.4 2.8 2.2 4.6 5 5" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round"/></symbol>
  <symbol id="i-fb" viewBox="0 0 24 24"><path d="M14 8h2.5V4.5H14A4 4 0 0 0 10 8.5V11H7.5v3.5H10V21h3.5v-6.5H16l.5-3.5h-3V8.8c0-.5.2-.8.5-.8z" fill="currentColor"/></symbol>
</svg>"""

TICKER_ITEMS = ["Free UK Tracked 48 delivery on orders over £20", "10% off your first order", "Sugar free", "No chewing", "Alcohol free", "Keto friendly", "Halal"]

NAV = [("shop", "Shop all", "shop.html"), ("caps", "CoolCaps", "shop.html?cat=caps"),
       ("strips", "Strips", "shop.html?cat=strips"), ("spray", "Mouth Spray", "product-mouth-spray.html"),
       ("quiz", "Find your fresh", "index.html#quiz")]


def head(title, desc):
    return f"""<!doctype html>
<html lang="en-GB">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>{esc(title)}</title>
<meta name="description" content="{esc(desc)}">
<link rel="icon" href="{IMG}brand/buddy-icon.png">
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Barlow+Condensed:ital,wght@0,700;1,700;1,800&family=Barlow:wght@400;500;600;700&display=swap" rel="stylesheet">
<link rel="stylesheet" href="style.css">
</head>"""


def header(active):
    items = "".join(f'<span>{t}</span>' for t in TICKER_ITEMS)
    dup = "".join(f'<span aria-hidden="true">{t}</span>' for t in TICKER_ITEMS)
    links = "\n".join(
        f'      <a href="{href}"{" aria-current=\"page\"" if key == active else ""}>{label}</a>'
        for key, label, href in NAV)
    return f"""<a class="skip" href="#top">Skip to content</a>
<div class="ticker" aria-label="Offers and product promises">
  <div class="ticker-track">
    {items}
    {dup}
  </div>
</div>

<header class="site-header">
  <div class="wrap header-row">
    <button class="icon-btn menu-btn" type="button" data-nav-toggle aria-expanded="false" aria-controls="main-nav" aria-label="Menu"><svg><use href="#i-menu"/></svg></button>
    <a class="logo" href="index.html" aria-label="Fresh Breath Direct home"><img src="{IMG}brand/logo.png" alt="Fresh Breath Direct, experts in PaperMints" width="925" height="366"></a>
    <nav id="main-nav" class="main-nav" aria-label="Main">
{links}
      <a href="index.html#trade" class="nav-trade">Trade accounts</a>
    </nav>
    <div class="header-tools">
      <button class="icon-btn" type="button" data-search-open aria-expanded="false" aria-controls="site-search" aria-label="Search the shop"><svg><use href="#i-search"/></svg></button>
      <a class="icon-btn hide-sm" href="#" data-soon="Customer accounts" aria-label="Your account"><svg><use href="#i-user"/></svg></a>
      <a class="icon-btn basket" href="basket.html" aria-label="Basket"{" aria-current=\"page\"" if active == "basket" else ""}><svg><use href="#i-bag"/></svg><span class="count" data-basket-count hidden>0</span></a>
    </div>
  </div>
  <div class="search-panel" id="site-search" hidden>
    <div class="wrap">
      <form class="search-form" action="shop.html" method="get" role="search">
        <label class="sr-only" for="site-q">Search the shop</label>
        <input id="site-q" name="q" type="search" autocomplete="off" placeholder="Search mints, strips, spray…">
        <button class="btn btn-indigo" type="submit">Search</button>
        <button class="icon-btn search-close" type="button" data-search-close aria-label="Close search">×</button>
      </form>
      <ul class="search-results" data-search-results aria-live="polite"></ul>
    </div>
  </div>
</header>"""


CLUB = f"""  <section class="club" id="club">
    <div class="wrap club-row">
      <img class="club-buddy" src="{IMG}web/buddy-thumbs.webp" alt="" aria-hidden="true" loading="lazy">
      <div class="club-copy">
        <h2 class="display">Join Buddy's Fresh Club</h2>
        <p>10% off your first order, plus first dibs on new flavours.</p>
      </div>
      <form class="club-form" data-club>
        <label class="sr-only" for="club-email">Email address</label>
        <input id="club-email" type="email" autocomplete="email" placeholder="Your email address" required>
        <button class="btn btn-indigo" type="submit">Get my code</button>
      </form>
    </div>
  </section>"""

FOOTER = f"""<footer class="site-footer">
  <div class="wrap footer-grid">
    <div class="f-brand">
      <img src="{IMG}brand/logo-white.png" alt="Fresh Breath Direct, experts in PaperMints" width="925" height="366" loading="lazy">
      <p>The UK home of PaperMints. Packed and dispatched by us from Huntingdon, Cambridgeshire.</p>
      <p class="f-address">Fresh Breath Direct Ltd<br>26 Seathwaite, Huntingdon<br>Cambridgeshire PE29 6UY</p>
    </div>
    <div><h3>Shop</h3><a href="shop.html?cat=caps">CoolCaps</a><a href="shop.html?cat=strips">Strips</a><a href="product-mouth-spray.html">Mouth Spray</a><a href="product-fresh-kit.html">Buddy's Fresh Kit</a><a href="index.html#quiz">Find your fresh</a></div>
    <div><h3>Help</h3><a href="help.html#delivery">Delivery</a><a href="help.html#returns">Returns</a><a href="help.html#allergens">Ingredients and allergens</a><a href="help.html#faq">FAQs</a><a href="help.html#contact">Contact us</a></div>
    <div><h3>Company</h3><a href="about.html">About us</a><a href="index.html#trade">Trade accounts</a><a href="#" data-soon="Privacy policy">Privacy policy</a><a href="#" data-soon="Terms and conditions">Terms and conditions</a></div>
  </div>
  <div class="wrap legal">
    <img class="footer-buddy" src="{IMG}web/buddy-wave.webp" alt="" aria-hidden="true" loading="lazy">
    <p>© 2026 Fresh Breath Direct Ltd. Registered in England and Wales, company no. 05224882. VAT GB 453 1000 49. PaperMints® and CoolCaps® are trademarks of PaperMints, Belgium. Fresh Breath Direct is an official UK distributor.</p>
  </div>
</footer>

<script src="catalog.js"></script>
<script src="site.js"></script>
</body>
</html>
"""


def how_section(heading_tag="h2"):
    steps = "\n".join(f"          <li><p><b>{a}</b> {b}</p></li>" for a, b in CAPS_HOW)
    return f"""  <section class="how" id="how">
    <div class="wrap how-grid">
      <div class="how-art">
        <img class="how-pearl" src="{IMG}web/obj-pearl.webp" alt="A CoolCaps pearl: a blue outer capsule with a smaller capsule inside" loading="lazy">
        <span class="badge b-sun how-badge">The world's only double pearl</span>
      </div>
      <div class="how-copy">
        <{heading_tag} class="display">One pearl. Two hits of fresh.</{heading_tag}>
        <ol class="steps">
{steps}
        </ol>
        <p class="fine">0.48 kcal per pearl. Sugar free. Contains soy and aspartame. In an in-vitro lab test against a water control, CoolCaps cut methyl mercaptan, one of the compounds behind bad breath, by 75% after 30 minutes.</p>
      </div>
    </div>
  </section>"""


def card(p):
    tile = f' p-tile-{p["tile"]}' if p.get("tile") else ""
    flag = ""
    if p.get("flag"):
        flag = f'<span class="flag{" flag-red" if p.get("flag_red") else ""}">{esc(p["flag"])}</span>'
    price = money(p["price"])
    long_ = " long" if len(price) > 5 else ""
    kit = p["id"] == "kit"
    extra = f'<img class="kit-buddy" src="{IMG}web/buddy-thumbs.webp" alt="" aria-hidden="true">' if kit else ""
    return f"""        <article class="product{" product-bundle" if kit else ""}" data-type="{p["types"]}">
          <a class="p-link" href="{p["url"]}"><div class="p-tile{tile}"><img src="{IMG}{p["img"]}" alt="{esc(p["alt"])}" loading="lazy"><span class="price-sticker{long_}">{price}</span>{flag}{extra}</div><h3>{esc(p["card"])}</h3></a>
          <p>{esc(p["short"])}</p>
          <button class="btn {"btn-cyan" if kit else "btn-indigo"}" type="button" data-add="{p["id"]}">Add to basket</button>
        </article>"""


def shelf(ids=None):
    items = [BY_ID[i] for i in ids] if ids else PRODUCTS
    return '      <div class="shelf">\n' + "\n".join(card(p) for p in items) + "\n      </div>"


def product_page(p):
    cat_label, cat_url = CAT[p["cat"]]
    tile = f' p-tile-{p["tile"]}' if p.get("tile") else ""
    g0 = p["gallery"][0]
    flag = f'<span class="flag{" flag-red" if p.get("flag_red") else ""}">{esc(p["flag"])}</span>' if p.get("flag") else ""
    thumbs = "\n".join(
        f'            <button type="button" aria-pressed="{"true" if i == 0 else "false"}" aria-label="Show photo {i + 1}: {esc(alt)}" data-src="{IMG}{src}" data-alt="{esc(alt)}" data-cut="{cut}"><img src="{IMG}{src}" alt=""{" class=\"cut\"" if cut else ""} loading="lazy"></button>'
        for i, (src, alt, cut) in enumerate(p["gallery"]))
    variants = ""
    if p.get("variants"):
        links = "".join(
            f'<a href="{BY_ID[v]["url"]}"{" aria-current=\"true\"" if v == p["id"] else ""}>{label}</a>'
            for label, v in p["variants"])
        variants = f'\n          <div class="pd-variants" role="group" aria-label="Flavour">{links}</div>'
    chips = "".join(f"<li>{c}</li>" for c in p["chips"])
    was = f' <s class="pd-was" aria-label="Worth {money(KIT_WORTH)} bought separately">{money(KIT_WORTH)}</s>' if p["cat"] == "kit" else ""
    if p["cat"] == "caps":
        how, allergy = CAPS_HOW, CAPS_ALLERGY
    elif p["cat"] == "strips":
        how, allergy = STRIP_HOW, STRIP_ALLERGY
    elif p["cat"] == "spray":
        how, allergy = SPRAY_HOW, SPRAY_ALLERGY
    else:
        how, allergy = None, KIT_ALLERGY
    if how:
        how_html = "<ol>" + "".join(f"<li><b>{a}</b> {b}</li>" for a, b in how) + "</ol>"
    else:
        how_html = ("<p>Each pack works its own way: pearls melt then you swallow the inner pearl, strips melt on your tongue, "
                    "and the spray is one or two sprays. You'll find full directions on every pack.</p>")

    # Band under the buy box
    if p["cat"] == "caps":
        band = how_section()
    elif p["cat"] == "strips":
        film = f'\n        <img class="sb-film" src="{IMG}picflow/strip-film.webp" alt="" aria-hidden="true" loading="lazy">'
        band = f"""  <section class="strips-band">
    <div class="wrap strips-grid">
      <div class="strips-art">
        <img class="sb-girl" src="{IMG}picflow/man-strip-mouth.webp" alt="A smiling man placing a PaperMints strip on his tongue" loading="lazy">{film}
      </div>
      <div class="strips-copy">
        <h2 class="display">Gone in seconds.</h2>
        <ul class="strip-points">
          <li><b>Paper thin.</b> Put one on your tongue and it melts away. Nothing to chew, nothing to bin.</li>
          <li><b>Flat pocket pack.</b> Fits a wallet, a phone case or a clutch.</li>
          <li><b>Mint or strawberry.</b> Sugar free, both of them.</li>
        </ul>
      </div>
    </div>
  </section>"""
    elif p["cat"] == "spray":
        band = f"""  <section class="strips-band">
    <div class="wrap strips-grid">
      <div class="strips-art">
        <img class="sb-girl" src="{IMG}picflow/girl-spray.webp" alt="A smiling woman holding up PaperMints Mouth Spray" loading="lazy">
      </div>
      <div class="strips-copy">
        <h2 class="display">The fastest fresh.</h2>
        <ul class="strip-points">
          <li><b>Two sprays.</b> Fresh before the lift doors open.</li>
          <li><b>0% alcohol.</b> No sting, just natural mint extracts.</li>
          <li><b>200 sprays a pack.</b> Made in Belgium.</li>
        </ul>
      </div>
    </div>
  </section>"""
    else:
        items = "\n".join(
            f'        <a class="kit-item" href="{BY_ID[i]["url"]}"><img src="{IMG}{BY_ID[i]["img"]}" alt="" loading="lazy"><b>{esc(BY_ID[i]["card"])}</b><span>{esc(BY_ID[i]["pack"])}</span></a>'
            for i in p["contents"])
        band = f"""  <section class="kit-contents">
    <div class="wrap">
      <h2 class="display">What's in the kit</h2>
      <div class="kit-grid">
{items}
      </div>
      <p class="fine">Worth {money(KIT_WORTH)} if you buy the packs one by one. The kit is {money(p["price"])}, so you save {money(KIT_WORTH - p["price"])}.</p>
    </div>
  </section>"""

    crumbs_cat = "" if p["cat"] == "kit" else f'<a href="{cat_url}">{cat_label}</a>'
    body = f"""<main id="top" class="pd">
  <div class="wrap">
    <nav class="crumbs" aria-label="Breadcrumb"><a href="index.html">Home</a><a href="shop.html">Shop</a>{crumbs_cat}<span aria-current="page">{esc(p["h1"])}</span></nav>
    <div class="pd-grid">
      <div class="pd-gallery">
        <div class="pd-main p-tile{tile}"><img id="pd-img" class="{"cut" if g0[2] else ""}" src="{IMG}{g0[0]}" alt="{esc(g0[1])}">{flag}</div>
        <div class="pd-thumbs" role="group" aria-label="Product photos">
{thumbs}
        </div>
      </div>
      <div class="pd-info">
        <p class="pd-kicker">{cat_label if p["cat"] != "kit" else "Bundle"} · {esc(p["flavour"])}</p>
        <h1 class="display">{esc(p["h1"])}</h1>
        <p class="pd-pack">{esc(p["pack"])}</p>
        <p class="pd-price">{money(p["price"])}{was} <small>inc. VAT</small></p>{variants}
        <p class="pd-lead">{esc(p["lead"])}</p>
        <ul class="pd-chips">{chips}</ul>
        <div class="pd-buy">
          <div class="qty"><button type="button" data-qty="-1" aria-label="One fewer">−</button><input id="qty" type="number" inputmode="numeric" min="1" max="99" value="1" aria-label="Quantity"><button type="button" data-qty="1" aria-label="One more">+</button></div>
          <button class="btn btn-cyan pd-add" type="button" data-add="{p["id"]}" data-qty-from="#qty">Add to basket</button>
        </div>
        <ul class="pd-perks">
          <li>Free UK Tracked 48 delivery on orders over £20</li>
          <li><a href="#club">10% off your first order</a> when you join Buddy's Fresh Club</li>
          <li>Unopened packs can be returned within 14 days</li>
        </ul>
        <div class="pd-tip"><img src="{IMG}web/{p["buddy"]}.webp" alt="" loading="lazy"><p><b>Buddy's tip</b>{esc(p["tip"])}</p></div>
        <div class="acc">
          <details open><summary>How to use</summary>{how_html}</details>
          <details><summary>Ingredients and allergens</summary>{allergy}</details>
          <details><summary>Delivery and returns</summary><p>Royal Mail Tracked 48 is £3.45, and free on orders over £20. Need it sooner? Royal Mail Tracked 24 is £4.95, or £1.50 on orders over £20. We deliver to UK addresses only, packed and dispatched from Huntingdon.</p><p>Unopened packs can be returned within 14 days of delivery. Return postage is paid by you. <a href="help.html#delivery">Delivery</a> and <a href="help.html#returns">returns</a> in full.</p></details>
        </div>
      </div>
    </div>
  </div>

{band}

  <section class="related">
    <div class="wrap">
      <h2 class="display">Goes well with</h2>
{shelf(p["related"])}
    </div>
  </section>

{CLUB}
</main>"""
    title = f'{p["h1"]} | PaperMints UK | Fresh Breath Direct'
    desc = f'{p["h1"]}: {p["short"]} {money(p["price"])} from Fresh Breath Direct, the UK home of PaperMints.'
    return page(title, desc, p["cat"] if p["cat"] in ("caps", "strips", "spray") else "shop", body)


def page(title, desc, active, body):
    return "\n".join([head(title, desc), "<body>", "", SPRITE, "", header(active), "", body, "", FOOTER])


def fill(fragment):
    """Expand <!--shelf-->, <!--shelf:a,b-->, <!--how-->, <!--club--> markers in a page fragment."""
    fragment = re.sub(r"<!--shelf:([\w,-]+)-->", lambda m: shelf(m.group(1).split(",")), fragment)
    return (fragment.replace("<!--shelf-->", shelf()).replace("<!--how-->", how_section())
            .replace("<!--club-->", CLUB))


def fragment_page(name):
    raw = open(os.path.join(SRC, "pages", name), encoding="utf-8").read()
    meta_line, body = raw.split("\n", 1)
    meta = json.loads(meta_line[4:-3])  # <!--{json}-->
    main_class = f' class="{meta["main"]}"' if meta.get("main") else ""
    body = f'<main id="top"{main_class}>\n{fill(body).rstrip()}\n</main>'
    return page(meta["title"], meta["description"], meta.get("nav", ""), body)


SEARCH_WORDS = {
    "caps": "coolcaps cool caps pearl double pearl capsule",
    "strips": "strip breath strips film melt tongue paper thin",
    "spray": "spray mouth spray mist 0% alcohol free",
    "kit": "kit bundle gift set everything all coolcaps strips spray",
}


def catalog_js():
    def words(p):
        return " ".join([p["name"], p["card"], p["pack"], p["short"], p["flavour"], " ".join(p["chips"]),
                         SEARCH_WORDS[p["cat"]]]).lower()
    data = {p["id"]: {"name": p["name"], "card": p["card"], "pack": p["pack"], "price": p["price"],
                      "img": IMG + p["img"], "url": p["url"], "tile": p.get("tile", ""), "search": words(p)}
            for p in PRODUCTS}
    return ("/* Built by _src/build.py from the product data. Do not edit by hand. */\n"
            "window.FBD_PRODUCTS = " + json.dumps(data, indent=1, ensure_ascii=False) + ";\n")


def main():
    written = []

    def write(name, text):
        with open(os.path.join(OUT, name), "w", encoding="utf-8", newline="\n") as f:
            f.write(text)
        written.append(name)

    for name in sorted(os.listdir(os.path.join(SRC, "pages"))):
        if name.endswith(".html"):
            write(name, fragment_page(name))
    for p in PRODUCTS:
        write(p["url"], product_page(p))
    write("catalog.js", catalog_js())
    css = "\n".join(open(os.path.join(SRC, n), encoding="utf-8").read() for n in ("base.css", "site.css", "pages.css"))
    write("style.css", "/* Built by _src/build.py from base.css + site.css + pages.css. Do not edit by hand. */\n" + css)
    print("wrote", len(written), "files:", ", ".join(written))


if __name__ == "__main__":
    main()
