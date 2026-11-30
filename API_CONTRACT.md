# Public API Contract — v1

> Based on the actual codebase (`routes/api.php`, Controllers, Resources, FormRequests) and real responses from the local database stored in [`docs/api-fixtures/`](docs/api-fixtures/) (index of cases, status codes, and headers in [`docs/api-fixtures/_index.json`](docs/api-fixtures/_index.json)).
> Captured on: 2026-11-28 (project fixtures `projects.index.*` and `projects.show.*` were re-captured after updating the default list sort order and adding `updated_at` to projects).
> ⚠️ This contract describes the code in the repository. Production (`eng-abdelrahman.dr-krok.com`) is running an older version (§8), so changes marked ✅ will not appear there until deployed.

## 0. Fundamentals

| Item | Value |
| :-- | :-- |
| Base URL (production, live & tested) | `https://eng-abdelrahman.dr-krok.com/api/v1` |
| Base URL (local) | `{APP_URL}/api/v1` |
| Authentication | None (no API key or token) |
| Request `Content-Type` | `application/json`, or `multipart/form-data` when uploading an image to `POST /testimonials` |
| Recommended header | `Accept: application/json` (so 404/429 errors return JSON) |

### Endpoints (7 total)

| Method | Path | Throttle | Notes |
| :-- | :-- | :-- | :-- |
| GET | `/api/v1/projects` | `120` / min per IP (shared) | Paginated |
| GET | `/api/v1/projects/{slug}` | ↑ same limit | + `testimonials` + `related_projects` |
| GET | `/api/v1/experiences` | ↑ same limit | Full list, not paginated |
| GET | `/api/v1/testimonials` | ↑ same limit | Full list, not paginated |
| POST | `/api/v1/testimonials` | `3` requests / `60` min per IP | Saved inactive (`is_active=false`) until approved from the dashboard |
| GET | `/api/v1/faqs` | ↑ same limit | Full list, not paginated |
| POST | `/api/v1/contact` | `5` requests / min per IP | Sends a notification email to the admin |

- Throttling is tracked by IP, and every request counts (even if it returns 422). If the frontend sends POST requests from a Vercel Function (server-side) instead of the browser, all visitors will share the same limit.
- **All GET/HEAD requests** to the API share a single counter: `120` requests per minute per IP. Every GET response includes `X-RateLimit-Limit: 120` and `X-RateLimit-Remaining`. POST requests do not count toward this counter and only use their own dedicated limits.
- ⚠️ The Vercel build sends all requests from a single IP, so it must stay under 120 requests per minute (or wait for `Retry-After`).

---

## 1. Response Envelope

**Success (list or single item):**
```json
{ "code": 200, "success": true, "message": "Projects retrieved successfully", "data": ... }
```
**Success with pagination** (`GET /projects` only): same structure plus a `pagination` key before `data`:
```json
"pagination": {
  "current_page": 1,
  "first_page_url": "https://…/api/v1/projects?lang=ar&per_page=2&category=mnsat-taalmy&page=1",
  "prev_page_url": "",
  "next_page_url": "https://…/api/v1/projects?lang=ar&per_page=2&category=mnsat-taalmy&page=2",
  "last_page_url": "https://…/api/v1/projects?lang=ar&per_page=2&category=mnsat-taalmy&page=3",
  "total_pages": 3,
  "per_page": 2,
  "total_items": 6,
  "path": "https://…/api/v1/projects"
}
```
- `prev_page_url` / `next_page_url` return **`""` (empty string), not `null`**, when there is no previous or next page.
- All four links (`first`/`prev`/`next`/`last`) **preserve the entire query string** from the request (`lang`, `per_page`, `type`, `category`…), changing only the page number. You can follow them as-is (fixtures: `projects.index.filtered-paginated.ar` and `…next-link.ar`).

**Errors:**

