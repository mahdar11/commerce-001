---
name: "Velvet Muse"
description: "Editorial modest-fashion design system with one clean sans-serif family, navy-tinted light surfaces, and fluid micro-interactions for Velvet Muse."
---

## Overview

**Velvet Muse** is an Indonesian modest-fashion and daily-wear boutique offering gamis, kerudung, stelan wanita, mukena, and rayon loungewear. The interface balances editorial poise with effortless everyday shopping—replacing rigid, marketplace-style boxes with breathing room, full-bleed photography, and gentle tactile motion.

- **Target Audience:** Modern Indonesian women shopping for comfortable, modest clothing across daily wear, worship, and travel.
- **Design Style:** **Editorial Boutique Minimalism** — generous whitespace, clean sans-serif typography, tonal navy surface layering, and fluid hover/scroll micro-interactions so the storefront feels alive rather than static.

## Colors

The palette anchors on Velvet Muse's signature **Velvet Navy** (`#133465` / `#001F47`) to preserve brand recognition across headers, primary CTAs, and the footer, and every background tint is derived from that navy. Surfaces use a light navy tint (`#F5F8FE`) with crisp white product cards (`#FFFFFF`) for natural depth. Do not use cream or warm yellow backgrounds. **Warm Bronze** (`#C38251`) is kept only for thin marker lines (link underline, active category).

- **Primary:** Deep Velvet Navy for primary actions, brand identity, and anchor surfaces.
- **Secondary:** Muted Slate Navy for supporting chips, secondary buttons, and metadata.
- **Tints:** `primary-soft` (`#E6EEFC`) for section backgrounds; `primary-tint` (`#D7E2FF`) with navy text for icon boxes, discount and reseller labels.
- **Accent:** Warm Bronze for thin marker lines only, never for text (3.2:1 on white) or backgrounds.
- **Success:** Deep Emerald (`#1E6B52`) for ready-stock indicators, Xendit payment trust badges, and JNE shipping status.

```yaml
colors:
  accent: "#C38251"
  primary-soft: "#E6EEFC"
  primary-tint: "#D7E2FF"
  success: "#1E6B52"
  success-soft: "#E6F4EF"
  light:
    primary: "#001F47"
    on-primary: "#FFFFFF"
    primary-container: "#133465"
    on-primary-container: "#D7E2FF"
    secondary: "#545E74"
    on-secondary: "#FFFFFF"
    secondary-container: "#D8E2FD"
    on-secondary-container: "#111B2E"
    error: "#BA1A1A"
    on-error: "#FFFFFF"
    error-container: "#FFDAD6"
    on-error-container: "#93000A"
    background: "#F5F8FE"
    on-background: "#1A1B1F"
    surface: "#F5F8FE"
    surface-dim: "#DAD9DE"
    surface-bright: "#F5F8FE"
    surface-container-lowest: "#FFFFFF"
    surface-container-low: "#EDF2FC"
    surface-container: "#E4EAF5"
    surface-container-high: "#E9E7EC"
    surface-container-highest: "#E3E2E7"
    on-surface: "#1A1B1F"
    surface-variant: "#E0E2ED"
    on-surface-variant: "#43474F"
    outline: "#747780"
    outline-variant: "#C4C6D0"
    inverse-surface: "#2F3034"
    inverse-on-surface: "#F1F0F5"
    inverse-primary: "#ACC7FF"
    shadow: "#000000"
    scrim: "#000000"
  # Dark mode is not built yet.
  dark:
    primary: "#ACC7FF"
    on-primary: "#0C2F60"
    primary-container: "#133465"
    on-primary-container: "#D7E2FF"
    secondary: "#BCC6E0"
    on-secondary: "#263044"
    secondary-container: "#3D475C"
    on-secondary-container: "#D8E2FD"
    tertiary: "#FFB783"
    on-tertiary: "#4F2500"
    tertiary-container: "#562900"
    on-tertiary-container: "#FFDCC5"
    error: "#FFB4AB"
    on-error: "#690005"
    error-container: "#93000A"
    on-error-container: "#FFDAD6"
    background: "#121317"
    on-background: "#E3E2E7"
    surface: "#121317"
    surface-dim: "#121317"
    surface-bright: "#38393D"
    surface-container-lowest: "#0D0E11"
    surface-container-low: "#1A1B1F"
    surface-container: "#1E1F23"
    surface-container-high: "#292A2E"
    surface-container-highest: "#343538"
    on-surface: "#E3E2E7"
    surface-variant: "#43474F"
    on-surface-variant: "#C4C6D0"
    outline: "#8E909A"
    outline-variant: "#43474F"
    inverse-surface: "#E3E2E7"
    inverse-on-surface: "#2F3034"
    inverse-primary: "#425E92"
    shadow: "#000000"
    scrim: "#000000"
```

