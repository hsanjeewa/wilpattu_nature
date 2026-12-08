# Canonical URL strategy

**Status**: accepted (2026-12-08)

The site served identical content at six URL variants (`http`/`https` × `www`/apex, plus `/index.php` and `/index.php?page=home`), with no canonical tags and a soft-404 that rendered the home page — splitting link equity and inviting duplicate-content penalties. We decided on a single canonical origin, `https://www.wilpattunature.lk/`, with clean slugs (`/gallery`, home at `/`) internally rewritten to the existing `index.php?page=` router; every legacy variant 301-redirects to its canonical equivalent, unknown pages get a real 404 page, and every page emits a `<link rel="canonical">`.

## Considered Options

- **Keep query-string URLs** (`index.php?page=gallery`) — rejected: weaker for click-through and keyword relevance, and it caps the planned per-package landing pages.
- **Apex as canonical** (`wilpattunature.lk`) — rejected: all branding, WhatsApp links, and current usage are on `www`.

## Consequences

- All internal link generation (`getNavigation()`, `getFooterLinks()`, templates) must emit slug URLs, never `?page=` forms.
- Legacy `?page=` 301 redirects must be kept indefinitely — old links and any existing indexing depend on them.
- The `/safaris/<slug>` namespace is reserved for future per-package landing pages; don't reuse it for anything else.
- Once search engines index the canonical URLs, reversing this is costly (external links and indexing reset) — treat the canonical origin as permanent.
