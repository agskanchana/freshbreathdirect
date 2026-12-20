"""Verifies the built Fresh Breath Direct Trade (B2B) static mockup.

    python mockups/b2b-trade/_src/check.py

Checks:
- All expected pages and assets exist
- Every local link, anchor target, stylesheet, script, image and gallery data-src resolves
- Every image path referenced in catalog.js and trade.js exists
- No em dashes anywhere in built HTML
- No exclamation marks in headings (h1-h6)
- No dead href="#" links without data-soon / data-logout
- No unexpanded template markers
- Every form control has an accessible label
- Computed numbers in catalog.js and Starter Kit match the brief
"""
import json
import os
import re
from html.parser import HTMLParser

SRC = os.path.dirname(os.path.abspath(__file__))
ROOT = os.path.dirname(SRC)

EXPECTED_HTML = [
    "index.html",
    "range.html",
    "basket.html",
    "apply.html",
    "login.html",
    "help.html",
    "product-strips-mint.html",
    "product-strips-straw.html",
    "product-tubes-mint.html",
    "product-tubes-straw.html",
    "product-tin.html",
    "product-twist.html",
    "product-spray.html",
    "product-starter-kit.html",
]
EXPECTED_ASSETS = ["style.css", "catalog.js", "trade.js"]


class PageInspector(HTMLParser):
    def __init__(self):
        super().__init__()
        self.ids = set()
        self.links = []       # (href, attrs_dict)
        self.resources = []   # (tag, attr, value)
        self.headings = []    # (tag, text)
        self._cur_h = None
        self._h_buf = []
        self.labels_for = set()
        self.controls = []    # (tag, id, aria_label)

    def handle_starttag(self, tag, attrs):
        ad = dict(attrs)
        if "id" in ad and ad["id"]:
            self.ids.add(ad["id"])
        if tag == "a" and "href" in ad:
            self.links.append((ad["href"], ad))
        if tag == "img" and ad.get("src"):
            self.resources.append((tag, "src", ad["src"]))
        if tag == "script" and ad.get("src"):
            self.resources.append((tag, "src", ad["src"]))
        if tag == "link" and ad.get("href"):
            self.resources.append((tag, "href", ad["href"]))
        if ad.get("data-src"):
            self.resources.append((tag, "data-src", ad["data-src"]))
        if tag in ("h1", "h2", "h3", "h4", "h5", "h6"):
            self._cur_h = tag
            self._h_buf = []
        if tag == "label" and ad.get("for"):
            self.labels_for.add(ad["for"])
        if tag in ("input", "select", "textarea"):
            if ad.get("type") not in ("hidden", "submit", "button"):
                self.controls.append((tag, ad.get("id", ""), ad.get("aria-label", "")))

    def handle_data(self, data):
        if self._cur_h:
            self._h_buf.append(data)

    def handle_endtag(self, tag):
        if self._cur_h == tag:
            self.headings.append((tag, "".join(self._h_buf).strip()))
            self._cur_h = None
            self._h_buf = []


def is_external(url):
    return url.startswith(("http://", "https://", "mailto:", "tel:", "javascript:"))