| Status | Format |
| :-- | :-- |
| 404 project (missing or unpublished slug) | `{"code":404,"success":false,"message":"Project not found"}` |
| 404 route not found (e.g., commented-out `/api/v1/categories`) | Default Laravel format: `{"message":"The route api/v1/categories could not be found."}` — **without** `code`/`success` |
| 422 validation | `{"code":422,"success":false,"message":"<first error>","errors":{"field":["…"]}}` |
| 429 rate limit exceeded | Default Laravel format: `{"message":"Too Many Attempts."}` + headers: `Retry-After` (in seconds: `60` for GET and contact, `3600` for testimonials), `X-RateLimit-Limit`, `X-RateLimit-Remaining: 0` (fixtures: `public-get.429`, `contact.store.429`, `testimonials.store.429`) |
| 500 | Default Laravel format |

> ⚠️ With `APP_DEBUG=true` (which is **the current production setting**), 404-route, 429, and 500 errors also return `exception`, `file`, `line`, and `trace` (exposing server paths). These were stripped from the fixture files.

### Response Headers (successful GET only)
`ETag: "<sha1>"`, `Cache-Control: public, max-age=60, s-maxage=300`, `Vary: Accept-Language, Origin`, `X-RateLimit-Limit: 120`, `X-RateLimit-Remaining`.
Sending `If-None-Match` with the matching ETag returns `304` with no body.

---

## 2. Localization (`ApiSetting` middleware)

Locale resolution order:
1. `?lang=` (or alias `?locale=`): takes the first 2 characters, so `ar-EG` becomes `ar`. If the value is not `ar`/`en`, it is ignored and resolution falls through to step 2.
2. `Accept-Language` header: takes **the first 2 characters of the entire header** (`ar-EG,ar;q=0.9` becomes `ar`, and `fr-FR` becomes `en`). It does not parse priority lists (q-values).
3. Defaults to `en`.

`?lang` takes precedence over the header. Fixtures `projects.index.accept-language-ar` and `-fr` verify this behavior.

**Fallback when a translation is missing** (Spatie Translatable, `app.fallback_locale = ar`):
- Requesting `en` when the English text is empty: returns **the Arabic text**.
- Requesting `ar` when the Arabic text is empty: returns **`""`** (no fallback to English).
- **Exception — testimonials:** uses `localized()` with bidirectional fallback, then any available translation. Real example: testimonial `id=7` returns the Arabic name `"م. أحمد علي"` even with `lang=en`.
- Enum labels (`project_type_label`, `employment_type_label`, `category_label`) are translated according to the active locale.

---

## 3. Projects

### `GET /api/v1/projects`

| Param | Type | Default | Behavior |
| :-- | :-- | :-- | :-- |
| `page` | int | 1 | |
| `per_page` (or `limit`) | int | 9 | Clamped between 1 and 50. ⚠️ Non-numeric values (`abc`) cast to 0 and then clamp to **1** |
| `type` | enum | — | Value from `project_type` (below). Invalid values are **silently ignored** (returns all) |
| `category` | slug or id | — | Numeric values match `category_id`; otherwise matches `slug`. Non-existent slug returns an empty list |
| `category_id` | int | — | Same behavior (`category_id` takes precedence if both are sent) |
| `technology` / `technology_id` | slug or id | — | Projects associated with this technology |
| `featured` | bool (`1`/`true`) | — | Featured only (`is_featured=1`), ordered by `updated_at ASC` (currently 3 featured projects: `id` 27, 28, 24) |
| `sort` | — | — | **Not supported** (ignored). |

- **What is returned:** Published projects only, i.e., `is_active = 1` and `status = published`. (14 out of 18 in the current dataset.)
- **Fixed sort order (for `GET /api/v1/projects` list):** Featured projects (`is_featured = 1`) first ordered by `updated_at ASC` (earliest updated appears first), followed by the remaining projects newest to oldest via `COALESCE(completed_at, created_at) DESC`, then `id DESC`. This order is consistent across filters (`type`, `category`, `technology`, `featured=1`) and across all pagination pages.
- Each item includes `category` (object or `null`) and `technologies` (array). **Does not include `testimonials`**.

