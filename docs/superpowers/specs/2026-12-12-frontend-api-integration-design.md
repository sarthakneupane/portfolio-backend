# Frontend ↔ Backend Integration — Design Spec

Date: 2026-12-12
Status: Design approved in brainstorming, awaiting written-spec review

## 1. Goal

Make every piece of content on the Next.js site (`frontend/`) editable from the Laravel admin panel
(`backend/`, `/admin`) and stored in the database, with edits visible on the live site immediately.

This is the follow-up named in section 11 of `2026-11-05-portfolio-backend-design.md`, extended with
editable page copy.

Decisions made in brainstorming:

| Topic | Decision |
| --- | --- |
| Scope | All API data **plus** hardcoded page copy (hero, about, philosophy, contact, section headings, per-page SEO text). Micro-labels such as arrow link text stay in code unless listed in section 3. |
| Freshness | Instant: Laravel pings a secured Next route after each admin save; a 5-minute timer is the safety net. |
| Copy storage | `copy.*` keys in the existing `site_settings` table (no new tables). |
| Frontend data layer | One tagged fetch layer in `lib/api.ts`; server components pass data down as props. |
| Fallback | `frontend/data/*.ts` stays as offline/missing-field fallback. |

Out of scope: new admin screens beyond one "Page content" form, multi-language, preview/draft mode for
copy, changing the public API's existing shapes.

## 2. Current state

- Backend: admin (Blade + antd islands), media library, `/api/v1/{site,projects,travel,notes}` all exist.
  `GET /site` already returns site, navLinks, marqueeItems, collabAreas, education, timeline, skillGroups,
  services, creativeItems, travelFilters, travelPhotos.
- Frontend: `lib/api.ts` fetches only projects/travel/notes and only when `NEXT_PUBLIC_API_BASE_URL` is set.
  Components import `@/data/*` directly (`About`, `Contact`, `Navbar`, `Footer`, `Services`, `TechStack`,
  `Experience`, `Marquee`, `CreativeWork`, `TravelGrid`, `TravelJournal`, `SocialLinks`, `app/layout`,
  `app/page`, `sitemap`, `robots`, article routes). Page copy is inline JSX.
- `next.config.ts` has `cacheComponents: true`. No `images.remotePatterns`. Neither project is a git repo.

## 3. Page copy (backend)

### Storage and API

- New keys in `site_settings`, prefix `copy.`, values are strings (paragraph lists are JSON arrays of strings).
- `GET /api/v1/site` gains a `copy` object: nested by section, camelCase keys, e.g.
  `copy.hero.eyebrow`. Missing or empty keys are **omitted** (consistent with the existing optional-field
  rule) so the frontend falls back to its local default.
- Seeder writes the current hardcoded strings as the initial values (idempotent, like the existing seeders).

### Key registry

Defined once in a backend class (`App\Support\PageCopy`): key, label, input type (`text` / `textarea` /
`paragraphs`), section, max length. The admin form, validation, API output and seeder all read this
registry, so adding a key is a one-line change.

Initial registry (from the current frontend):

| Section | Keys |
| --- | --- |
| `hero` | `eyebrow`, `intro`, `locationLine`, `primaryCta`, `secondaryCta` |
| `nav` | `cta` |
| `aboutIntro` | `label`, `headline`, `headlineAccent`, `paragraphs` (list), `linkLabel` |
| `aboutFull` | `lead`, `paragraphs` (list), `cvLabel` |
| `services`, `projects`, `creative`, `skills`, `experience`, `notes` | `label`, `title` (`notes` also `footnote`, default empty) |
| `travelTeaser` | `label`, `title`, `body`, `featuredLabel`, `allLink` |
| `travelGallery` | `label`, `title`, `note` (default empty) |
| `philosophy` | `label`, `headline`, `headlineAccent`, `body`, `aside` |
| `contact` | `heading`, `body` |
| `footer` | `tagline`, `copyright` |
| `aboutPage`, `workPage`, `travelPage`, `notesPage` | `label`, `title`, `metaTitle`, `metaDescription` (`travelPage` also `body`) |
| `contactPage` | `metaTitle`, `metaDescription` |

