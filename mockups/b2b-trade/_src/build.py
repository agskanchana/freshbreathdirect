"""Builds the Fresh Breath Direct Trade (B2B) static mockup from shared partials.

    python mockups/b2b-trade/_src/build.py

Writes the HTML pages, catalog.js and style.css into mockups/b2b-trade/.
Concatenates the consumer CSS (base.css + site.css + pages.css) with trade.css.
Edit the partials, product data and page fragments in _src/, never the built files.
"""
import html
import json
import os
import re

SRC = os.path.dirname(os.path.abspath(__file__))
OUT = os.path.dirname(SRC)
B2C_SRC = os.path.normpath(os.path.join(OUT, "..", "b2c-r2-instant-fresh-buddy", "_src"))
IMG = "../shared/img/"
B2C_URL = "../b2c-r2-instant-fresh-buddy/index.html"


def esc(s):
    return html.escape(str(s), quote=True)


def money(n):
    return "£%.2f" % n


# --------------------------------------------------------------------------
# Product data (from the client, 9 Dec 2026). All trade prices are ex VAT.
# Allergen copy matches the consumer site build.py verbatim.
# --------------------------------------------------------------------------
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

LINES = {
    "strips": {"name": "Breath Strips", "price5": 20.00},
    "tubes": {"name": "CoolCaps 18-pearl tubes", "price5": 27.00},
    "tin": {"name": "CoolCaps 40-pearl tins", "price5": 19.80},
    "twist": {"name": "CoolCaps CoolTwist", "price5": 35.70},
    "spray": {"name": "Mouth Spray", "price5": 17.50},
}

FAMILY_LABEL = {
    "caps": "CoolCaps",
    "strips": "Breath Strips",
    "spray": "Mouth Spray",
    "kit": "Starter offer",
}