## Typography

The storefront uses a single family, **Plus Jakarta Sans** (variable, self-hosted), for headings, body, navigation, and prices. Hierarchy comes from size, weight (`400` text, `500` labels, `600` headings, prices, and buttons), and navy colour.

- Prices use tabular figures (`font-variant-numeric: tabular-nums`) so digits align across grids.
- Body copy adds `word-spacing: 0.06em`; the default word gap looks tight at small sizes.

Display and headline levels define a `-mobile` counterpart so titles scale gracefully on `390px` viewports.

```yaml
typography:
  display:
    fontFamily: "Plus Jakarta Sans"
    fontSize: 44px
    fontWeight: 600
    lineHeight: 50px
    letterSpacing: -0.75px
  display-mobile:
    fontFamily: "Plus Jakarta Sans"
    fontSize: 32px
    fontWeight: 600
    lineHeight: 38px
    letterSpacing: -0.4px
  headline:
    fontFamily: "Plus Jakarta Sans"
    fontSize: 30px
    fontWeight: 600
    lineHeight: 36px
    letterSpacing: -0.4px
  headline-mobile:
    fontFamily: "Plus Jakarta Sans"
    fontSize: 22px
    fontWeight: 600
    lineHeight: 28px
    letterSpacing: -0.2px
  title:
    fontFamily: "Plus Jakarta Sans"
    fontSize: 16px
    fontWeight: 400
    lineHeight: 24px
    letterSpacing: 0px
  body:
    fontFamily: "Plus Jakarta Sans"
    fontSize: 14px
    fontWeight: 400
    lineHeight: 20px
    letterSpacing: 0px
  label:
    fontFamily: "Plus Jakarta Sans"
    fontSize: 12px
    fontWeight: 500
    lineHeight: 16px
    letterSpacing: 0px
  price:
    fontFamily: "Plus Jakarta Sans"
    fontSize: 14px
    fontWeight: 600
    lineHeight: 20px
    letterSpacing: 0px
```

## Layout & Spacing

The storefront uses a **12-column responsive grid** capped at `1280px` on desktop with `24px` page margins on desktop/tablet and `16px` on mobile. All spacing follows an **8px base rhythm** (with a `4px` half-step for micro-alignments such as swatch dots and icon-to-label gaps).

- Keep **internal component padding** (`gutter-sm`, `gutter-md`) distinct from **section rhythm** (`section`, `section-lg`) so cards and headers breathe naturally.
- Avoid orphan grid items (e.g., 5 items in a 4-column row); use horizontal scrollable carousels on mobile or balanced 3/4/5-column bento/editorial grids on desktop.

```yaml
spacing:
  gutter-xs: 4px
  gutter-sm: 8px
  gutter-md: 16px
  gutter-lg: 24px
  gutter-xl: 32px
  section: 48px
  section-lg: 72px
  page-margin: 24px
```

## Elevation & Depth

Hierarchy relies on **tonal surface layering** (`surface` `#F5F8FE` beneath `surface-container-lowest` `#FFFFFF` cards) paired with **soft ambient shadows** tinted toward Velvet Navy (`rgba(19, 52, 101, 0.06)` at rest, lifting to `rgba(19, 52, 101, 0.12)` on hover). Avoid heavy `1px` gray borders around every card and category box—use subtle hairline `outline-variant` borders only on inputs, swatches, and active states.

## Shapes