### `GET /api/v1/projects/{slug}`
- Same fields as a list item + `testimonials` (active testimonials linked to the project, in the same order as testimonials) + `related_projects`.
- `related_projects`: up to **3** published projects (excluding the current project) that share **the same category or at least one technology**, still ordered by `sort_order ASC`, then `completed_at DESC`, then `id DESC` (the new ordering update applies only to the `GET /api/v1/projects` list). Each item has the same shape as a list item (without `testimonials`).
- If the slug does not exist, or the project is unpublished or inactive: `404 Project not found` (fixtures: `projects.show.404-missing` and `404-unpublished`).

### Project Fields

| Field | Type | Nullable / Empty? | Notes |
| :-- | :-- | :-- | :-- |
| `id` | int | No | |
| `slug` | string | No | ⚠️ Some slugs do not match the title (see §8 below) |
| `title` | string | No | |
| `subtitle`, `short_description`, `description` | string | May be `""` | Plain text, may contain `\r\n` |
| `challenge` | **array** of `{title: string, description: string}` | May be `[]` | **Always an array**: `[]` when empty. If a legacy value is plain text, it returns a single element with `title: ""` |
| `solution`, `results` | string | May be `""` | Sometimes bullet points separated by `\r\n` (not an array) |
| `metrics` | array | May be `null` | Currently `[]` across all projects |
| `client_name`, `role_title`, `duration` | string | May be `""` | Currently `""` across all projects |
| `project_type` | enum string | No | Below |
| `project_type_label` | string | No | Localized |
| `status` | string | No | Always `"published"` in the public API |
| `live_url` | string | May be `null` | |
| `repo_url` | string | May be `null` | Currently `null` across all projects |
| `case_study_url`, `started_at` | — | **Always `null`** | ⚠️ Neither column **exists** in the `projects` table |
| `completed_at` | `YYYY-MM-DD` | May be `null` | |
| `updated_at` | ISO-8601 string | May be `null` | Last updated timestamp (used for `ASC` featured sorting and useful for the sitemap) |
| `is_featured` | bool | No | |
| `sort_order` | int | No | |
| `cover_image` | absolute URL | May be `null` | |
| `gallery` | array of absolute URLs (strings) | May be `[]` | Below |
| `category` | object | May be `null` | Below |
| `technologies` | array of Technology | May be `[]` | Below |
| `testimonials` | array of Testimonial | — | In `show` only |
| `related_projects` | array of Project | — | In `show` only |

**Not exposed in the API** (present in the database but not returned): `meta_title`, `meta_description`, `video_url`, `created_at`, `is_active`. There is no `published_at` column at all.

### "Type" vs. "Category"

| | **Type** `project_type` | **Category** `category` |
| :-- | :-- | :-- |
| Source | Fixed PHP Enum in code (`ProjectTypeEnum`) | `categories` table managed from the dashboard (shared with blogs) |
| Response shape | `project_type` (string) + `project_type_label` (localized) | object: `{id, name, slug, description, icon_class, sort_order, image}` or `null` |
| Filtering | `?type=<value>` | `?category=<slug or id>` or `?category_id=<id>` |
| Values | `web_app`, `saas`, `api_backend`, `ecommerce`, `cms_dashboard`, `full_stack` | Dynamic. Currently used: `enterprise-saas`, `informational-showcase-websites`, `mnsat-taalmy`, `mobile-applications` |
| List endpoint | No | No (`/categories` is **commented out** locally and returns 404). ⚠️ In production, `/categories` is still active (§7) |

`project_type` labels (en | ar):
`web_app` = Web Application | تطبيق ويب متكامل, `saas` = SaaS Platform | منصة سحابية (SaaS), `api_backend` = RESTful API & Backend | نظام باك إند و REST API, `ecommerce` = E-Commerce System | منصة تجارة إلكترونية, `cms_dashboard` = CMS & Admin Dashboard | لوحة تحكم ونظام إدارة محتوى, `full_stack` = Full-Stack Solution | نظام برمجي متكامل (Full-Stack).