STANDARD_PRODUCTS = [
    dict(
        id="strips-mint",
        url="product-strips-mint.html",
        name="PaperMints Breath Strips, Fresh Mint",
        short="Breath Strips, Fresh Mint",
        flavour="Fresh Mint",
        case="24 pocket packs",
        units=24,
        rrp=2.25,
        price=22.50,
        price5=20.00,
        line="strips",
        family="strips",
        img="picflow/display-strips.webp",
        alt="PaperMints Breath Strips Fresh Mint 24-pack counter display box",
        lead="24 flat pocket packs of sugar-free fresh mint breath strips in a counter-ready display box. Each pack holds 24 melt-in-seconds strips with nothing to chew.",
        chips=["Sugar free", "No chewing", "Melts in seconds", "Counter-ready outer"],
        gallery=[
            ("picflow/display-strips.webp", "Breath Strips Fresh Mint 24-pack counter display box", 1),
            ("picflow/pack-strips-mint.webp", "PaperMints Breath Strips Fresh Mint pocket pack", 1),
            ("picflow/life-strips-car.webp", "Customer holding a PaperMints Breath Strips pocket pack", 0),
        ],
        in_case="One counter-ready outer containing 24 pocket packs of PaperMints Breath Strips in Fresh Mint (24 strips per pack).",
        tips="Place right next to the till for impulse pick-ups. Flat pocket packs appeal to commuters, drivers and anyone who prefers not to chew gum.",
        allergy=STRIP_ALLERGY,
        variants=[("Fresh Mint", "strips-mint"), ("Strawberry", "strips-straw")],
        related=["strips-straw", "tubes-mint", "spray", "starter-kit"],
    ),
    dict(
        id="strips-straw",
        url="product-strips-straw.html",
        name="PaperMints Breath Strips, Strawberry",
        short="Breath Strips, Strawberry",
        flavour="Strawberry",
        case="24 pocket packs",
        units=24,
        rrp=2.25,
        price=22.50,
        price5=20.00,
        line="strips",
        family="strips",
        tile="pink",
        flag="New",
        flag_red=True,
        img="picflow/pack-strips-straw.webp",
        alt="PaperMints Breath Strips Strawberry pocket pack",
        lead="24 flat pocket packs of sugar-free strawberry breath strips. A softer, fruity option alongside Fresh Mint, and both flavours combine towards the 5+ cases price.",
        chips=["Sugar free", "No chewing", "Melts in seconds", "Combines with Mint for 5+ price"],
        gallery=[
            ("picflow/pack-strips-straw.webp", "PaperMints Breath Strips Strawberry pocket pack", 1),
            ("picflow/display-strips.webp", "PaperMints Breath Strips counter display format", 1),
            ("picflow/life-strips-ladies.webp", "Two customers holding PaperMints Breath Strips packs", 0),
        ],
        in_case="One outer containing 24 pocket packs of PaperMints Breath Strips in Strawberry (24 strips per pack). Combines with Fresh Mint strips for the 5+ cases price.",
        tips="Stock alongside Fresh Mint to catch customers who find strong peppermint too sharp. Bright pink packs stand out well on pharmacy counters.",
        allergy=STRIP_ALLERGY,
        variants=[("Fresh Mint", "strips-mint"), ("Strawberry", "strips-straw")],
        related=["strips-mint", "tubes-straw", "spray", "starter-kit"],
    ),
    dict(
        id="tubes-mint",
        url="product-tubes-mint.html",
        name="CoolCaps 18-pearl tubes, Fresh Mint",
        short="CoolCaps 18-pearl, Fresh Mint",
        flavour="Fresh Mint",
        case="32-tube display box",
        units=32,
        rrp=2.25,
        price=30.00,
        price5=27.00,
        line="tubes",
        family="caps",
        img="products/display-coolcaps.webp",
        alt="CoolCaps 18-pearl tubes Fresh Mint 32-tube display box",
        lead="32 slim tubes of 18 CoolCaps double pearls in a counter-ready display box. Outer pearl melts for instant mint, inner pearl is swallowed for longer-lasting fresh breath.",
        chips=["Sugar free", "No chewing", "Alcohol free", "Halal", "Keto friendly"],
        gallery=[
            ("products/display-coolcaps.webp", "CoolCaps 18-pearl tubes Fresh Mint 32-tube display box", 1),
            ("picflow/pack-tube-mint.webp", "CoolCaps Fresh Mint tube of 18 double pearls", 1),
            ("picflow/life-pocket.webp", "CoolCaps 18-pearl tube carried in a jeans pocket", 0),
        ],
        in_case="One 32-tube counter display box of CoolCaps Fresh Mint (18 double pearls per tube). Combines with Strawberry 18-pearl tubes for the 5+ cases price.",
        tips="The entry-price CoolCaps line at £2.25 RRP. Easy for pharmacy and dental teams to recommend to customers looking for sugar-free, halal and keto-friendly breath care.",
        allergy=CAPS_ALLERGY,
        variants=[("Fresh Mint", "tubes-mint"), ("Strawberry", "tubes-straw")],
        related=["tubes-straw", "tin", "strips-mint", "starter-kit"],
    ),
    dict(
        id="tubes-straw",
        url="product-tubes-straw.html",
        name="CoolCaps 18-pearl tubes, Strawberry",
        short="CoolCaps 18-pearl, Strawberry",
        flavour="Strawberry",
        case="32-tube display box",
        units=32,
        rrp=2.25,
        price=30.00,
        price5=27.00,
        line="tubes",
        family="caps",
        tile="pink",
        img="picflow/pack-tube-straw.webp",
        alt="CoolCaps 18-pearl tubes Strawberry pocket pack",
        lead="32 tubes of 18 CoolCaps double pearls with a smooth strawberry taste. Sugar free, halal and keto friendly, combining with Fresh Mint tubes for the 5+ cases price.",
        chips=["Sugar free", "No chewing", "Alcohol free", "Halal", "Keto friendly"],
        gallery=[
            ("picflow/pack-tube-straw.webp", "CoolCaps Strawberry tube of 18 double pearls", 1),
            ("products/display-coolcaps.webp", "CoolCaps 32-tube counter display format", 1),
            ("picflow/life-lake.webp", "Customer holding a CoolCaps Strawberry tube outdoors", 0),
        ],
        in_case="One 32-tube display box of CoolCaps Strawberry (18 double pearls per tube). Combines with Fresh Mint 18-pearl tubes for the 5+ cases price.",
        tips="Pairs neatly with Fresh Mint tubes to broaden impulse appeal without taking up much counter space.",
        allergy=CAPS_ALLERGY,
        variants=[("Fresh Mint", "tubes-mint"), ("Strawberry", "tubes-straw")],
        related=["tubes-mint", "strips-straw", "spray", "starter-kit"],
    ),
    dict(
        id="tin",
        url="product-tin.html",
        name="CoolCaps 40-pearl dispenser tin",
        short="CoolCaps 40-pearl tin",
        flavour="Fresh Mint",
        case="12 tins",
        units=12,
        rrp=4.48,
        price=22.40,
        price5=19.80,
        line="tin",
        family="caps",
        flag="Popular",
        img="picflow/display-tins.webp",
        alt="CoolCaps 40-pearl dispenser tin 12-tin counter display box",
        lead="12 slide-open dispenser tins of 40 CoolCaps double pearls in a compact counter outer. Popular repeat purchase for desks, handbags and cars.",
        chips=["Sugar free", "No chewing", "Alcohol free", "Halal", "Keto friendly"],
        gallery=[
            ("picflow/display-tins.webp", "CoolCaps 40-pearl dispenser tins 12-tin display box", 1),
            ("picflow/pack-tin.webp", "CoolCaps slide-open dispenser tin of 40 pearls", 1),
            ("picflow/life-coffee.webp", "CoolCaps tin on a cafe table beside coffee", 0),
        ],
        in_case="One counter display box containing 12 slide-open tins of 40 CoolCaps Fresh Mint double pearls.",
        tips="Strong mid-tier step-up from the 18-pearl tube. Customers who try a tube often move up to the 40-pearl tin for everyday use.",
        allergy=CAPS_ALLERGY,
        related=["tubes-mint", "twist", "strips-mint", "starter-kit"],
    ),
    dict(
        id="twist",
        url="product-twist.html",
        name="CoolCaps CoolTwist, 60 pearls",
        short="CoolCaps CoolTwist",
        flavour="Fresh Mint",
        case="14-tube display box",
        units=14,
        rrp=6.89,
        price=40.20,
        price5=35.70,
        line="twist",
        family="caps",
        img="picflow/display-twist.webp",
        alt="CoolCaps CoolTwist 60-pearl 14-tube display box",
        lead="14 twist-top tubes of 60 CoolCaps double pearls in a counter display box. The largest pack size in the range, delivering the highest cash margin per sale.",
        chips=["Sugar free", "No chewing", "Alcohol free", "Halal", "Keto friendly"],
        gallery=[
            ("picflow/display-twist.webp", "CoolCaps CoolTwist 14-tube counter display box", 1),
            ("picflow/pack-twist.webp", "CoolCaps CoolTwist 60-pearl tube", 1),
            ("web/obj-pearl.webp", "CoolCaps double pearl close up", 1),
        ],
        in_case="One 14-tube counter display box of CoolCaps CoolTwist (60 double pearls per twist-top tube).",
        tips="Highlight the 60-pearl value size for regular breath-freshener buyers and dental patients. Highest unit cash margin in the PaperMints range.",
        allergy=CAPS_ALLERGY,
        related=["tin", "tubes-mint", "spray", "starter-kit"],
    ),
    dict(
        id="spray",
        url="product-spray.html",
        name="PaperMints Mouth Spray, 200 sprays",
        short="Mouth Spray, 200 sprays",
        flavour="Fresh Mint",
        case="12 sprays",
        units=12,
        rrp=3.99,
        price=19.95,
        price5=17.50,
        line="spray",
        family="spray",
        img="picflow/display-spray.webp",
        alt="PaperMints Mouth Spray 200 sprays 12-unit counter display box",
        lead="12 pocket mouth sprays in a counter display box. 200 sprays per unit, sugar free and 0% alcohol, made in Belgium.",
        chips=["Sugar free", "0% alcohol", "200 sprays", "Made in Belgium"],
        gallery=[
            ("picflow/display-spray.webp", "PaperMints Mouth Spray 12-unit counter display box", 1),
            ("picflow/pack-spray.webp", "PaperMints Mouth Spray pocket pack", 1),
            ("picflow/life-spray-street.webp", "Customer using PaperMints Mouth Spray outdoors", 0),
        ],
        in_case="One counter display box containing 12 PaperMints Mouth Sprays (200 sprays per pack). Required alongside Strips and CoolCaps to qualify for a free counter display unit.",
        tips="Great option for customers looking for an alcohol-free spray format. Including one Mouth Spray outer in a mixed order helps unlock a free counter display unit.",
        allergy=SPRAY_ALLERGY,
        related=["strips-mint", "tubes-mint", "tin", "starter-kit"],
    ),
]