The two developer-facing notes in the current code ("Add real writing in data/notes.ts", "Placeholders until
original photographs are added…") default to empty so they no longer ship on the public site; they stay
editable.

The hero name lines ("Sarthak" / "Neupane"), the footer brand and the logo aria-label are derived from
`site.name` (first word / remaining words), not stored separately. The featured-story heading uses the story
title instead of the hardcoded "LANGTANG VALLEY".

Completeness rule: every user-visible string in `frontend/app` and `frontend/components` that is not
already derived from API/`data` content must either be in the registry or be an intentional UI label
(aria-labels, arrow link text not listed above, "DRAFT" tag). The first implementation task is a grep
inventory of those files to confirm the registry is complete (e.g. remaining strings in `AboutFull`,
`TravelJournal`, `Notes`, `Footer`); any gap found is added to the registry, not left hardcoded.

### Admin UI

- New sidebar item **Page content** at `/admin/page-content`: one Blade form, fields grouped by section
  (collapsible), generated from the registry. `paragraphs` fields are one textarea with paragraphs separated by a blank line.
- Saving validates against the registry (string, max length, known keys only) and writes `site_settings`.
- Each section shows the default (seeded) text as placeholder so clearing a field restores the frontend
  fallback.

## 4. Instant refresh

### Laravel side

- `App\Services\FrontendRevalidator`: `revalidate(string ...$tags)` sends
  `POST {FRONTEND_URL}/api/revalidate` with header `x-revalidate-secret: {REVALIDATE_SECRET}` and JSON
  `{ "tags": [...] }`, short timeout (3 s).
- Model `saved`/`deleted` events (projects, creative items, skills/groups, services, timeline, nav/social links,
  travel categories/photos, media, site settings, articles) call `FrontendRevalidator::queue(...$tags)`. Tags are
  de-duplicated per request and sent in **one** POST when the application terminates, i.e. after the response and after
  every DB transaction. Failures are logged, never thrown, so a Next outage cannot block saving in the admin.
  The reorder endpoint (raw query updates, no model events) queues its resource's tags explicitly.
- Tag map: site-level models → `site`; projects → `projects`; articles → `articles`; media changes →
  `site`, `projects`, `articles`; reorders → the reordered resource's tag.
- New `.env` keys: `REVALIDATE_SECRET`, reuses `FRONTEND_URL`. Blank secret disables pinging (local dev).

### Next side

- `app/api/revalidate/route.ts` (POST): compares the header to `REVALIDATE_SECRET` with a constant-time
  check; rejects with 401 on mismatch/missing; validates `tags` against an allow-list (`site`, `projects`,
  `articles`); calls `revalidateTag(tag, { expire: 0 })` for each (the documented form for invalidation
  coming from outside a Server Action: stale content is never served after an edit). Verified against
  `node_modules/next/dist/docs/01-app/03-api-reference/04-functions/revalidateTag.md`.
- Cache model: this project has `cacheComponents: true`, where data fetching is dynamic unless cached. API
  getters are therefore `'use cache'` functions that call `cacheTag(...)` and
  `cacheLife({ revalidate: 300, expire: 3600 })` (the 5-minute safety net).

## 5. Frontend data layer

`lib/api.ts` becomes the only place that talks to the API:

- `getSite()` → `/site`, `cacheTag("site")`; `getProjects()` → `cacheTag("projects")`; `getTravelStories()`, `getNotes()`,
  `getTravelStory(slug)`, `getNote(slug)` → `cacheTag("articles")`. Article detail uses the dedicated
  `/travel/{slug}` and `/notes/{slug}` endpoints (404 → `notFound()`), not list-then-find.
- Every function takes its fallback from `data/*.ts`. For `getSite()` the merge is per field: API value if
  present and non-empty, else local default. Copy keys likewise.
- `NEXT_PUBLIC_API_BASE_URL` stays the switch: unset → local data, no requests (current behavior preserved).
  A failed request or non-2xx falls back silently but logs once server-side.
- Add a `SiteData` type (API response) and a `PageCopy` type with all keys optional; one `copyOf(site, section, key)`
  helper returns the API text or the in-code default, so default strings live in a single `data/copy.ts`
  (moved out of JSX).
- Components stop importing `@/data/*`. Server components call `await getSite()` etc. directly (as
  `Projects` and `NotesList` already do; the cache makes repeat calls cheap); client components (`Hero`,
  `Navbar`, `TravelGrid`) receive props from their server parents.
- `generateMetadata` on each page reads `metaTitle` / `metaDescription` from copy; `sitemap.ts` and
  `robots.ts` read `site.url` and the article slugs from the API.
- `next.config.ts`: add `images.remotePatterns` for the backend media host (from env). `ImageSlot` is
  updated: absolute `http(s)` sources render with `next/image`; `src: null` or a missing local file renders the
  existing placeholder.

## 6. Data flow

1. Admin edits a field and saves → DB commit → observer queues revalidation after response.
2. Laravel POSTs tags to Next `/api/revalidate` → Next invalidates tagged cache entries.
3. The next visitor request re-renders the affected pages, calling `/api/v1/*` with ETag revalidation so
   Laravel is always consulted (section 8).
4. If Laravel is unreachable at render time, pages render from local fallback data.

## 7. Error handling and security

- Revalidate route: secret required, constant-time compare, tag allow-list, POST only, no body echo.
- Secret lives only in env on both sides; never exposed to the browser (no `NEXT_PUBLIC_` prefix).
- API stays read-only and unauthenticated; CORS unchanged (server-side fetches do not need it).
- A malformed or partial API payload never breaks rendering: the merge treats wrong-typed or empty values
  as absent.
- Hidden/draft semantics from the backend spec are unchanged and respected by the detail pages.

## 8. Decision recorded for the 60 s API cache

The API sends `Cache-Control: public, max-age=60` + ETag, which governs browsers and CDNs. The Next server
fetches with Node's `fetch`, which has no HTTP cache, so every re-render after `revalidateTag` reaches Laravel
and the 60 s header cannot make edits appear late. No special request headers are needed.

## 9. Testing

Backend (Pest):

- `/site` returns `copy` with seeded values; empty/missing keys omitted; unknown keys rejected on save.
- Page content form: renders every registry field, validates length/type, persists, restores fallback when cleared.
- Seeder idempotent and complete against the registry.
- Observers call the revalidator with the right tags (fake `Http`), run after the response, and a failing or
  timing-out Next never fails the admin request. Blank secret → no request.

Frontend:

- `tsc --noEmit` and `eslint` clean; `next build` succeeds against a running backend and with the backend
  stopped (fallback path).
- Revalidate route: 401 without/with wrong secret, 400 for unknown tags, 200 and cache invalidation for valid tags.
- Manual end-to-end check: edit a hero line, a project and a note in the admin; each appears on the site
  without restarting either server.

## 10. Rollout

1. Backend: `PageCopy` registry, seeder, `/site` copy output, Page content admin screen, revalidator + observers.
2. Frontend: `data/copy.ts`, `lib/api.ts`, revalidate route, `remotePatterns`.
3. Frontend: switch components and pages to props, section by section (layout/nav/footer first, then home
   sections, then Work/Travel/Notes/About/Contact pages).
4. Set env: `NEXT_PUBLIC_API_BASE_URL`, `REVALIDATE_SECRET` (both sides), `FRONTEND_URL`, `MEDIA_DISK`.
5. Verify end to end, then deploy backend first, frontend second.