def main():
    errors = []

    # 1. Expected files exist
    for f in EXPECTED_HTML + EXPECTED_ASSETS:
        p = os.path.join(ROOT, f)
        if not os.path.isfile(p):
            errors.append(f"MISSING FILE: {f}")

    # 2. Parse all built HTML pages
    parsed = {}
    for name in EXPECTED_HTML:
        path = os.path.join(ROOT, name)
        if not os.path.isfile(path):
            continue
        raw = open(path, encoding="utf-8").read()

        if "\u2014" in raw:
            errors.append(f"EM DASH FOUND in {name}")
        for marker in ("<!--trade-shelf", "<!--starter-band", "<!--qo-table", "<!--trade-cta"):
            if marker in raw:
                errors.append(f"UNEXPANDED MARKER {marker} in {name}")

        ins = PageInspector()
        ins.feed(raw)
        parsed[name] = ins

        # Check headings for exclamation marks
        for tag, text in ins.headings:
            if "!" in text:
                errors.append(f"EXCLAMATION IN HEADING ({name} <{tag}>): {text}")

        # Check local resources (img, script, link, data-src)
        for tag, attr, val in ins.resources:
            if is_external(val):
                continue
            target = os.path.normpath(os.path.join(ROOT, val.split("?", 1)[0].split("#", 1)[0]))
            if not os.path.isfile(target):
                errors.append(f"BROKEN RESOURCE in {name} <{tag} {attr}=\"{val}\"> -> {target}")

        # Check accessible form labels
        for tag, cid, alabel in ins.controls:
            if not alabel and (not cid or cid not in ins.labels_for):
                errors.append(f"UNLABELED CONTROL in {name}: <{tag} id=\"{cid}\">")

    # 3. Check all links & anchor targets across HTML pages
    for name, ins in parsed.items():
        for href, ad in ins.links:
            if is_external(href):
                continue
            if href == "#":
                if "data-soon" not in ad and "data-logout" not in ad:
                    errors.append(f"DEAD '#' LINK in {name} without data-soon")
                continue
            if href.startswith("#"):
                anchor = href[1:]
                if anchor not in ins.ids:
                    errors.append(f"MISSING LOCAL ANCHOR in {name}: {href}")
                continue
            file_part, _, anchor = href.partition("#")
            file_part = file_part.split("?", 1)[0]
            target = os.path.normpath(os.path.join(ROOT, file_part))
            if not os.path.isfile(target):
                errors.append(f"BROKEN LINK in {name}: href=\"{href}\" -> {target}")
            elif anchor:
                # If linking to another page inside mockups/b2b-trade/, verify anchor exists
                rel = os.path.relpath(target, ROOT)
                if rel in parsed and anchor not in parsed[rel].ids:
                    errors.append(f"BROKEN ANCHOR in {name}: href=\"{href}\" (#{anchor} not in {rel})")

    # 4. Check JS files for broken image references and valid catalog JSON
    cat_raw = open(os.path.join(ROOT, "catalog.js"), encoding="utf-8").read()
    m = re.search(r"window\.FBD_TRADE\s*=\s*(\{.*\});", cat_raw, re.S)
    if not m:
        errors.append("catalog.js missing window.FBD_TRADE = {...};")
    else:
        data = json.loads(m.group(1))
        prods = data.get("products", {})
        if len(prods) != 8:
            errors.append(f"Expected 8 products in catalog.js, got {len(prods)}")
        for pid, p in prods.items():
            img_path = os.path.normpath(os.path.join(ROOT, p["img"]))
            if not os.path.isfile(img_path):
                errors.append(f"BROKEN IMAGE in catalog.js ({pid}): {p['img']}")
            url_path = os.path.normpath(os.path.join(ROOT, p["url"]))
            if not os.path.isfile(url_path):
                errors.append(f"BROKEN URL in catalog.js ({pid}): {p['url']}")
        # Verify Starter Kit retail value = sum of its outers' case RRPs
        # (tubes 72.00 + strips 54.00 + twist 96.46 + spray 47.88 = 270.34 since Gareth added the spray)
        sk = prods.get("starter-kit")
        if sk and abs(sk["caseRrp"] - 270.34) > 0.001:
            errors.append(f"Starter Kit caseRrp expected 270.34, got {sk['caseRrp']}")

    trade_js = open(os.path.join(ROOT, "trade.js"), encoding="utf-8").read()
    for img_ref in re.findall(r"\.\./shared/img/[^\s\"']+", trade_js):
        target = os.path.normpath(os.path.join(ROOT, img_ref))
        if not os.path.isfile(target):
            errors.append(f"BROKEN IMAGE in trade.js: {img_ref}")

    # 5. Check style.css non-empty and has both consumer + trade rules
    css_raw = open(os.path.join(ROOT, "style.css"), encoding="utf-8").read()
    for needle in ("--indigo:", ".p-tile", ".allergen-table", "html:not(.is-approved) .trade-only", ".qo-table"):
        if needle not in css_raw:
            errors.append(f"style.css missing expected rule: {needle}")

    if errors:
        print(f"FAILED with {len(errors)} error(s):")
        for e in errors:
            print(" -", e)
        raise SystemExit(1)
    else:
        print(f"OK: {len(EXPECTED_HTML)} HTML pages, {len(EXPECTED_ASSETS)} assets checked. 0 broken links, 0 broken images, 0 rule violations.")


if __name__ == "__main__":
    main()