# Compute derived metrics for every standard product (never hard-coded)
for p in STANDARD_PRODUCTS:
    p["case_rrp"] = round(p["rrp"] * p["units"], 2)
    p["unit_cost"] = p["price"] / p["units"]
    p["unit_cost5"] = p["price5"] / p["units"]
    rrp_ex_vat = p["rrp"] / 1.2
    p["por"] = round((rrp_ex_vat - p["unit_cost"]) / rrp_ex_vat * 100)
    p["margin_text"] = "%d%% margin (POR)" % p["por"]
    p["margin_short"] = "%d%% POR" % p["por"]

BY_ID = {p["id"]: p for p in STANDARD_PRODUCTS}

# Pharmacy Counter Starter Kit (derived totals computed from component outers)
# Gareth 20 Dec: the kit should have the spray (display unit holds 18s CoolCaps, 40s tin, wafers, sprays).
STARTER_CONTENTS = ["tubes-mint", "strips-mint", "twist", "spray"]
STARTER_RETAIL = round(sum(BY_ID[i]["case_rrp"] for i in STARTER_CONTENTS), 2)
STARTER_STD_TRADE = round(sum(BY_ID[i]["price"] for i in STARTER_CONTENTS), 2)
STARTER_PRICE = 85.00
STARTER_SAVING = round(STARTER_STD_TRADE - STARTER_PRICE, 2)
STARTER_POR = round((STARTER_RETAIL / 1.2 - STARTER_PRICE) / (STARTER_RETAIL / 1.2) * 100)

STARTER_KIT = dict(
    id="starter-kit",
    url="product-starter-kit.html",
    name="Pharmacy Counter Starter Kit",
    short="Pharmacy Counter Starter Kit",
    flavour="Fresh Mint",
    case="4 outers + free display",
    units=sum(BY_ID[i]["units"] for i in STARTER_CONTENTS),
    rrp=None,
    case_rrp=STARTER_RETAIL,
    std_trade=STARTER_STD_TRADE,
    saving=STARTER_SAVING,
    price=STARTER_PRICE,
    price5=None,
    line="starter-kit",
    family="kit",
    tile="sun",
    flag="Starter offer",
    img="picflow/man-display.webp",
    alt="Retailer holding the PaperMints counter display unit with stock",
    lead="Everything a pharmacy, dental practice or independent shop needs to launch PaperMints on the counter in one box. Four full display outers, including Mouth Spray, plus a free branded counter display unit.",
    chips=["4 counter outers", "Free counter display", "Qualifies for free next-day delivery"],
    gallery=[
        ("picflow/man-display.webp", "PaperMints counter display unit held by a retailer", 1),
        ("products/display-coolcaps.webp", "CoolCaps 32-tube display box, Fresh Mint", 1),
        ("picflow/display-strips.webp", "PaperMints Breath Strips 24-pack outer, Fresh Mint", 1),
        ("picflow/display-twist.webp", "CoolCaps CoolTwist 14-tube display box", 1),
        ("picflow/display-spray.webp", "PaperMints Mouth Spray 12-unit display box", 1),
    ],
    contents=STARTER_CONTENTS,
    margin_text=f"{STARTER_POR}% margin (POR)",
    case_short="4 outers + display",
    margin_cap=f"{STARTER_POR}% margin (POR)",
    margin_short=f"{STARTER_POR}% POR",
    in_case="1 x CoolCaps 32-tube display box (Fresh Mint), 1 x PaperMints Breath Strips 24-pack outer (Fresh Mint), 1 x CoolCaps CoolTwist 14-tube display box, 1 x PaperMints Mouth Spray 12-unit display box, plus a free branded counter display unit.",
    tips="Place the counter display beside the till or prescription collection point. A single Starter Kit already qualifies for free UK next-day delivery.",
    allergy=KIT_ALLERGY,
    related=["spray", "tin", "strips-straw", "tubes-straw"],
)

ALL_PRODUCTS = [STARTER_KIT] + STANDARD_PRODUCTS
BY_ID["starter-kit"] = STARTER_KIT


# --------------------------------------------------------------------------
# Shared SVG sprite, header, footer, reusable bands
# --------------------------------------------------------------------------
SPRITE = """<svg width="0" height="0" style="position:absolute" aria-hidden="true">
  <symbol id="i-user" viewBox="0 0 24 24"><circle cx="12" cy="8" r="4" fill="none" stroke="currentColor" stroke-width="2.2"/><path d="M4 21c1.5-4 4.5-6 8-6s6.5 2 8 6" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round"/></symbol>
  <symbol id="i-bag" viewBox="0 0 24 24"><path d="M5 8h14l-1.2 12.2a2 2 0 0 1-2 1.8H8.2a2 2 0 0 1-2-1.8z" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linejoin="round"/><path d="M9 8V6a3 3 0 0 1 6 0v2" fill="none" stroke="currentColor" stroke-width="2.2"/></symbol>
  <symbol id="i-menu" viewBox="0 0 24 24"><path d="M4 7h16M4 12h16M4 17h16" stroke="currentColor" stroke-width="2.4" stroke-linecap="round"/></symbol>
  <symbol id="i-lock" viewBox="0 0 24 24"><rect x="5" y="11" width="14" height="10" rx="2.5" fill="none" stroke="currentColor" stroke-width="2.2"/><path d="M8 11V8a4 4 0 0 1 8 0v3" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round"/></symbol>
</svg>"""