- `category.image` and `category.icon_class` are currently `null`. `projects_count` is **not returned**.

### Technology (nested in Project and Experience)
`{id, name, slug, category, category_label, icon_class, brand_color, proficiency_percent, years_experience, is_featured, sort_order, image}`
- `category` is one of: `backend`, `frontend`, `database`, `devops`, `architecture`, `testing`, `tools`.
- Nullable fields: `icon_class`, `brand_color`, `years_experience` (float), `image`.
- Ordering inside a project: follows the pivot attachment order in the database; no explicit sort order.

### Images
- **URLs are always absolute**, built from `APP_URL` + `/storage/{media_id}/{file_name}`.
  - **Production:** images are returned on **`https://icodetech7.com/storage/...`**, which is a **different domain** from the API domain (`eng-abdelrahman.dr-krok.com`). Tested a cover image and it returned `200`.
  - **Local:** `http://localhost:8003/storage/...`.
- **`cover_image`:** single image (collection `projects`, `singleFile`) or `null`. All currently published projects have a cover image, so there is no "project without image" case in the data. Confirmed from the code that the value is `null` and `gallery` is `[]` in that case.
- **`gallery`:** array of **strings** (raw URLs only), **no thumbnails, dimensions, alt text, or width/height**, serving the original uploaded file as-is (may be large).
  - Unbounded count (currently max 17, min 3).
  - Order: by `order_column` in the media table (i.e., upload order).
  - Formats accepted by the dashboard: `jpg, jpeg, png, webp, svg` up to 5MB per image. **SVGs are possible.**
  - Filenames are raw (e.g., `WhatsApp-Image-2026-11-24-at-2.42.40-AM.jpeg`), so treat the value as an opaque full URL.

### Regarding the Sitemap
`slug`, `updated_at` (ISO-8601), and `completed_at` are now available, and all slugs can be fetched in a single request using `?per_page=50` (currently 14 total).

---

## 4. Experiences — `GET /api/v1/experiences`
- No query params. Returns **active items only** (`is_active=1`), not paginated.
- **Sort order:** `sort_order ASC`, then `is_current DESC`, then `start_date DESC`. In the current dataset this yields **oldest to newest** (current roles last), because `sort_order` is stored in that order.

| Field | Type | Nullable / Empty? | Notes |
| :-- | :-- | :-- | :-- |
| `id` | int | No | |
| `company_name`, `role_title` | string | No | |
| `location`, `summary` | string | May be `""` | |
| `achievements` | **string** | May be `""` | **Single string** with items separated by `\n` (not an array) |
| `highlights` | string | — | **Exact duplicate** of `achievements` |
| `employment_type` | enum | No | `full_time`, `part_time`, `contract`, `freelance`, `remote` |
| `employment_type_label` | string | No | Localized (e.g., Full-Time / دوام كامل) |
| `company_url` | string | May be `null` | |
| `start_date` | `YYYY-MM-DD` | No | |
| `end_date` | `YYYY-MM-DD` | **`null` when `is_current=true`** | |
| `is_current` | bool | No | Currently 2 current roles (`id` 9 and 10) |
| `sort_order` | int | No | |
| `company_logo` | absolute URL | May be `null` | Currently `null` across all entries |
| `technologies` | array of Technology (full object including `name`) | May be `[]` | |

---

## 5. Testimonials

### `GET /api/v1/testimonials`
- No query params. Returns **active items only**, not paginated, **ordered by** `sort_order ASC`, then `id ASC`. Testimonials submitted from the website do not appear here until approved by an admin.

| Field | Type | Nullable / Empty? | Notes |
| :-- | :-- | :-- | :-- |
| `id` | int | No | |
| `name` = `client_name` | string | No | Two keys for the same value |
| `name_job` = `client_role` | string | May be `null` | Two keys for the same value |
| `company_name` | string | May be `null` | Currently present on all entries |
| `description` = `testimonial` | string | No | Two keys for the same value |
| `rating` | int 1–5 | No | |
| `is_featured` | bool | No | |
| `sort_order` | int | No | |
| `source` | string | No | `"dashboard"` or `"website"` |
| `avatar` | absolute URL | May be `null` | Currently `null` across all entries |
| `project` | `{id, title, slug}` | May be `null` | Returned **only if the project is published and active**. If the project is archived, draft, inactive, or unset, returns `null`. The slug here will therefore never produce a 404 |

