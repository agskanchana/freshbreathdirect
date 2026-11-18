# Fresh Breath Direct: website design

## Final B2C design: `b2c-r2-instant-fresh-buddy/`

Gareth approved this direction on 18 Nov 2026: mockup 1's PaperMints look, which PaperMints want every distributor to share, with Buddy from mockup 2 for his own brand. `index.html` in this folder now redirects here. The round-1 folders are kept for reference but nothing links to them.

### Pages

| Page | File |
|---|---|
| Home (hero, shelf, quiz, how it works, strips, moments, vs gum, reviews, social, trade, Fresh Club) | `index.html` |
| Shop with category filter (`?cat=caps`, `strips`, `spray`) | `shop.html` |
| Product pages (gallery, flavour switch, quantity, tips, details, related) | `product-*.html` (8) |
| Basket (quantities, remove, 10% code, summary) | `basket.html` |
| About | `about.html` |
| Help: delivery, returns, ingredients and allergens, FAQs, contact | `help.html` |

### Editing

Pages are built from `_src/`. Never edit the built HTML, `catalog.js` or `style.css` by hand.

```
python b2c-r2-instant-fresh-buddy/_src/build.py
```

- `_src/build.py` holds the product data (names, prices, images, copy, allergens), the header, footer and Fresh Club partials, and the product-page template.
- `_src/pages/*.html` are page bodies. The first line is JSON metadata. Markers: `<!--shelf-->`, `<!--shelf:id,id-->`, `<!--how-->`, `<!--club-->`.
- `_src/base.css` (the original mockup 1 styles), `site.css` (Buddy and round-2 additions) and `pages.css` (inner pages) are joined into `style.css`.
- `site.js` handles the basket (saved in localStorage), toasts, filters, gallery, quantity, the quiz and the demo forms.
- GitHub Pages skips folders starting with `_`, so `_src/` is not published.

Demo behaviour: the Fresh Club form gives the placeholder code `FRESH10`, which takes 10% off in the basket. Checkout, accounts, legal pages, social and marketplace links show a "goes live with the full site" toast.

### Confirmed by Gareth (18 Nov 2026)

- Company no. 05224882 (Waistaway Ltd renamed to Fresh Breath Direct Ltd).
- RRPs: Strips mint and strawberry £2.25, CoolCaps Twist £6.99.
- Keep the 10% first-order offer.
- Buddy's Fresh Kit: he likes it. The bundle isn't decided yet, so the design shows one of each product (7 packs) at the RRP total, £24.46.
- Social channels come later. The social section stays, with no handle shown.

### Still to confirm

- Other prices: CoolCaps Mint and Strawberry tubes £2.25, Tin £4.48, Mouth Spray £3.99.
- The "7,700+ sold on eBay UK, 100% positive" figure.
- Real reviews to replace the three labelled samples.
- Delivery prices and returns wording (the help page uses neutral copy and a 14-day returns window for unopened packs).
- VAT number GB 453 1000 49 (from his earlier documents).
- The about page story is a draft for Gareth to rewrite in his own words.

Facts follow PaperMints' official ingredient pages: 0.48 kcal per pearl, halal bovine gelatin, soy and aspartame (CoolCaps), milk (strips). The GC/FPD result is an in-vitro test against a water control, not a clinical trial.

## Assets

- Picflow: PaperMints' library at papermints.picflow.com/Marketing. Downloads live in `../picflow/` (git-ignored, licensed material). Web copies used by the pages are in `shared/img/picflow/`. Picflow ads showing the Arabic-market pack are excluded. `kit-all.webp` is composed from the seven pack cut-outs.
- `shared/img/brand/`: Mint Buddy logo (#21), transparent, white-text version and icon.
- `shared/img/web/`: web-sized WebP of the Codex art (Buddy poses, pearls, illustrations).
- `shared/img/gen/`: full-size Codex originals (not published) and `codex-prompts.md`.
- `shared/img/products/`, `shared/img/lifestyle/`: images from papermints.eu.

## Round 1 (reference only)

`b2c-1-instant-fresh/`, `b2c-2-mint-buddy/`, `b2c-3-fresh-science/`, `b2c-4-after-dark/` with `shared/mockup.css` and `shared/mockup.js`. The final design no longer loads any of these files.