NAV = [
    ("range", "Range", "range.html"),
    ("starter", "Starter Kit", "product-starter-kit.html"),
    ("how", "How it works", "index.html#how-it-works"),
    ("delivery", "Delivery", "help.html#delivery"),
    ("faq", "FAQs", "help.html#faq"),
]


def lock_pill(extra_cls="", label="Log in to see trade prices"):
    cls = "price-lock" + (" " + extra_cls if extra_cls else "")
    return f'<a class="{cls} logged-out-only" href="login.html"><svg aria-hidden="true"><use href="#i-lock"/></svg>{esc(label)}</a>'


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
<script>try{{if(localStorage.getItem("fbd-trade-session")==="approved")document.documentElement.classList.add("is-approved");}}catch(e){{}}</script>
</head>"""


def header(active):
    links = "\n".join(
        f'      <a href="{href}"{" aria-current=\"page\"" if key == active else ""}>{label}</a>'
        for key, label, href in NAV
    )
    return f"""<a class="skip" href="#top">Skip to content</a>
<div class="trade-bar" aria-label="Trade terms summary">
  <div class="wrap trade-bar-row">
    <p class="trade-bar-facts">50% margin (POR) on every line · Free next-day delivery over £75 ex VAT · Minimum order £50 ex VAT</p>
    <a class="trade-bar-b2c" href="{B2C_URL}">Shopping for yourself? Visit freshbreathdirect.co.uk</a>
  </div>
</div>

<header class="site-header">
  <div class="wrap header-row">
    <button class="icon-btn menu-btn" type="button" data-nav-toggle aria-expanded="false" aria-controls="main-nav" aria-label="Menu"><svg><use href="#i-menu"/></svg></button>
    <a class="logo-trade" href="index.html" aria-label="Fresh Breath Direct Trade home">
      <img src="{IMG}brand/logo.png" alt="Fresh Breath Direct, experts in PaperMints" width="925" height="366">
      <span class="trade-badge">Trade</span>
    </a>
    <nav id="main-nav" class="main-nav" aria-label="Main">
{links}
      <div class="nav-mobile-auth">
        <a class="btn btn-ghost btn-sm logged-out-only" href="login.html">Log in</a>
        <a class="btn btn-cyan btn-sm logged-out-only" href="apply.html">Apply for an account</a>
        <a class="btn btn-ghost btn-sm trade-only" href="#" data-soon="Your trade account">Your account</a>
        <button class="btn btn-indigo btn-sm trade-only" type="button" data-logout>Log out</button>
      </div>
    </nav>
    <div class="header-auth logged-out-only">
      <a class="btn btn-ghost btn-sm" href="login.html">Log in</a>
      <a class="btn btn-cyan btn-sm" href="apply.html">Apply for an account</a>
    </div>
    <div class="header-account trade-only">
      <a class="acct-link" href="#" data-soon="Your trade account"><svg aria-hidden="true"><use href="#i-user"/></svg>Your account</a>
      <button class="acct-logout" type="button" data-logout>Log out</button>
      <a class="trade-basket-btn" href="basket.html" aria-label="Trade order basket"{" aria-current=\"page\"" if active == "basket" else ""}>
        <svg aria-hidden="true"><use href="#i-bag"/></svg>
        <span class="tb-count" data-basket-count>0</span>
        <span class="tb-sub" data-basket-sub>£0.00 <small>ex VAT</small></span>
      </a>
    </div>
  </div>
</header>"""


FOOTER = f"""<footer class="site-footer">
  <div class="wrap footer-grid">
    <div class="f-brand">
      <img src="{IMG}brand/logo-white.png" alt="Fresh Breath Direct, experts in PaperMints" width="925" height="366" loading="lazy">
      <p>Official UK trade portal for PaperMints breath fresheners. Supplying pharmacies, dental practices and independent retailers across the UK.</p>
      <p class="f-address">Fresh Breath Direct Ltd<br>26 Seathwaite, Huntingdon<br>Cambridgeshire PE29 6UY</p>
    </div>
    <div>
      <h3>Trade</h3>
      <a href="range.html">Range</a>
      <a href="product-starter-kit.html">Starter Kit</a>
      <a href="apply.html">Apply for an account</a>
      <a href="login.html">Log in</a>
    </div>
    <div>
      <h3>Support</h3>
      <a href="help.html#delivery">Delivery</a>
      <a href="help.html#display">Free counter display</a>
      <a href="help.html#faq">FAQs</a>
      <a href="help.html#contact">Contact</a>
    </div>
    <div>
      <h3>Company</h3>
      <a href="{B2C_URL}">Consumer shop</a>
      <a href="#" data-soon="Privacy policy">Privacy policy</a>
      <a href="#" data-soon="Terms and conditions">Terms and conditions</a>
    </div>
  </div>
  <div class="wrap legal">
    <img class="footer-buddy" src="{IMG}web/buddy-wave.webp" alt="" aria-hidden="true" loading="lazy">
    <p>© 2026 Fresh Breath Direct Ltd. Registered in England and Wales, company no. 05224882. VAT GB 453 1000 49. PaperMints® and CoolCaps® are trademarks of PaperMints, Belgium. Fresh Breath Direct is an official UK distributor.</p>
  </div>
</footer>