### `POST /api/v1/testimonials` — throttle 3/60min
Body can be JSON, or `multipart/form-data` if uploading an image. Text fields can be sent as a **string** (saved under `locale`) or as `{ar, en}`.

| Field | Required | Rules |
| :-- | :-- | :-- |
| `name` | ✅ | string length 2–80, or `{ar?, en?}` (each string length 2–80) with at least one required. **Aliases:** `client_name` |
| `description` | ✅ | string length 10–1000, or `{ar?, en?}` (each string length 10–1000) with at least one required. **Aliases:** `testimonial`, `comment`, `message`, `content` |
| `name_job` | ❌ | string or `{ar?, en?}`, max 100. **Aliases:** `client_role`, `job_title`, `role` |
| `company_name` | ❌ | string or `{ar?, en?}`, max 100. **Alias:** `company` |
| `rating` | ❌ (default 5) | integer 1–5 |
| `project_id` | ❌ | integer existing in `projects.id` (even if the project is unpublished) |
| `image` or `avatar` | ❌ | file `jpg, jpeg, png, webp`, max 5MB |
| `locale` | ❌ | `ar` or `en`. Target locale for string-valued text fields. Defaults to request locale (`lang`/`Accept-Language`) |
| `consent` | ❌ | If sent, must be accepted (`true`/`1`/`yes`/`on`) |
| `website`, `honeypot` | ❌ | **Bot trap (honeypot):** must be empty or omitted |
| `hp` | ⛔ | Prohibited: its mere presence rejects the request |

- **201:** `{"code":201,"success":true,"message":"Thank you! Your review has been submitted and is pending approval.","data":<Testimonial>}`. Always saved with `is_active=false`, `is_featured=false`, and `source="website"`.
- **422:** See `testimonials.store.422-empty.en.json` and `422-invalid.ar.json`. All messages are fully localized to the request language, including attribute names (e.g., `"يجب أن تكون قيمة التقييم بين 1 و 5."`). A test verifies that no raw translation keys or placeholders remain in messages.

---

## 6. FAQs — `GET /api/v1/faqs`
- Returns active items only, not paginated, **ordered by** `sort_order ASC`, then `id ASC`. Currently 13 FAQs.
- `?category=` is **not supported** (ignored; the ETag matches the unfiltered request).
- Fields: `id` (int), `question` (string), `answer` (string), `category` (free-form string, not an enum. Current values: `architecture`, `general`, `process`. May be `null`), `sort_order` (int).

---

## 7. Contact — `POST /api/v1/contact` (throttle 5/min)

| Field | Required | Rules |
| :-- | :-- | :-- |
| `name` | ✅ | string, max 150 |
| `email` | ✅ | email, max 150 |
| `message` | ✅ | string, max 5000 |
| `phone` | ❌ | string, max 50 |
| `subject` | ❌ | string, max 255 |
| `service` | ❌ | string, max 150 |
| `budget_range`, `timeline` | ❌ | string, max 120 |
| `type` | ❌ | `general_contact` (default), `project_inquiry`, `job_offer`, `consultation` |
| `website`, `honeypot` | ❌ | Bot trap (honeypot): must be empty |

- **201:** `data` = `{id, name, email, phone, subject, service, budget_range, timeline, type, type_label, message, created_at (ISO-8601)}`. Optional fields return `null` when omitted.
- **422:** `contact.store.422-*.json`. Messages are fully localized (e.g., `type` in Arabic: `"القيمة المختارة في النوع غير صالحة."`).
- **429:** `contact.store.429.json` (`Retry-After: 60`).

---

## 8. CORS & Availability