Shapes are **soft, tailored, and approachable**—never sharp or rigid. Product cards and hero banners use generous `lg` (`20px`) corners, interactive buttons and category pills use `full` (`9999px`) or `md` (`14px`) radii, and color swatches are circular (`full`) with an offset ring on selection.

```yaml
rounded:
  sm: 6px
  DEFAULT: 10px
  md: 14px
  lg: 20px
  xl: 28px
  full: 9999px
```

## Motion & Micro-interaction

Motion is what transforms a static catalog into a **dynamic, living boutique**:

- **Interactive feedback (`state-change`):** Buttons, category pills, and swatches respond within `150ms` using `transform` (`scale(0.98)` on press, subtle lift on hover) and color transitions.
- **Product card vitality (`card-hover`):** Product photography scales smoothly (`scale(1.04)`) inside `overflow-hidden` frames over `350ms` while quick-action buttons fade in, giving tactile depth without shifting layout.
- **Surface entrances (`surface-enter` / `surface-exit`):** Drawers, quick-view sheets, and filter panels decelerate smoothly on entry (`280ms`) and exit briskly (`180ms`).
- **Restraint:** Animate only `transform` and `opacity` (never layout properties), and respect `prefers-reduced-motion`.

```yaml
motion:
  state-change:
    duration: 150ms
    delay: 0ms
    timingFunction: cubic-bezier(0.2, 0, 0, 1)
  card-hover:
    duration: 350ms
    delay: 0ms
    timingFunction: cubic-bezier(0.22, 1, 0.36, 1)
  surface-enter:
    duration: 280ms
    delay: 0ms
    timingFunction: cubic-bezier(0.2, 0, 0, 1)
  surface-exit:
    duration: 180ms
    delay: 0ms
    timingFunction: cubic-bezier(0.3, 0, 1, 1)
```

## Voice & Content Strategy

- **Tone of Voice:** Warm, poised, and helpful in natural Indonesian (*"Adem, lembut, dan nyaman dipakai seharian"*), avoiding stiff marketplace jargon or excessive all-caps exclamation.
- **Capitalisation:** Sentence case for section headings (*"Produk terbaru"*, *"Metode pembayaran"*), navigation items, and buttons; reserve uppercase tracking only for tiny eyebrow labels (`label`).
- **Button & Action Labels:** Outcome-driven verb phrases (*"Belanja sekarang"*, *"Tambah ke keranjang"*, *"Lihat semua"*) rather than generic *"Klik di sini"* or *"Submit"*.
- **Prices & Trust Copy:** Format Indonesian Rupiah consistently (`Rp 120.000`) with tabular figures, and surface payment/shipping reassurance (*"Pembayaran aman via Xendit"*, *"Dikirim JNE, resi otomatis"*) concisely near checkout and product actions.

## Home page categories

Category tiles are full photos with the name in white over a navy gradient. The photo is the first photo of the newest product on sale in that category or its subcategories; a category without photos shows its initial on navy.

- Five or seven categories: one large tile (the first category) beside two rows of landscape tiles.
- Other counts: equal landscape tiles in columns that never leave a single tile alone in the last row.
- Below `1024px`: one horizontally scrollable row.

## Components

Component implementations live as individual HTML sticker sheet files in
`components/`. Each file contains the canonical, styled HTML components with
`<!-- COMPONENT: name -->` comment markers. Read each file before use.

In the storefront code these are: `.btn-primary`, `.btn-secondary`, `.btn-danger`, and `.store-card` in `resources/css/app.css`; `SelectInput`, `BackLink`, and `Breadcrumb` in `resources/js/components/store/`; and `AuthLayout` (navy gradient with shopping icons) for sign-in pages. Icons always come from Lucide, except third-party brand logos.

- **Button** → `@components/button.html` — `button-primary`, `button-icon`, `button-with-icon`
- **Card** → `@components/card.html` — `card-elevated`, `card-action`, `card-interactive`, `card-interactive-2`
- **Chip** → `@components/chip.html` — `chip-action`, `chip-input`, `chip-with-icon`
- **Input Field** → `@components/input-field.html` — `input-field-text`, `input-field-icon`
- **Typography** → `@components/typography.html` — `typography-display`, `typography-body`, `typography-label`