<script src="catalog.js"></script>
<script src="trade.js"></script>
</body>
</html>
"""


TRADE_CTA_BAND = f"""  <section class="trade-cta-band">
    <div class="wrap trade-cta-row">
      <img class="trade-cta-buddy" src="{IMG}web/buddy-thumbs.webp" alt="" aria-hidden="true" loading="lazy">
      <div class="trade-cta-copy">
        <h2 class="display">Ready to stock PaperMints?</h2>
        <p>Apply in a couple of minutes. We check every application and email you when your account is approved.</p>
      </div>
      <div class="cta-row">
        <a class="btn btn-cyan logged-out-only" href="apply.html">Apply for an account</a>
        <a class="btn btn-ghost logged-out-only" href="login.html">Log in</a>
        <a class="btn btn-cyan trade-only" href="range.html">Start a trade order</a>
      </div>
    </div>
  </section>
  <div class="contact-strip">
    <div class="wrap contact-strip-row">
      <p><b>Questions before you apply?</b> Get in touch with our team in Huntingdon.</p>
      <a href="help.html#contact">Contact us</a>
    </div>
  </div>"""


def starter_band():
    sk = STARTER_KIT
    trio = "\n".join(
        f'          <figure><img src="{IMG}{BY_ID[i]["img"]}" alt="{esc(BY_ID[i]["alt"])}" loading="lazy"><figcaption>{esc(BY_ID[i]["short"])}<br>({esc(BY_ID[i]["case"])})</figcaption></figure>'
        for i in sk["contents"]
    )
    return f"""  <section class="starter-band" id="starter-kit">
    <div class="wrap starter-grid">
      <div>
        <span class="starter-kicker">Hero offer for new accounts</span>
        <h2 class="display">Pharmacy Counter Starter Kit</h2>
        <p class="starter-lead">A ready-to-sell counter launch in one box: four full display outers plus a free branded counter display unit.</p>
        <ul class="starter-list">
          <li>1 × CoolCaps 32-tube display box (Fresh Mint)</li>
          <li>1 × PaperMints Breath Strips 24-pack outer (Fresh Mint)</li>
          <li>1 × CoolCaps CoolTwist 14-tube display box</li>
          <li>1 × PaperMints Mouth Spray 12-unit display box</li>
          <li>Free branded counter display unit</li>
        </ul>
        <div class="starter-nums">
          <div class="starter-stat"><small>Retail value (inc VAT)</small><b>{money(sk["case_rrp"])}</b></div>
          <div class="starter-stat"><small>Retailer margin</small><b>{esc(sk["margin_cap"])}</b></div>
          <div class="starter-stat trade-only"><small>Kit trade price (save {money(sk["saving"])})</small><b>{money(sk["price"])} ex VAT</b></div>
          <div class="logged-out-only">{lock_pill("price-lock-light")}</div>
        </div>
        <div class="cta-row">
          <a class="btn btn-indigo" href="{sk["url"]}">View Starter Kit</a>
          <button class="btn btn-cyan trade-only" type="button" data-add="starter-kit">Add Starter Kit to order</button>
          <a class="btn btn-market logged-out-only" href="apply.html">Apply for an account</a>
        </div>
        <span class="tbc">TBC: exact flavours included in the Starter Kit to confirm.</span>
      </div>
      <div class="starter-art">
        <div class="starter-trio">
{trio}
        </div>
        <div class="starter-bonus-strip">Includes a free branded counter display unit</div>
      </div>
    </div>
  </section>"""


def trade_card(p):
    tile = f' p-tile-{p["tile"]}' if p.get("tile") else ""
    flag = ""
    if p.get("flag"):
        flag = f'<span class="flag{" flag-red" if p.get("flag_red") else ""}">{esc(p["flag"])}</span>'
    is_kit = p["id"] == "starter-kit"
    if is_kit:
        rrp_block = f'<div><span>Retail value</span><b>{money(p["case_rrp"])} inc VAT</b></div><div><span>Margin</span><b>{esc(p["margin_short"])}</b></div>'
        price_sub = f'Save {money(p["saving"])} vs buying separately ({money(p["std_trade"])})'
        btn_label = "Add Starter Kit"
    else:
        rrp_block = f'<div><span>RRP each</span><b>{money(p["rrp"])} inc VAT</b></div><div><span>Margin</span><b>{esc(p["margin_short"])}</b></div>'
        price_sub = f'{money(p["unit_cost"])}/unit · 5+ cases: {money(p["price5"])} ({money(p["unit_cost5"])}/unit)'
        btn_label = "Add 1 case"
    return f"""        <article class="product trade-card">
          <a class="p-link" href="{p["url"]}">
            <div class="p-tile{tile}"><img src="{IMG}{p["img"]}" alt="{esc(p["alt"])}" loading="lazy">{flag}</div>
            <h3>{esc(p["short"])}</h3>
          </a>
          <p class="tc-case">{esc(p["case"])} · Case RRP {money(p["case_rrp"])}</p>
          <div class="tc-meta">{rrp_block}</div>
          <div class="tc-pricing trade-only">
            <div class="tc-price-line"><span class="tc-price">{money(p["price"])} <small>ex VAT</small></span></div>
            <p class="tc-price5">{esc(price_sub)}</p>
            <button class="btn btn-indigo" type="button" data-add="{p["id"]}">{btn_label}</button>
          </div>
          <div class="tc-lock-wrap logged-out-only">
            {lock_pill()}
          </div>
        </article>"""


def trade_shelf(ids=None):
    items = [BY_ID[i] for i in ids] if ids else STANDARD_PRODUCTS
    return '      <div class="shelf">\n' + "\n".join(trade_card(p) for p in items) + "\n      </div>"


def qo_row(p):
    is_kit = p["id"] == "starter-kit"
    row_cls = ' class="qo-starter"' if is_kit else ""
    types = "all caps strips spray" if is_kit else f'all {p["family"]}'
    thumb_cls = f' {p["tile"]}' if p.get("tile") else ""
    tag = '<span class="qo-tag">Starter offer</span>' if is_kit else ""
    sub = "4 display outers + free display" if is_kit else f'{FAMILY_LABEL[p["family"]]} · {p["flavour"]}'

    if is_kit:
        rrp_cell = f'<span class="qo-num">{money(p["case_rrp"])}<small>Retail value inc VAT</small></span>'
        unit_cell = f'<span class="trade-only qo-num">Save {money(p["saving"])}<small>vs {money(p["std_trade"])} separately</small></span><span class="logged-out-only qo-sub">Log in</span>'
        tier5_cell = '<span class="qo-sub">Bundle price</span>'
        margin_cell = esc(p["margin_short"])
    else:
        rrp_cell = f'<span class="qo-num">{money(p["rrp"])}<small>Case RRP {money(p["case_rrp"])}</small></span>'
        unit_cell = f'<span class="trade-only qo-num">{money(p["unit_cost"])}<small>ex VAT</small></span><span class="logged-out-only qo-sub">Log in</span>'
        tier5_cell = (f'<span class="trade-only qo-price5">{money(p["price5"])}<small>{money(p["unit_cost5"])} / unit</small></span>'
                      '<span class="logged-out-only qo-sub">Log in</span>')
        margin_cell = esc(p["margin_short"])

    price_cell = (f'<span class="trade-only qo-num">{money(p["price"])}<small>ex VAT</small></span>'
                  + lock_pill("price-lock-sm", "Log in to see trade prices"))

    order_cell = f"""<div class="qo-order-cell trade-only">
              <div class="qty qo-qty">
                <button type="button" data-qty="-1" aria-label="One fewer case of {esc(p["name"])}">−</button>
                <input type="number" inputmode="numeric" min="0" max="99" value="0" aria-label="Cases of {esc(p["name"])}" data-qo-qty="{p["id"]}">
                <button type="button" data-qty="1" aria-label="One more case of {esc(p["name"])}">+</button>
              </div>
              <button class="btn btn-indigo qo-add-btn" type="button" data-add-row="{p["id"]}">Add<span class="sr-only"> {esc(p["name"])} to order</span></button>
            </div>
            <div class="logged-out-only">{lock_pill("price-lock-sm", "Log in to order")}</div>"""

    return f"""        <tr{row_cls} data-qo-row data-type="{types}">
          <td class="qo-col-prod">
            <div class="qo-prod">
              <a class="qo-thumb{thumb_cls}" href="{p["url"]}" tabindex="-1" aria-hidden="true"><img src="{IMG}{p["img"]}" alt="" loading="lazy"></a>
              <div>{tag}<a class="qo-name" href="{p["url"]}">{esc(p["name"])}</a><span class="qo-sub">{esc(sub)}</span></div>
            </div>
          </td>
          <td class="qo-col-case" data-label="Case">{esc(p.get("case_short", p["case"]))}</td>
          <td data-label="RRP each">{rrp_cell}</td>
          <td data-label="Your price / case">{price_cell}</td>
          <td data-label="Per unit">{unit_cell}</td>
          <td data-label="5+ cases">{tier5_cell}</td>
          <td data-label="Margin"><span class="qo-margin">{margin_cell}</span></td>
          <td class="qo-col-order">{order_cell}</td>
        </tr>"""


def qo_table():
    rows = "\n".join(qo_row(p) for p in ALL_PRODUCTS)
    return f"""      <div class="qo-table-wrap">
        <table class="qo-table" data-qo-table>
          <thead>
            <tr>
              <th scope="col">Product</th>
              <th scope="col">Case</th>
              <th scope="col">RRP each</th>
              <th scope="col">Your price / case</th>
              <th scope="col">Per unit</th>
              <th scope="col">5+ cases</th>
              <th scope="col">Margin</th>
              <th scope="col">Order</th>
            </tr>
          </thead>
          <tbody>
{rows}
          </tbody>
        </table>
      </div>"""


# --------------------------------------------------------------------------
# Product pages (7 trade lines + richer Pharmacy Counter Starter Kit page)
# --------------------------------------------------------------------------
def product_page(p):
    is_kit = p["id"] == "starter-kit"
    tile = f' p-tile-{p["tile"]}' if p.get("tile") else ""
    g0 = p["gallery"][0]
    flag = f'<span class="flag{" flag-red" if p.get("flag_red") else ""}">{esc(p["flag"])}</span>' if p.get("flag") else ""
    thumbs = "\n".join(
        f'            <button type="button" aria-pressed="{"true" if i == 0 else "false"}" aria-label="Show photo {i + 1}: {esc(alt)}" data-src="{IMG}{src}" data-alt="{esc(alt)}" data-cut="{cut}"><img src="{IMG}{src}" alt=""{" class=\"cut\"" if cut else ""} loading="lazy"></button>'
        for i, (src, alt, cut) in enumerate(p["gallery"])
    )

    variants = ""
    if p.get("variants"):
        links = "".join(
            f'<a href="{BY_ID[v]["url"]}"{" aria-current=\"true\"" if v == p["id"] else ""}>{esc(label)}</a>'
            for label, v in p["variants"]
        )
        variants = f'\n          <div class="pd-variants" role="group" aria-label="Flavour">{links}</div>'

    chips = "".join(f"<li>{esc(c)}</li>" for c in p["chips"])

    if is_kit:
        public_stats = (
            f'<div><small>Case contents</small><b>4 display outers + free display</b></div>'
            f'<div><small>Retail value (inc VAT)</small><b>{money(p["case_rrp"])}</b></div>'
            f'<div><small>Retailer margin</small><b>{esc(p["margin_cap"])}</b></div>'
        )
        trade_pricing = f"""          <div class="tp-trade trade-only">
            <div class="tp-main-price"><strong>{money(p["price"])}</strong> <span>ex VAT per kit</span></div>
            <div class="tp-tier5"><b>Save {money(p["saving"])} ex VAT</b> compared with buying the four outers separately ({money(p["std_trade"])} ex VAT).</div>
          </div>"""
        starter_banner = '<p class="starter-hero-note">Includes a free branded counter display unit.</p><span class="tbc">TBC: exact flavours included in the Starter Kit to confirm.</span>'
        display_perk = "Includes a free branded counter display unit"
        buy_btn_label = "Add Starter Kit to order"
        kicker = "Starter offer · Fresh Mint"
    else:
        line_name = LINES[p["line"]]["name"]
        public_stats = (
            f'<div><small>Case size</small><b>{esc(p["case"])}</b></div>'
            f'<div><small>RRP per unit (inc VAT)</small><b>{money(p["rrp"])}</b></div>'
            f'<div><small>Case RRP (inc VAT)</small><b>{money(p["case_rrp"])}</b></div>'
            f'<div><small>Retailer margin</small><b>{esc(p["margin_text"])}</b></div>'
        )
        trade_pricing = f"""          <div class="tp-trade trade-only">
            <div class="tp-main-price"><strong>{money(p["price"])}</strong> <span>ex VAT per case · {money(p["unit_cost"])} per unit</span></div>
            <div class="tp-tier5"><b>5+ cases of {esc(line_name)}:</b> {money(p["price5"])} per case ex VAT ({money(p["unit_cost5"])} per unit).<br><span class="tbc">TBC: 5+ cases discount per product line, to confirm.</span></div>
          </div>"""
        starter_banner = ""
        cat_word = {"caps": "CoolCaps", "strips": "Breath Strips", "spray": "Mouth Spray"}[p["family"]]
        display_perk = f"Counts as your {cat_word} outer towards a free counter display unit"
        if p["line"] == "twist":  # the display unit holds 18s tubes and 40s tins only
            display_perk = "Comes in its own 14-tube display box (not part of the free counter display offer)"
        buy_btn_label = "Add to order"
        kicker = f'{FAMILY_LABEL[p["family"]]} · {p["flavour"]}'

    # Extra rich section for Starter Kit
    extra_band = ""
    if is_kit:
        kit_cards = "\n".join(
            f'        <a class="kit-item" href="{BY_ID[i]["url"]}"><img src="{IMG}{BY_ID[i]["img"]}" alt="{esc(BY_ID[i]["alt"])}" loading="lazy"><b>{esc(BY_ID[i]["short"])}</b><span>{esc(BY_ID[i]["case"])} · RRP {money(BY_ID[i]["case_rrp"])}</span></a>'
            for i in p["contents"]
        )
        breakdown_rows = "\n".join(
            f"""            <tr>
              <th scope="row"><a href="{BY_ID[i]["url"]}">{esc(BY_ID[i]["name"])}</a><br><small>{esc(BY_ID[i]["case"])}</small></th>
              <td>{money(BY_ID[i]["rrp"])}</td>
              <td>{money(BY_ID[i]["case_rrp"])}</td>
              <td><span class="trade-only">{money(BY_ID[i]["price"])} ex VAT</span><span class="logged-out-only">Log in to see</span></td>
            </tr>"""
            for i in p["contents"]
        )
        extra_band = f"""  <section class="kit-contents">
    <div class="wrap">
      <h2 class="display">What's in the Starter Kit</h2>
      <div class="sk-grid">
{kit_cards}
        <div class="sk-bonus"><b>Free counter display</b><span>Branded counter display unit included at £0.00</span></div>
      </div>

      <div class="sk-breakdown">
        <h2 class="display">Value breakdown</h2>
        <div class="table-wrap">
          <table class="allergen-table">
            <thead>
              <tr>
                <th scope="col">Item</th>
                <th scope="col">RRP per unit (inc VAT)</th>
                <th scope="col">Case RRP (inc VAT)</th>
                <th scope="col">Standard trade price</th>
              </tr>
            </thead>
            <tbody>
{breakdown_rows}
              <tr>
                <th scope="row">Branded counter display unit</th>
                <td>Included</td>
                <td>Included</td>
                <td>£0.00</td>
              </tr>
              <tr class="sk-summary-row">
                <th scope="row">Bought separately at standard trade price</th>
                <td></td>
                <td>{money(p["case_rrp"])} inc VAT</td>
                <td><span class="trade-only">{money(p["std_trade"])} ex VAT</span>{lock_pill("price-lock-sm", "Log in to see trade prices")}</td>
              </tr>
              <tr class="sk-save-row">
                <th scope="row">Pharmacy Counter Starter Kit price</th>
                <td>{esc(p["margin_cap"])}</td>
                <td>{money(p["case_rrp"])} inc VAT</td>
                <td><span class="trade-only">{money(p["price"])} ex VAT (save {money(p["saving"])})</span>{lock_pill("price-lock-light price-lock-sm", "Log in to see trade prices")}</td>
              </tr>
            </tbody>
          </table>
        </div>
        <p class="fine">All trade prices are ex VAT. 20% VAT is added at checkout. <span class="tbc">TBC: exact flavours included in the Starter Kit to confirm.</span></p>
      </div>
    </div>
  </section>"""

    body = f"""<main id="top" class="pd">
  <div class="wrap">
    <nav class="crumbs" aria-label="Breadcrumb"><a href="index.html">Home</a><a href="range.html">Range</a><span aria-current="page">{esc(p["name"])}</span></nav>
    <div class="pd-grid">
      <div class="pd-gallery">
        <div class="pd-main p-tile{tile}"><img id="pd-img" class="{"cut" if g0[2] else ""}" src="{IMG}{g0[0]}" alt="{esc(g0[1])}">{flag}</div>
        <div class="pd-thumbs" role="group" aria-label="Product photos">
{thumbs}
        </div>
      </div>
      <div class="pd-info">
        <p class="pd-kicker">{esc(kicker)}</p>
        <h1 class="display">{esc(p["name"])}</h1>
        <p class="pd-pack">{esc(p["case"])}</p>

        <div class="trade-price-box">
          <div class="tp-public">{public_stats}</div>
{trade_pricing}
          <div class="tp-locked logged-out-only">
            <p>Trade prices are shown to approved accounts only.</p>
            <a class="btn btn-indigo btn-sm" href="login.html">Log in to see trade prices</a>
            <a class="btn btn-cyan btn-sm" href="apply.html">Apply for an account</a>
          </div>
        </div>
        {starter_banner}{variants}
        <p class="pd-lead">{esc(p["lead"])}</p>
        <ul class="pd-chips">{chips}</ul>

        <div class="pd-buy trade-only">
          <div class="qty">
            <button type="button" data-qty="-1" aria-label="One fewer case">−</button>
            <input id="qty" type="number" inputmode="numeric" min="1" max="99" value="1" aria-label="Quantity in cases">
            <button type="button" data-qty="1" aria-label="One more case">+</button>
          </div>
          <button class="btn btn-cyan pd-add" type="button" data-add="{p["id"]}" data-qty-from="#qty">{buy_btn_label}</button>
        </div>

        <ul class="pd-perks">
          <li>Minimum order £50.00 ex VAT</li>
          <li>Free UK next-day delivery on orders £75.00+ ex VAT (£5.95 under £75)</li>
          <li>{esc(display_perk)}</li>
        </ul>

        <div class="acc">
          <details open><summary>What's in the case</summary><p>{esc(p["in_case"])}</p></details>
          <details><summary>Selling tips</summary><p>{esc(p["tips"])}</p></details>
          <details><summary>Ingredients and allergens</summary>{p["allergy"]}</details>
          <details><summary>Delivery</summary><p>Orders from £50.00 to £74.99 ex VAT are £5.95 ex VAT by tracked DPD or Royal Mail. Orders £75.00+ ex VAT receive free UK next-day delivery. UK addresses only, dispatched from Huntingdon. 20% VAT applies to goods and delivery. <a href="help.html#delivery">Full delivery details</a>.</p></details>
        </div>
      </div>
    </div>
  </div>