**`config/cors.php`:**
- `paths`: `['api/*', 'sanctum/csrf-cookie']`, so ✅ `api/*` is covered.
- `allowed_origins` = union of:
  - `FRONTEND_URL` (from env, defaults to Vercel)
  - `CORS_ALLOWED_ORIGINS` (from env, comma-separated list)
  - Three hardcoded origins: `https://eng-abdulrahman-abu-eisha.vercel.app`, `http://localhost:5173`, `http://127.0.0.1:5173`
- `allowed_origins_patterns`: `[]`. This means **Vercel preview URLs are not allowed**.
- `allowed_methods`: `GET, POST, OPTIONS, HEAD`. `allowed_headers`: `Content-Type, Accept, Accept-Language, Origin, X-Requested-With, If-None-Match` (no `Authorization`).
- `exposed_headers`: `ETag, Cache-Control, X-RateLimit-Limit, X-RateLimit-Remaining`. `supports_credentials: false`. `max_age: 86400`.

**Result:** ✅ `https://eng-abdulrahman-abu-eisha.vercel.app` and ✅ `http://localhost:5173` are allowed:
- Locally: preflight returned `204` with the matching `Access-Control-Allow-Origin`.
- Production: GET and preflight returned the same origin in the header.
- Any other origin (e.g., `https://example.com`) does not receive the header.

**Availability during Vercel builds:**
- ✅ Public URL is **live**: `https://eng-abdelrahman.dr-krok.com/api/v1` (`/projects` and `/faqs` returned 200 in ~1.6–2.4s).
- ⚠️ **Production is running a different codebase version than local**: routes commented out locally (`settings`, `home`, `technologies`, `credentials`, `services`, `stats`, `blogs`, `categories`) all return **200** in production. Project payload shape is the same (same keys, and `challenge` is an array).
- ⚠️ Production runs with **`APP_DEBUG=true`**: 404 responses return stack traces and server file paths.

### Data Notes (not code)
- Slugs mismatched with content: project `id=11` (Steel Tech) has slug `high-throughput-ecommerce-api`, and project `id=10` (24Courses, **archived**) has slug `enterprise-erp-inventory-platform`. Testimonial `id=5` is linked to that archived project 10, so the API returns `project: null`.
- Category slug `mnsat-taalmy` is transliterated Arabic.
- Currently 3 featured projects (`is_featured=true`): `id` 27, 28, 24.
- `achievements` in experience `id=6` (en) contains stray text: `"…successfully\nAch 2Helped…"`.
- ScopeERP has type `ecommerce`.

---

## 9. Backend Backlog & Known Gaps

Ordered by priority. Items marked ✅ are implemented and covered by tests (`tests/Feature/API/PublicApiHardeningTest.php` and `tests/Feature/FrontendDeployHookTest.php`). The rest are proposed only.

