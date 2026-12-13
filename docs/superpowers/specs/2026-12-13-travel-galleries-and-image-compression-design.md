# Travel galleries, lightbox and upload compression — design

Date: 2026-12-13
Status: approved in chat, awaiting spec review
Repos: `backend/` (Laravel 13, admin + API) and `frontend/` (Next.js 16.4, `cacheComponents: true`)
Builds on: `2026-12-12-frontend-api-integration-design.md` (data layer, tags, instant refresh)

## 1. Goal

1. A travel story and a travel photo ("frame") can each hold several images, managed in the admin with a multi-image picker.
2. The site shows a story's images as a gallery below the article, and each frame in "Frames from the road." opens its album in a lightbox. Both use thumbnails.
3. Images are compressed in the browser before upload to about 500 KB so uploads are fast.

Decisions taken (user): a frame becomes an **album** (cover + many images, opens a lightbox); stories get their **own** gallery, independent of frames; compression target **about 500 KB**. Defaults taken unless objected to: at most **40** images per gallery, **no per-image captions** (alt text still comes from the media library).

## 2. Non-goals

- Captions, video, pinch-zoom, download buttons, or sharing a gallery between a story and a frame.
- Galleries on notes, projects or creative items.
- Server-side batch re-compression of images already in the library.
- New npm/composer dependencies (the lightbox and compressor are written in-house).

## 3. Data model (backend)

New table `gallery_items` (one migration, `create_gallery_items_table`):

| column | type | notes |
|---|---|---|
| id | bigint PK | |
| galleryable_type, galleryable_id | morphs | owner: `App\Models\TravelPhoto` or `App\Models\Article` (travel type only, enforced in validation) |
| media_id | FK `media.id` | `cascadeOnDelete` not used; media is soft-deleted and protected by `MediaUsage` |
| sort_order | unsigned int | order within one owner |
| timestamps | | |

Unique index `(galleryable_type, galleryable_id, media_id)`; index on `media_id`.

- Model `App\Models\GalleryItem` (`#[Fillable]` attribute style as siblings, `HasSortOrder` is not reused because ordering is per owner; ordering scope `ordered()` is local to the model) with `media(): BelongsTo` and `galleryable(): MorphTo`.
- Trait `App\Models\Concerns\HasGallery` for `Article` and `TravelPhoto`:
  - `gallery(): MorphMany` ordered by `sort_order, id`.
  - `syncGallery(array $mediaIds): void` — de-duplicates, preserves the given order, deletes removed items, upserts the rest with `sort_order = index`, inside the caller's transaction. Because it writes in bulk, it queues the owner's revalidation tags explicitly via `FrontendRevalidator` (`site` for `TravelPhoto`, `articles` for `Article`), the same pattern `ReorderController` uses.
- The existing `travel_photos.media_id` stays and is the frame's **cover/thumbnail**. The album shown on the site is `[cover, ...gallery]`.
- `MediaUsage::find()` also reports `gallery_items` rows (`type: travel_photo` or `article`, label = owner title/theme) so a media file in any gallery cannot be deleted.
- `FrontendTags`: no mapping for `GalleryItem` itself (changes go through `syncGallery`, which queues tags).

## 4. Admin (backend)