{extra_band}

  <section class="related">
    <div class="wrap">
      <h2 class="display">Also in the trade range</h2>
{trade_shelf(p["related"])}
    </div>
  </section>

{TRADE_CTA_BAND}
</main>"""

    title = f'{p["name"]} | PaperMints Trade | Fresh Breath Direct'
    desc = f'{p["name"]} ({p["case"]}). Retail value {money(p["case_rrp"])} inc VAT, {p["margin_text"]}. Wholesale from Fresh Breath Direct Ltd.'
    active_nav = "starter" if is_kit else "range"
    return page(title, desc, active_nav, body)


def page(title, desc, active, body):
    return "\n".join([head(title, desc), "<body>", "", SPRITE, "", header(active), "", body, "", FOOTER])


def fill(fragment):
    fragment = re.sub(r"<!--trade-shelf:([\w,-]+)-->", lambda m: trade_shelf(m.group(1).split(",")), fragment)
    return (
        fragment.replace("<!--trade-shelf-->", trade_shelf())
        .replace("<!--starter-band-->", starter_band())
        .replace("<!--qo-table-->", qo_table())
        .replace("<!--trade-cta-->", TRADE_CTA_BAND)
    )


def fragment_page(name):
    raw = open(os.path.join(SRC, "pages", name), encoding="utf-8").read()
    meta_line, body = raw.split("\n", 1)
    meta = json.loads(meta_line[4:-3])  # <!--{json}-->
    main_class = f' class="{meta["main"]}"' if meta.get("main") else ""
    body = f'<main id="top"{main_class}>\n{fill(body).rstrip()}\n</main>'
    return page(meta["title"], meta["description"], meta.get("nav", ""), body)


def catalog_js():
    products_out = {}
    for p in ALL_PRODUCTS:
        products_out[p["id"]] = {
            "id": p["id"],
            "name": p["name"],
            "shortName": p["short"],
            "caseText": p["case"],
            "units": p["units"],
            "rrp": p["rrp"],
            "caseRrp": p["case_rrp"],
            "price": p["price"],
            "price5": p["price5"],
            "line": p["line"],
            "family": p["family"],
            "img": IMG + p["img"],
            "url": p["url"],
            "tile": p.get("tile", ""),
        }
    payload = {
        "products": products_out,
        "lines": LINES,
        "rules": {
            "mov": 50.00,
            "freeDelivery": 75.00,
            "deliveryCost": 5.95,
            "vatRate": 0.20,
            "tierQty": 5,
        },
    }
    return (
        "/* Built by _src/build.py from the trade product data. Do not edit by hand. */\n"
        "window.FBD_TRADE = " + json.dumps(payload, indent=1, ensure_ascii=False) + ";\n"
    )


def main():
    written = []

    def write(name, text):
        with open(os.path.join(OUT, name), "w", encoding="utf-8", newline="\n") as f:
            f.write(text)
        written.append(name)

    pages_dir = os.path.join(SRC, "pages")
    for name in sorted(os.listdir(pages_dir)):
        if name.endswith(".html"):
            write(name, fragment_page(name))

    for p in ALL_PRODUCTS:
        write(p["url"], product_page(p))

    write("catalog.js", catalog_js())

    css_parts = [
        open(os.path.join(B2C_SRC, n), encoding="utf-8").read()
        for n in ("base.css", "site.css", "pages.css")
    ]
    css_parts.append(open(os.path.join(SRC, "trade.css"), encoding="utf-8").read())
    css = "\n".join(css_parts)
    write(
        "style.css",
        "/* Built by _src/build.py from consumer base.css + site.css + pages.css + trade.css. Do not edit by hand. */\n"
        + css,
    )
    print("wrote", len(written), "files:", ", ".join(written))


if __name__ == "__main__":
    main()