| # | Issue | Proposed Fix |
| :-: | :-- | :-- |
| 1 | **`APP_DEBUG=true` in production** exposes server paths and stack traces | On the server: set `APP_DEBUG=false`, then run `php artisan config:cache` (server config, not code) |
| 2 | Production diverges from the repo (routes commented out locally are still live in production) | Decide whether to deploy the current branch or restore the routes. The frontend must not rely on commented-out routes |
| 3 ✅ | Pagination links dropped `lang`/`per_page`/filters | **Done:** added `appends($request->query())` in `ProjectController::index`, and `PaginationCollection` now builds `first`/`last` via `url()` |
| 4 | 404-route, 429, and 500 errors do not use the standard envelope | In `Handler::register()`: add `renderable` for `api/*` returning `{code, success:false, message}` only |
| 5 ✅ | Validation messages returned raw translation keys | **Done:** populated the empty `validation.php` (ar/en) files, added `min_string` and missing attribute names in `portfolio_validation.php`, and updated `withValidator` on the testimonial request to pass attribute names |
| 6 | Missing SEO fields and non-existent columns | ✅ Added `updated_at` (ISO-8601) to `ProjectResource`. Remaining: expose `meta_title`, `meta_description`, `video_url`, and either remove `started_at`/`case_study_url` (no DB columns) or add a migration for them |
| 7 ✅ | `challenge` had an inconsistent type (`""` or array) | **Done:** normalized in `ProjectResource` so it is always an array |
| 8 | Gallery returns raw originals with no variants or alt text | Add `registerMediaConversions` (`thumb` 480w and `large` 1280w, webp, queued) and expose a **new** key `gallery_images: [{url, thumb, large, alt, width, height}]` while keeping `gallery` intact for backwards compatibility |
| 9 | No endpoint for project categories | Add `GET /api/v1/project-categories`: categories that have published projects + `projects_count` (already supported in `CategoryResource` via `whenCounted`) |
| 10 ✅ | Testimonial linked to an unpublished project (dead link) | **Done:** added `Project::isPublished()`, and `TestimonialResource` now returns `null` if the project is not published |
| 11 ✅ | Vercel did not rebuild when content changed | **Done:** see §10 |
| 12 | Vercel preview URLs rejected by CORS | Set `allowed_origins_patterns => ['#^https://eng-abdulrahman-abu-eisha-[a-z0-9-]+\.vercel\.app$#']` |
| 13 | Images served from a different domain (`icodetech7.com`) than the API | Align `APP_URL` (or `filesystems.disks.public.url`) in production with the permanent domain |
| 14 | `?category=` on FAQs is ignored even though `FaqService::getActive(?string $category)` supports it | Pass `$request->query('category')` in `FaqController::index` |
| 15 | `per_page=abc` coerces to 1 | Use `filter_var(..., FILTER_VALIDATE_INT)` with fallback to 9 |
| 16 ✅ | GET endpoints had no active rate limit | **Done:** `RouteServiceProvider` called `->middleware('ApiSetting')` a second time, overwriting the `api` group (and `throttle:api`). Fixed to `middleware(['api', 'ApiSetting'])`, and the `api` limiter is now 120/min per IP for GET/HEAD requests only (`RouteServiceProvider::PUBLIC_API_READS_PER_MINUTE`) |
| 17 | Data issues in §8 (mismatched slugs, `"Ach 2"`) | Fix from the dashboard (note: changing slugs will break existing links) |

---

## 10. Vercel Deploy Hook (Automatic Frontend Rebuilds)

- **Configuration:** `config/services.php` → `services.vercel.deploy_hook_url` = `env('VERCEL_DEPLOY_HOOK_URL')`, and `deploy_hook_debounce_seconds` = `env('VERCEL_DEPLOY_HOOK_DEBOUNCE_SECONDS', 60)`. The URL is **not hardcoded**. If the env var is empty, the feature is completely disabled.
- **Triggers:** Eloquent observers on `saved`/`deleted` events:
  - `Project`, `Experience`, and `Faq`: any save or delete (`FrontendDeployObserver`).
  - `Testimonial`: only if the testimonial is active (`is_active`), its approval status changed, or an active testimonial was deleted (`TestimonialDeployObserver`). Newly submitted website reviews (inactive) do not trigger a build.
- **Debounce:** `Cache::add` with a 60-second lock (`FrontendDeployHook::LOCK_KEY`), ensuring at most one trigger per minute. The first change triggers the build; any additional changes within the same minute do not trigger another build.
- **Execution:** `TriggerFrontendDeployJob` sends a `POST` to the hook URL (3s connect timeout, 5s total timeout, 1 attempt only). Failures are logged **without the URL** and never interrupt the save operation. With `QUEUE_CONNECTION=sync`, the job runs synchronously within the same request.
- **Known limitations:**
  - Reordering (`reorder`) uses the base query builder (`toBase()->update()`), which neither updates `updated_at` nor fires Eloquent events, so it does not trigger a build.
  - Changes made within the same minute after the first build will not appear until the next change after the minute expires.
- **Testing:** `phpunit.xml` enforces an empty `VERCEL_DEPLOY_HOOK_URL`, ensuring tests can never invoke the real deploy hook.