- New form-field type `gallery` in `resources/views/admin/partials/field.blade.php`, rendering the island `media-gallery-picker`. It submits hidden inputs `gallery_media_ids[]` in the chosen order (so a normal form POST works, matching the other fields).
- New island `resources/js/islands/MediaGalleryPicker.jsx` (registered in `islands.jsx`): a grid of chosen images with drag-to-reorder (reusing the project's existing antd/`SortableList` approach), remove button on each, and an "Add images" button that opens the existing `MediaBrowser` modal with multi-select (checkbox state, "Add N images" confirm) and its Upload button. Max 40 enforced in the UI and on the server.
- `TravelPhotos` admin resource: adds a `gallery_media_ids` field (type `gallery`); `rules()` validates `array|max:40`, each `integer` existing in `media` (not soft-deleted, `is image`), distinct; `save()` is overridden to call `syncGallery()`; `values()` returns the current ordered ids. `ResourceController::form()` is extended to load previews for `gallery` fields (ids → `MediaResource`) next to the existing `media` handling.
- Travel story form (`admin/articles/form.blade.php`, only when `$isTravel`): a "Gallery" section with the same field; `ArticleRequest` gains the same rules (travel only); `ArticleController::persist` calls `syncGallery()` inside its existing transaction.
- The Media library page and every picker use the same `MediaBrowser`, so compression (section 7) applies everywhere.

## 5. API (backend → frontend contract)

All additions are optional so an older frontend or a missing field keeps working.

- `App\Support\ImageRef::make()` gains two optional keys when a media item exists and has variants: `thumb` (URL of the 400 px WebP variant) and `medium` (1024 px). `src` is unchanged (the existing large variant). A missing variant falls back to the widest available (already the behavior of `Media::url()`).
- `GET /api/v1/site` → each `travelPhotos[]` item gains `gallery: ImageRef[]` (the additional images, in order; empty list when none). The cover remains `image`.
- `GET /api/v1/travel` and `/travel/{slug}` → each story gains `gallery: ImageRef[]` (always present for travel; empty when none). Notes are unchanged.
- N+1 avoidance: the controllers eager-load `gallery.media` and resolve through `MediaLookup`.
- Tags: unchanged (`site` for photos, `articles` for stories). `Media` changes already queue all three.

## 6. Frontend

Types (`types/common.ts`, `types/travel.ts`): `ImageRef` gets optional `thumb?: string | null` and `medium?: string | null`; `TravelStory.gallery?: ImageRef[]`; `TravelPhoto.gallery?: ImageRef[]`. `mergeSite` already lets the API list win, so no merge change beyond types. Local fallback data has no galleries (omitted = empty).

New components (all in `components/`, following sibling conventions; no new dependency):

- `Lightbox.tsx` (`"use client"`): full-screen modal over a portal. Props `images: ImageRef[]`, `startIndex`, `onClose`. Features: previous/next buttons, keyboard (Esc, ←, →), touch swipe, image counter ("3 / 12"), thumbnail strip using `thumb`, main image from `src` via `next/image`, preloading of the neighbouring images, body scroll lock, focus trap and focus return to the opener, `role="dialog" aria-modal="true"` with an accessible label, and `prefers-reduced-motion` respected. Hidden/empty `src` images are skipped.
- `GalleryGrid.tsx` (`"use client"`): a responsive grid of thumbnail buttons (`medium` via `ImageSlot`, `sizes` tuned) that opens `Lightbox` at the clicked index. Renders nothing for an empty list.
- `TravelGallery` ("Frames from the road.", `components/TravelJournal.tsx`): each frame stays a `<figure>`, but the image becomes a `<button>` (accessible name "Open {theme} gallery") showing the cover (`medium`). When the album has more than one image a badge reads "N photos". Clicking opens `Lightbox` with `[cover, ...gallery]`. A frame with only a cover opens a one-image lightbox. The section's copy (`copy.travelGallery`) is unchanged. Since the section is a server component today, the interactive part is a small client child (`TravelGalleryFrame`); the server component keeps fetching `getSite()`.
- Story page: `ArticleLayout` gains an optional `afterContent?: ReactNode` slot rendered after the article blocks and before the related stories. `app/travel/[slug]/page.tsx` fills it with a "Gallery" section containing `GalleryGrid`, only when `story.gallery` is non-empty (notes pass nothing). The heading text is a new page-copy field `travelPage.galleryTitle` (default "Gallery") added to **both** `App\Support\PageCopy` and `data/copy.ts` (defaults must stay identical; the Task 11 cross-check script is rerun).

Caching and refresh: no new tags; a gallery save queues `site`/`articles` so the site updates within seconds.

## 7. Upload compression (backend admin JS)

Runs in the browser inside `MediaBrowser`'s `customRequest` (so the Media library, every single-image picker and the new gallery picker all get it).

Files:
- `resources/js/lib/compressPlan.js` — pure functions, no DOM: `shouldSkip({type, size, width, height})`, `fitWithin(width, height, maxEdge)`, `nextAttempt(attempt)` (quality ladder then size ladder), constants `TARGET_BYTES = 500 * 1024`, `MAX_EDGE = 2000`, `MIN_EDGE = 1200`, `QUALITY_START = 0.85`, `QUALITY_FLOOR = 0.5`, `QUALITY_STEP = 0.07`, `SCALE_STEP = 0.85`.
- `resources/js/lib/compressImage.js` — `compressImage(file): Promise<{file, originalSize, newSize, compressed}>` using `createImageBitmap(file, {imageOrientation: 'from-image'})`, an `OffscreenCanvas`/`<canvas>`, and `toBlob('image/webp', quality)`.
- `resources/js/lib/compressPlan.test.mjs` — `node --test` unit tests for the pure planning functions (no new test dependency).

Behavior:
1. Skip (upload the original) for non-raster types (PDF, GIF), files already ≤ 500 KB whose longest edge ≤ 2000 px, and any decode failure.
2. Otherwise scale so the longest edge ≤ 2000 px, encode WebP at quality 0.85, and lower the quality by 0.07 until the blob ≤ 500 KB or the quality floor 0.5 is reached; if still too large, scale to 85% and repeat, never below a 1200 px long edge.
3. WebP keeps the alpha channel, so the cut-out PNG portrait stays transparent. The canvas re-encode drops EXIF/GPS (the server also strips EXIF on JPEG/WebP).
4. If the result is not smaller than the original, upload the original.
5. The new file is named `{basename}.webp` with type `image/webp`; the server already sniffs the real type and accepts WebP.
6. The upload list shows "compressing…" then "2.4 MB → 412 KB"; at most two images compress at once; failures never block the upload.
7. The server limit `MEDIA_MAX_UPLOAD_KB` (20 MB) and the 20-files-per-request cap stay as the backstop.

## 8. Error handling and edge cases

- Removing the last gallery image saves an empty gallery; the story/frame simply shows no gallery/badge.
- A gallery image whose media was deleted (cannot happen through the admin because of `MediaUsage`) is dropped by `MediaLookup` and never reaches the API.
- A story with a gallery but `NEXT_PUBLIC_API_BASE_URL` unset renders no gallery (local data has none): consistent with the fallback rule.
- Lightbox with an image that fails to load shows the thumbnail and keeps navigation working.
- Duplicate ids submitted by the form are de-duplicated server-side; unknown or non-image ids fail validation with a field error under the gallery field.

## 9. Testing

Backend (Pest, narrowest files):
- `GalleryTest`: create/sync/reorder/clear for a travel photo and a travel story; max 40 rejected; duplicates collapsed; non-image and deleted media rejected; notes cannot have a gallery.
- `PublicApiTest` additions: `travelPhotos[].gallery`, `travel[].gallery`, `ImageRef` `thumb`/`medium`, empty list shape.
- `MediaPipelineTest` addition: gallery usage blocks deletion and reports the owner.
- `FrontendRevalidationHookTest` addition: `syncGallery` queues `site` for a photo and `articles` for a story, once per request.
- Pint clean; the narrowest covering test files per change, then the full suite once at the end.

Frontend:
- `yarn tsc --noEmit`, `yarn lint`, `yarn build` (27 pages still prerender, same slugs); `node --test lib/merge.test.mjs`.
- Defaults cross-check for the new `travelPage.galleryTitle` copy field.
- Browser check on the running stack: open a frame, page through the lightbox with mouse, keyboard and arrows, close with Esc and focus returns; story gallery grid opens the lightbox; images load from `backend.test` thumbnails.

Compression:
- `node --test resources/js/lib/compressPlan.test.mjs` for the pure logic.
- Browser check: upload a large JPEG (several MB) and a transparent PNG; confirm the size shown drops to about 500 KB or less, the PNG stays transparent, and the library/gallery picker receives it.

## 10. Rollout

1. Run `php artisan migrate` (adds `gallery_items`; no data changes).
2. Rebuild admin assets (`npm run build`) if `public/hot` is not in use.
3. Frontend needs a restart only if env changed; otherwise the new fields appear after the next revalidation.
4. Existing frames and stories keep working unchanged with empty galleries.

## 11. Open questions

None. (Per-image captions and a shared story/frame gallery were deliberately left out; either can be added later without changing this schema beyond a nullable `caption` column.)
