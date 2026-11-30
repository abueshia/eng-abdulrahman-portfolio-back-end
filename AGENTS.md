# Comprehensive Project Reference & Architectural Guide (AGENTS.md)

> **Mandatory Notice for AI Agents & Developers:**
> This file is the primary, fully documented reference for the **`eng-abdulrahman-portfolio`** project, based strictly on the actual codebase.
> The source code of this project is reviewed directly by software company owners and CTOs during technical interviews; therefore, architectural quality, code cleanliness, professional English documentation, and automated tests are an integral part of the portfolio itself.
> **Strict Security Rule:** Writing any secret key (API Key / Secret / Token) or password inside this file is strictly prohibited.

---

## 1. Project Overview & Vision

### Project & Owner Identity

This project is the **official platform, personal portfolio, and content management system (Personal Portfolio CMS & Public REST API)** for:

- **Arabic Name:** **مهندس / عبدالرحمن أبو عيشة** (`م. عبدالرحمن أبو عيشة`)
- **English Name:** **`Eng. Abdelrahman Abu Eisha`** (`Eng/Abdelrahman Abu Aishah`)
- **Job Title & Specialization:** **Full-Stack Software Engineer**
    - **Backend Engineering:** Specialized and proficient in **PHP 8.3 & Laravel 10** (building complete systems, Clean Architecture, databases, RESTful APIs, admin dashboards, security, and performance optimization).
    - **Frontend Engineering:** Proficient in frontend technologies (**HTML5, CSS3, Modern JavaScript ES6+, Bootstrap 5, Responsive UI**) and **React.js**.
    - **Years of Experience:** **4+ years of hands-on experience** developing and delivering diverse, high-quality software projects.

### Approved Brand Identity & SEO Metadata (Portfolio Identity & SEO)

| Item                           | Approved Value (Arabic)                                                                                                                             | Approved Value (English)                                                                                                                          |
| :----------------------------- | :-------------------------------------------------------------------------------------------------------------------------------------------------- | :------------------------------------------------------------------------------------------------------------------------------------------------ |
| **Site Owner Name**            | مهندس / عبدالرحمن أبو عيشة                                                                                                                          | Eng. Abdelrahman Abu Eisha                                                                                                                        |
| **Job Title**                  | مهندس برمجيات متكامل (Full-Stack Developer)                                                                                                         | Full-Stack Software Engineer (PHP Laravel & React.js)                                                                                             |
| **Core Specialization**        | تطوير باك إند PHP Laravel وفرونت إند JavaScript & React                                                                                             | PHP Laravel Backend & React.js Frontend Development                                                                                               |
| **Years of Experience**        | +4 سنوات خبرة في تطوير البرمجيات                                                                                                                    | 4+ Years of Experience in Software Engineering                                                                                                    |
| **Default SEO Title**          | م. عبدالرحمن أبو عيشة \| مهندس برمجيات PHP Laravel & React                                                                                          | Eng. Abdelrahman Abu Eisha \| Full-Stack Software Engineer                                                                                        |
| **SEO Keywords**               | عبدالرحمن أبو عيشة, مهندس برمجيات, مبرمج PHP, مبرمج Laravel, مطور React, مطور Full Stack, تصميم وتطوير مواقع, برمجة أنظمة ولوحات تحكم, RESTful APIs | Abdelrahman Abu Aishah, Software Engineer, PHP Developer, Laravel Developer, React.js Developer, Full Stack Developer, Web Development, Portfolio |

---

## 2. Mandatory Architectural Rules

The following 13 rules must be strictly followed in every file created or modified:

1. **All Five SOLID Principles (`SRP`, `OCP`, `LSP`, `ISP`, `DIP`):**
    - Every class must have a single, clearly defined responsibility.
    - Controllers and Services must depend on **Interfaces (Contracts)** rather than concrete implementations.
2. **Modern PHP 8.3 Object-Oriented Programming (OOP):**
    - Add `declare(strict_types=1);` at the top of every new or modified PHP file.
    - Use **Backed Enums (`app/Enums/`)** instead of magic strings for project statuses, technology categories, message types, and setting keys.
    - Use `readonly` properties, typed properties, and explicit return types across all methods.
3. **Repository Pattern:**
    - Every module has an interface in [`app/Repositories/Contracts/`](file:///d:/laragon/www/eng-abdulrahman-portfolio/app/Repositories/Contracts) and an Eloquent implementation in [`app/Repositories/Eloquent/`](file:///d:/laragon/www/eng-abdulrahman-portfolio/app/Repositories/Eloquent) extending [`BaseRepository`](file:///d:/laragon/www/eng-abdulrahman-portfolio/app/Repositories/Eloquent/BaseRepository.php).
    - All interfaces are bound to their implementations in [`RepositoryServiceProvider`](file:///d:/laragon/www/eng-abdulrahman-portfolio/app/Providers/RepositoryServiceProvider.php).
4. **Service Layer:**
    - Business logic, database transactions (`DB::transaction`), media uploads, and cache invalidation belong exclusively in `app/Services/`.
    - Controllers must remain **thin (Thin Controller)**: accept a `FormRequest`, delegate to a `Service`, and return a `View`, `JsonResponse`, or `RedirectResponse`.
5. **Input Validation (`Form Requests`):**
    - Calling `$request->validate()` directly inside Controllers is forbidden.
    - Each `Store` and `Update` action must have a dedicated `FormRequest` class implementing `authorize()`, `rules()`, and `messages()`.
6. **Pragmatic DTOs (Without Over-Engineering):**
    - `readonly class` DTOs in `app/DTOs/` are used **only for complex modules**:
        - `ProjectData` (for projects and case studies)
        - `ContactMessageData` (for contact messages and project inquiries)
        - `SettingUpdateData` (for dynamic settings updates)
    - Simpler modules (`Technology`, `Experience`, `Credential`, `Service`, `Testimonial`, `Blog`, `Category`, `Faq`, `Stat`) use `$request->validated()` directly to avoid unnecessary boilerplate.
7. **Eloquent Scopes:**
    - Reusable queries must be defined as Local Scopes on the model (`scopeActive`, `scopeFeatured`, `scopePublished`, `scopeOrdered`).
    - Writing database queries inside `Blade` templates or `Controllers` is strictly prohibited.
8. **API Resources:**
    - All public API endpoints (`/api/v1/*`) are read-only (except the contact message submission endpoint, which is protected by `throttle` rate limiting) with no complex authentication or hardcoded keys, returning responses via `JsonResource` paired with `ApiResponseTrait`.
9. **Authorization (`Policies & Gates`):**
    - Protect all admin dashboard actions using Spatie Permissions and Laravel Policies on the `admin` guard.
10. **Code Style Standards (`PSR-12` & `Laravel Pint`):**
    - Enforce full PSR-12 compliance and run `./vendor/bin/pint` (configured via [`pint.json`](file:///d:/laragon/www/eng-abdulrahman-portfolio/pint.json)) on all files before approving any phase.
11. **Professional English Documentation & PHPDoc:**
    - All inline comments, file header summaries, `PHPDoc` blocks, and project Markdown documentation files (`AGENTS.md`, `API_CONTRACT.md`, `README.md`, `docs/*.md`, etc.) must be written **strictly in English**.
12. **Automated Testing (`PHPUnit Feature Tests`):**
    - Include `Feature` tests in `tests/Feature/` covering Services and API endpoints in every phase, and verify that `php artisan test` passes.
13. **Real Verification Output:**
    - Never write `"passed"` in a summary until you have actually observed the command results. You must run `./vendor/bin/pint` (to fix), then `./vendor/bin/pint --test`, then `php artisan test`, and attach the actual command output in the final summary of every phase.

---

## 3. Tech Stack & Versions

| Technology / Package     | Version              | Usage in Project                                                           |
| :----------------------- | :------------------- | :------------------------------------------------------------------------- |
| **PHP**                  | `^8.3` (`8.3.26`)    | Primary server language with `strict_types=1`, `Enums`, and `readonly` classes. |
| **Laravel Framework**    | `^10.10` (`10.50.3`) | Core web application framework.                                            |
| **Spatie Permission**    | `^6.10`              | Role and permission management (`roles`, `permissions`) on the `admin` guard. |
| **Spatie MediaLibrary**  | `^10.0`              | Image and file upload management linked to models (`media` table).         |
| **Spatie Translatable**  | `^6.8`               | Stores multilingual fields (`ar`, `en`) as JSON in the database.           |
| **Spatie View Models**   | `^1.6`               | Supplies structured data to admin dashboard form pages.                    |
| **Yajra DataTables**     | `^10.11`             | Interactive AJAX-powered data tables in the admin dashboard.               |
| **Laravel Localization** | `^2.0` (`mcamara`)   | Manages localized URL prefixes (`/ar/...`, `/en/...`) and `RTL/LTR` support. |
| **Laravel Pint**         | `^1.0`               | Automated code formatting and style checks against `PSR-12` and `pint.json`. |
| **PHPUnit**              | `^10.1`              | Automated testing framework (`Unit` & `Feature Tests`).                    |

---

## 4. Directory Structure

```text
eng-abdulrahman-portfolio/
├── app/
│   ├── Console/                    # Artisan commands and task scheduling
│   ├── DTOs/                       # Data Transfer Objects for complex modules (Project, ContactMessage, Setting)
│   ├── Enums/                      # PHP 8.3 Backed Enums (added in Phases 2 & 3)
│   ├── Exceptions/                 # Exception and error handling
│   ├── Helpers/                    # Autoloaded helper functions
│   │   ├── HelperFunctions.php     # Helpers: setting(), activeLink(), hoverLink(), showLink()...
│   │   ├── ReorderHelper.php       # Reordering logic
│   │   └── TranslationHelper.php   # TranslationHelper::translate() utility
│   ├── Http/
│   │   ├── Controllers/
│   │   │   ├── Admin/              # Thin Admin Controllers for the dashboard
│   │   │   ├── API/                # Public Portfolio API Controllers
│   │   │   ├── Auth/               # Admin authentication controllers
│   │   │   └── Front/              # Frontend site controllers (WebController, BlogController)
│   │   ├── Middleware/             # Security and locale middleware (AdminCheck, ApiSetting without x-api-key...)
│   │   ├── Requests/               # Form Requests for input validation
│   │   └── Resources/              # API JSON Resources
│   ├── Models/                     # Eloquent models
│   ├── Observers/                  # Model observers (e.g., SettingObserver for cache invalidation)
│   ├── Policies/                   # Authorization policies
│   ├── Providers/
│   │   ├── AppServiceProvider.php
│   │   ├── AuthServiceProvider.php
│   │   ├── EventServiceProvider.php
│   │   ├── RepositoryServiceProvider.php # Binds Repository Contracts to Eloquent Implementations
│   │   └── RouteServiceProvider.php
│   ├── Repositories/
│   │   ├── Contracts/              # Interfaces (BaseRepositoryInterface + Domain Contracts)
│   │   └── Eloquent/               # Implementations (BaseRepository + Domain Repositories)
│   ├── Services/                   # Business Logic Layer
│   ├── Traits/
│   │   ├── ApiResponseTrait.php    # Standardized API JSON responses
│   │   └── HandleUploadFile.php    # Image upload/update helpers via Spatie MediaLibrary
│   └── ViewModels/                 # ViewModel classes for admin forms
├── config/                         # Configuration files
├── database/
│   ├── factories/
│   ├── migrations/                 # Clean database schema migrations
│   └── seeders/                    # Initial portfolio seed data
├── public/
│   ├── dashboard/assets/           # Metronic 8 assets for the admin dashboard
│   └── front/assets/               # Frontend site assets
├── resources/
│   ├── lang/                       # Localization files (ar and en)
│   └── views/                      # Blade templates (admin and front)
├── routes/
│   ├── web.php                     # Frontend portfolio routes + /sitemap.xml
│   ├── admin.php                   # Admin dashboard routes
│   ├── api.php                     # Public API routes protected by rate limiting
│   └── auth.php                    # Admin login/logout routes (/admin/login)
├── tests/
│   ├── Feature/                    # Feature, API, and Architecture tests
│   └── Unit/                       # Unit tests
└── pint.json                       # Strict Laravel Pint configuration (PSR-12 + strict_types)
```

---

## 5. Models, Enums & Database Schema After Phase 2 (Phase 2 Domain State)

### Part 1: Backed Enums (`app/Enums/` — PHP 8.3 `string` Enums with `label()`, `color()`, `values()`, `options()`)

1. [`ProjectStatusEnum`](file:///d:/laragon/www/eng-abdulrahman-portfolio/app/Enums/ProjectStatusEnum.php): `draft`, `published`, `archived`.
2. [`ProjectTypeEnum`](file:///d:/laragon/www/eng-abdulrahman-portfolio/app/Enums/ProjectTypeEnum.php): `web_app`, `saas`, `api_backend`, `ecommerce`, `cms_dashboard`, `full_stack`.
3. [`TechnologyCategoryEnum`](file:///d:/laragon/www/eng-abdulrahman-portfolio/app/Enums/TechnologyCategoryEnum.php): `backend`, `frontend`, `database`, `devops`, `architecture`, `testing`, `tools`.
4. [`EmploymentTypeEnum`](file:///d:/laragon/www/eng-abdulrahman-portfolio/app/Enums/EmploymentTypeEnum.php): `full_time`, `part_time`, `contract`, `freelance`, `remote`.
5. [`CredentialTypeEnum`](file:///d:/laragon/www/eng-abdulrahman-portfolio/app/Enums/CredentialTypeEnum.php): `academic_degree`, `professional_certificate`, `course`, `award`.
6. [`ContactMessageTypeEnum`](file:///d:/laragon/www/eng-abdulrahman-portfolio/app/Enums/ContactMessageTypeEnum.php): `general_contact`, `project_inquiry`, `job_offer`, `consultation`.
7. [`ContactMessageStatusEnum`](file:///d:/laragon/www/eng-abdulrahman-portfolio/app/Enums/ContactMessageStatusEnum.php): `new`, `read`, `in_progress`, `replied`, `archived`.
8. [`BlogStatusEnum`](file:///d:/laragon/www/eng-abdulrahman-portfolio/app/Enums/BlogStatusEnum.php): `draft`, `published`, `archived`.
9. [`SettingGroupEnum`](file:///d:/laragon/www/eng-abdulrahman-portfolio/app/Enums/SettingGroupEnum.php): `general`, `hero`, `about`, `contact`, `seo`, `sections_visibility`, `cta`.
10. [`SettingTypeEnum`](file:///d:/laragon/www/eng-abdulrahman-portfolio/app/Enums/SettingTypeEnum.php): `text`, `textarea`, `rich_text`, `image`, `file`, `url`, `email`, `boolean`, `json`.
11. [`SettingKeyEnum`](file:///d:/laragon/www/eng-abdulrahman-portfolio/app/Enums/SettingKeyEnum.php): Single Source of Truth for all setting keys (`35` keys) with `group()`, `type()`, `isTranslatable()`, `default()`, and `defaultForLocale()` methods.

### Part 2: Approved Models, Tables & Relationships (`app/Models/`)

1. [`Project`](file:///d:/laragon/www/eng-abdulrahman-portfolio/app/Models/Project.php) (`projects` + pivot `project_technology`):
    - Represents software projects and case studies (`title`, `slug`, `subtitle`, `short_description`, `description`, `challenge`, `solution`, `results`, `metrics`, `project_type`, `status`, `live_url`, `repo_url`).
    - Relationships: `category()`, `technologies()`, `testimonials()`.
    - Scopes: `scopeActive`, `scopePublished`, `scopeFeatured`, `scopeOfType`, `scopeOrdered`.
    - Media: `projects` (cover image), `projects_gallery` (project screenshot gallery).
2. [`Technology`](file:///d:/laragon/www/eng-abdulrahman-portfolio/app/Models/Technology.php) (`technologies`):
    - Represents languages and technologies (`PHP 8.3`, `Laravel 10`, `React.js`, `JavaScript ES6+`, `MySQL`, `Redis`, `Clean Architecture & SOLID`, `PHPUnit`...).
    - Relationships: `projects()`, `experiences()`.
    - Scopes: `scopeActive`, `scopeFeatured`, `scopeByCategory`, `scopeOrdered`.
3. [`Experience`](file:///d:/laragon/www/eng-abdulrahman-portfolio/app/Models/Experience.php) (`experiences` + pivot `experience_technology`):
    - Represents career history and work experience.
    - Relationships: `technologies()`.
    - Scopes: `scopeActive`, `scopeOrdered`.
4. [`Credential`](file:///d:/laragon/www/eng-abdulrahman-portfolio/app/Models/Credential.php) (`credentials`):
    - Represents academic degrees, professional certifications, and courses.
    - Scopes: `scopeActive`, `scopeOfType`, `scopeOrdered`.
5. [`Service`](file:///d:/laragon/www/eng-abdulrahman-portfolio/app/Models/Service.php) (`services`):
    - Represents the software engineering services offered by Eng. Abdelrahman Abu Eisha.
    - Scopes: `scopeActive`, `scopeFeatured`, `scopeOrdered`.
6. [`Setting`](file:///d:/laragon/www/eng-abdulrahman-portfolio/app/Models/Setting.php) (`settings`):
    - Unified dynamic settings system (`group`, `key`, `value` JSON, `type`, `is_translatable`, `sort_order`), covering profile (`about`), contact (`contact`), and SEO data.
    - Methods & Scopes: `localizedValue()`, `scopeByGroup`, `scopeOrdered`.
7. [`ContactMessage`](file:///d:/laragon/www/eng-abdulrahman-portfolio/app/Models/ContactMessage.php) (`contact_messages`):
    - Represents contact messages, project inquiries, and job offers (the duplicate legacy `Message` model was permanently removed).
    - Scopes: `scopeOfType`, `scopeWithStatus`, `scopeUnread`, `scopeOrdered`.
8. [`Testimonial`](file:///d:/laragon/www/eng-abdulrahman-portfolio/app/Models/Testimonial.php) (`testimonials`):
    - Represents client reviews and ratings with an optional `project()` relationship.
9. [`Category`](file:///d:/laragon/www/eng-abdulrahman-portfolio/app/Models/Category.php) (`categories`) & [`Blog`](file:///d:/laragon/www/eng-abdulrahman-portfolio/app/Models/Blog.php) (`blogs`):
    - Bilingual technical categories and articles (with `Blog::status` cast to [`BlogStatusEnum`](file:///d:/laragon/www/eng-abdulrahman-portfolio/app/Enums/BlogStatusEnum.php)).
10. [`Faq`](file:///d:/laragon/www/eng-abdulrahman-portfolio/app/Models/Faq.php) (`faqs`) & [`Stat`](file:///d:/laragon/www/eng-abdulrahman-portfolio/app/Models/Stat.php) (`stats`):
    - Frequently asked questions and portfolio numeric statistics.
11. [`User`](file:///d:/laragon/www/eng-abdulrahman-portfolio/app/Models/User.php), [`Role`](file:///d:/laragon/www/eng-abdulrahman-portfolio/app/Models/Role.php), [`Permission`](file:///d:/laragon/www/eng-abdulrahman-portfolio/app/Models/Permission.php):
    - Admin user, role, and permission management on the `admin` guard.

---

## 6. Work Log & Architectural Changelog

### Phase 1 - Foundation, Legacy Cleanup & Base Repository Architecture — Completed ✅

1. **Documented Mandatory Architectural Rules in `AGENTS.md`:**
    - Established SOLID principles, `declare(strict_types=1)`, Enums, Repository Pattern, Service Layer, Pragmatic DTOs, full English documentation standards, and removed all secret keys from documentation.
2. **Complete Legacy Cleanup:**
    - Removed all legacy clinic/tourism template models, services, controllers, jobs, ViewModels, FormRequests, Resources, and migrations, along with standalone `Privacypolicy`, `Termsandcondition`, `About`, and `Contact` modules in preparation for consolidating profile and contact data into `Settings`.
3. **Cleaned Up Helpers, Middleware & Routes:**
    - Rewrote [`app/Helpers/HelperFunctions.php`](file:///d:/laragon/www/eng-abdulrahman-portfolio/app/Helpers/HelperFunctions.php) with `strict_types=1` and removed all legacy hotel and airport helper functions.
    - Updated [`app/Http/Middleware/ApiSetting.php`](file:///d:/laragon/www/eng-abdulrahman-portfolio/app/Http/Middleware/ApiSetting.php) to permanently remove the hardcoded `x-api-key` check, keeping only API locale resolution (`ar`/`en`) from the `Accept-Language` header.
    - Cleaned up [`routes/web.php`](file:///d:/laragon/www/eng-abdulrahman-portfolio/routes/web.php), [`routes/admin.php`](file:///d:/laragon/www/eng-abdulrahman-portfolio/routes/admin.php), and [`routes/api.php`](file:///d:/laragon/www/eng-abdulrahman-portfolio/routes/api.php), adding rate limiting (`throttle:5,1`) to message submission.
4. **Established Repository Pattern Infrastructure, Laravel Pint & Tests:**
    - Created [`BaseRepositoryInterface`](file:///d:/laragon/www/eng-abdulrahman-portfolio/app/Repositories/Contracts/BaseRepositoryInterface.php), [`BaseRepository`](file:///d:/laragon/www/eng-abdulrahman-portfolio/app/Repositories/Eloquent/BaseRepository.php), and [`RepositoryServiceProvider`](file:///d:/laragon/www/eng-abdulrahman-portfolio/app/Providers/RepositoryServiceProvider.php).
    - Configured [`pint.json`](file:///d:/laragon/www/eng-abdulrahman-portfolio/pint.json) and created [`ArchitectureFoundationTest`](file:///d:/laragon/www/eng-abdulrahman-portfolio/tests/Feature/ArchitectureFoundationTest.php).

### Phase 2 - Enums, Clean Migrations, Domain Models, Factories, Seeders & Schema Tests — Completed ✅

1. **Created 9 PHP 8.3 Backed Enums in `app/Enums/` with Translation Files (`resources/lang/{ar,en}/enums.php`):**
    - Every Enum supports `label()`, `color()`, `values()`, and `options()`.
2. **Rebuilt All Migrations Cleanly with Full Indexing:**
    - Created `settings`, `categories`, `technologies`, `projects`, `project_technology`, `experiences`, `experience_technology`, `credentials`, `services`, `testimonials`, `blogs`, `contact_messages`, `faqs`, `stats`, and `media` tables with all foreign keys and indexes.
3. **Built & Updated All Portfolio Models in `app/Models/` and Factories in `database/factories/`:**
    - Bound casts to Enums, documented relationships and Local Scopes with English PHPDoc, and enabled `HasTranslations` and `InteractsWithMedia`.
4. **Built Rich Seeders with Eng. Abdelrahman Abu Eisha's Data (`UserSeeder`, `RoleSeeder`, `SettingSeeder`, `PortfolioSeeder`), Ran `migrate:fresh --seed`, and Verified with `PortfolioDomainSchemaTest`.**

### Phase 3 - Dynamic Settings Engine & Auth/Frontend Test Suite — Completed ✅

1. **Cleaned Up Legacy Laravel Breeze Tests & Added Real Authentication Tests (`AdminAuthenticationTest`):**
    - Removed `tests/Feature/Auth/`, `tests/Feature/ProfileTest.php`, `tests/Feature/ExampleTest.php`, and `tests/Unit/ExampleTest.php`.
    - Created [`tests/Feature/Admin/AdminAuthenticationTest.php`](file:///d:/laragon/www/eng-abdulrahman-portfolio/tests/Feature/Admin/AdminAuthenticationTest.php) verifying `/admin/login`, login/logout on the `admin` guard, permission enforcement (`403`), and frontend homepage rendering (`/ar` and `/en`).
2. **Consolidated `ContactMessage` & Added `BlogStatusEnum`:**
    - Permanently removed the duplicate `app/Models/Message.php` and updated all controllers to use [`ContactMessage`](file:///d:/laragon/www/eng-abdulrahman-portfolio/app/Models/ContactMessage.php).
    - Created [`app/Enums/BlogStatusEnum.php`](file:///d:/laragon/www/eng-abdulrahman-portfolio/app/Enums/BlogStatusEnum.php) and bound it to the [`Blog`](file:///d:/laragon/www/eng-abdulrahman-portfolio/app/Models/Blog.php) model.
3. **Built the Complete Dynamic Settings Engine:**
    - Created [`SettingKeyEnum`](file:///d:/laragon/www/eng-abdulrahman-portfolio/app/Enums/SettingKeyEnum.php) as the single source of truth (`group()`, `type()`, `isTranslatable()`, `default()`, `defaultForLocale()`).
    - Created [`SettingRepositoryInterface`](file:///d:/laragon/www/eng-abdulrahman-portfolio/app/Repositories/Contracts/SettingRepositoryInterface.php), [`EloquentSettingRepository`](file:///d:/laragon/www/eng-abdulrahman-portfolio/app/Repositories/Eloquent/EloquentSettingRepository.php), [`SettingUpdateData`](file:///d:/laragon/www/eng-abdulrahman-portfolio/app/DTOs/SettingUpdateData.php) DTO, [`SettingObserver`](file:///d:/laragon/www/eng-abdulrahman-portfolio/app/Observers/SettingObserver.php), and [`SettingService`](file:///d:/laragon/www/eng-abdulrahman-portfolio/app/Services/SettingService.php) with permanent caching under `portfolio.settings`.
    - Created [`UpdateSettingRequest`](file:///d:/laragon/www/eng-abdulrahman-portfolio/app/Http/Requests/Admin/Setting/UpdateSettingRequest.php), updated [`SettingController`](file:///d:/laragon/www/eng-abdulrahman-portfolio/app/Http/Controllers/Admin/SettingController.php) and the responsive 7-tab view [`resources/views/admin/pages/setting/index.blade.php`](file:///d:/laragon/www/eng-abdulrahman-portfolio/resources/views/admin/pages/setting/index.blade.php), and added [`SettingServiceTest`](file:///d:/laragon/www/eng-abdulrahman-portfolio/tests/Feature/SettingServiceTest.php).

### Phase 4 - Core Portfolio Repositories, Services, DTOs, Policies & FormRequests — Completed ✅

1. **Built the Repository Layer (11 Domain Repositories + Interfaces) & Registered Them in [`RepositoryServiceProvider`](file:///d:/laragon/www/eng-abdulrahman-portfolio/app/Providers/RepositoryServiceProvider.php):**
    - Contracts in `app/Repositories/Contracts/`: [`SluggableRepositoryInterface`](file:///d:/laragon/www/eng-abdulrahman-portfolio/app/Repositories/Contracts/SluggableRepositoryInterface.php), [`ProjectRepositoryInterface`](file:///d:/laragon/www/eng-abdulrahman-portfolio/app/Repositories/Contracts/ProjectRepositoryInterface.php), [`TechnologyRepositoryInterface`](file:///d:/laragon/www/eng-abdulrahman-portfolio/app/Repositories/Contracts/TechnologyRepositoryInterface.php), [`ExperienceRepositoryInterface`](file:///d:/laragon/www/eng-abdulrahman-portfolio/app/Repositories/Contracts/ExperienceRepositoryInterface.php), [`CredentialRepositoryInterface`](file:///d:/laragon/www/eng-abdulrahman-portfolio/app/Repositories/Contracts/CredentialRepositoryInterface.php), [`ServiceRepositoryInterface`](file:///d:/laragon/www/eng-abdulrahman-portfolio/app/Repositories/Contracts/ServiceRepositoryInterface.php), [`TestimonialRepositoryInterface`](file:///d:/laragon/www/eng-abdulrahman-portfolio/app/Repositories/Contracts/TestimonialRepositoryInterface.php), [`CategoryRepositoryInterface`](file:///d:/laragon/www/eng-abdulrahman-portfolio/app/Repositories/Contracts/CategoryRepositoryInterface.php), [`BlogRepositoryInterface`](file:///d:/laragon/www/eng-abdulrahman-portfolio/app/Repositories/Contracts/BlogRepositoryInterface.php), [`ContactMessageRepositoryInterface`](file:///d:/laragon/www/eng-abdulrahman-portfolio/app/Repositories/Contracts/ContactMessageRepositoryInterface.php), [`FaqRepositoryInterface`](file:///d:/laragon/www/eng-abdulrahman-portfolio/app/Repositories/Contracts/FaqRepositoryInterface.php), and [`StatRepositoryInterface`](file:///d:/laragon/www/eng-abdulrahman-portfolio/app/Repositories/Contracts/StatRepositoryInterface.php).
    - Implementations in `app/Repositories/Eloquent/`: custom queries (`getPublished`, `getFeatured`, `findBySlugWithRelations`, `getRelated`, `paginateForAdmin`...) with full eager loading to prevent `N+1` query issues.
2. **Created Pragmatic Readonly DTOs for Complex Modules:**
    - [`ProjectData`](file:///d:/laragon/www/eng-abdulrahman-portfolio/app/DTOs/ProjectData.php) (for projects, case studies, technology syncing, cover images, and galleries) and [`ContactMessageData`](file:///d:/laragon/www/eng-abdulrahman-portfolio/app/DTOs/ContactMessageData.php) (for contact messages and project inquiries).
3. **Built the Service Layer (11 Domain Services + Support Services):**
    - Created [`PortfolioCache`](file:///d:/laragon/www/eng-abdulrahman-portfolio/app/Services/Support/PortfolioCache.php) (versioned caching for automatic cache invalidation without relying on cache tags) and [`SlugGenerator`](file:///d:/laragon/www/eng-abdulrahman-portfolio/app/Services/Support/SlugGenerator.php) (unique slug generation).
    - Created [`ProjectService`](file:///d:/laragon/www/eng-abdulrahman-portfolio/app/Services/ProjectService.php), [`TechnologyService`](file:///d:/laragon/www/eng-abdulrahman-portfolio/app/Services/TechnologyService.php), [`ExperienceService`](file:///d:/laragon/www/eng-abdulrahman-portfolio/app/Services/ExperienceService.php), [`CredentialService`](file:///d:/laragon/www/eng-abdulrahman-portfolio/app/Services/CredentialService.php), [`ServiceCatalogService`](file:///d:/laragon/www/eng-abdulrahman-portfolio/app/Services/ServiceCatalogService.php), [`TestimonialService`](file:///d:/laragon/www/eng-abdulrahman-portfolio/app/Services/TestimonialService.php), [`CategoryService`](file:///d:/laragon/www/eng-abdulrahman-portfolio/app/Services/CategoryService.php), [`BlogService`](file:///d:/laragon/www/eng-abdulrahman-portfolio/app/Services/BlogService.php), [`ContactMessageService`](file:///d:/laragon/www/eng-abdulrahman-portfolio/app/Services/ContactMessageService.php), [`FaqService`](file:///d:/laragon/www/eng-abdulrahman-portfolio/app/Services/FaqService.php), and [`StatService`](file:///d:/laragon/www/eng-abdulrahman-portfolio/app/Services/StatService.php) with interface injection, `DB::transaction` management, media uploads, and reordering (`reorder`).
4. **Built Policies & Bound Them to the `admin` Guard in [`AuthServiceProvider`](file:///d:/laragon/www/eng-abdulrahman-portfolio/app/Providers/AuthServiceProvider.php):**
    - Created [`BaseAdminPolicy`](file:///d:/laragon/www/eng-abdulrahman-portfolio/app/Policies/BaseAdminPolicy.php) and 12 domain policies (`ProjectPolicy`, `TechnologyPolicy`, `ExperiencePolicy`, `CredentialPolicy`, `ServicePolicy`, `TestimonialPolicy`, `CategoryPolicy`, `BlogPolicy`, `ContactMessagePolicy`, `FaqPolicy`, `StatPolicy`, `SettingPolicy`).
5. **Built Bilingual `Store`/`Update` FormRequest Validation Classes:**
    - Created [`BasePortfolioFormRequest`](file:///d:/laragon/www/eng-abdulrahman-portfolio/app/Http/Requests/BasePortfolioFormRequest.php) with Arabic and English validation messages (`resources/lang/{ar,en}/portfolio_validation.php`) and dedicated `Store*Request` and `Update*Request` classes for each module.
6. **Added Comprehensive Phase 4 Tests in [`PortfolioCoreServicesTest`](file:///d:/laragon/www/eng-abdulrahman-portfolio/tests/Feature/PortfolioCoreServicesTest.php).**

### Phase 5A - ServiceCatalogService Rename & Admin Controllers, ViewModels & Views for Projects, Technologies & Experiences — Completed ✅

1. **Renamed `ServiceService` to [`ServiceCatalogService`](file:///d:/laragon/www/eng-abdulrahman-portfolio/app/Services/ServiceCatalogService.php) and Permanently Removed the Old File.**
2. **Created ViewModels in `app/ViewModels/`:**
    - [`ProjectViewModel`](file:///d:/laragon/www/eng-abdulrahman-portfolio/app/ViewModels/ProjectViewModel.php), [`TechnologyViewModel`](file:///d:/laragon/www/eng-abdulrahman-portfolio/app/ViewModels/TechnologyViewModel.php), and [`ExperienceViewModel`](file:///d:/laragon/www/eng-abdulrahman-portfolio/app/ViewModels/ExperienceViewModel.php).
3. **Created Thin Admin Controllers in `app/Http/Controllers/Admin/` & Registered Routes in [`routes/admin.php`](file:///d:/laragon/www/eng-abdulrahman-portfolio/routes/admin.php):**
    - [`ProjectController`](file:///d:/laragon/www/eng-abdulrahman-portfolio/app/Http/Controllers/Admin/ProjectController.php), [`TechnologyController`](file:///d:/laragon/www/eng-abdulrahman-portfolio/app/Http/Controllers/Admin/TechnologyController.php), and [`ExperienceController`](file:///d:/laragon/www/eng-abdulrahman-portfolio/app/Http/Controllers/Admin/ExperienceController.php).
4. **Created Metronic 8 Admin Dashboard Templates (`index`, `form`, `show`, `buttons`, `reorder`):**
    - `resources/views/admin/pages/project/`, `resources/views/admin/pages/technology/`, and `resources/views/admin/pages/experience/`.
5. **Added Phase 5A Tests in [`AdminPhase5AControllersTest`](file:///d:/laragon/www/eng-abdulrahman-portfolio/tests/Feature/Admin/AdminPhase5AControllersTest.php).**

### Phase 5B - Separate Test Database & Admin Controllers, ViewModels & Views for Credentials, Services, Testimonials, Categories, Blogs, FAQs, Stats & ContactMessages — Completed ✅

1. **Isolated Test Database in [`phpunit.xml`](file:///d:/laragon/www/eng-abdulrahman-portfolio/phpunit.xml):**
    - Created and configured a dedicated test database (`eng_abdulrahman_portfolio_test`) so running `php artisan test` (with `RefreshDatabase`) never touches the development database (`eng_abdulrahman_portfolio`).
2. **Created & Updated ViewModels in `app/ViewModels/`:**
    - [`CredentialViewModel`](file:///d:/laragon/www/eng-abdulrahman-portfolio/app/ViewModels/CredentialViewModel.php), [`ServiceViewModel`](file:///d:/laragon/www/eng-abdulrahman-portfolio/app/ViewModels/ServiceViewModel.php), [`TestimonialViewModel`](file:///d:/laragon/www/eng-abdulrahman-portfolio/app/ViewModels/TestimonialViewModel.php) (with a projects list for optional linking), [`CategoryViewModel`](file:///d:/laragon/www/eng-abdulrahman-portfolio/app/ViewModels/CategoryViewModel.php), [`BlogViewModel`](file:///d:/laragon/www/eng-abdulrahman-portfolio/app/ViewModels/BlogViewModel.php) (with categories and article statuses from `BlogStatusEnum`), [`FaqViewModel`](file:///d:/laragon/www/eng-abdulrahman-portfolio/app/ViewModels/FaqViewModel.php), and [`StatViewModel`](file:///d:/laragon/www/eng-abdulrahman-portfolio/app/ViewModels/StatViewModel.php).
3. **Created & Updated Thin Admin Controllers for All 8 Modules & Registered Routes in [`routes/admin.php`](file:///d:/laragon/www/eng-abdulrahman-portfolio/routes/admin.php):**
    - [`CredentialController`](file:///d:/laragon/www/eng-abdulrahman-portfolio/app/Http/Controllers/Admin/CredentialController.php), [`ServiceController`](file:///d:/laragon/www/eng-abdulrahman-portfolio/app/Http/Controllers/Admin/ServiceController.php) (injects [`ServiceCatalogService`](file:///d:/laragon/www/eng-abdulrahman-portfolio/app/Services/ServiceCatalogService.php)), [`TestimonialController`](file:///d:/laragon/www/eng-abdulrahman-portfolio/app/Http/Controllers/Admin/TestimonialController.php), [`CategoryController`](file:///d:/laragon/www/eng-abdulrahman-portfolio/app/Http/Controllers/Admin/CategoryController.php), [`BlogController`](file:///d:/laragon/www/eng-abdulrahman-portfolio/app/Http/Controllers/Admin/BlogController.php), [`FaqController`](file:///d:/laragon/www/eng-abdulrahman-portfolio/app/Http/Controllers/Admin/FaqController.php), [`StatController`](file:///d:/laragon/www/eng-abdulrahman-portfolio/app/Http/Controllers/Admin/StatController.php), and [`MessageController`](file:///d:/laragon/www/eng-abdulrahman-portfolio/app/Http/Controllers/Admin/MessageController.php) (read-only + automatically marks messages as read on detail view + status & admin notes updates + type and status filters).
4. **Created & Updated Metronic 8 Admin Templates (`index`, `form`, `show`, `buttons`, `reorder` where applicable) & Updated Translation Files ([`resources/lang/ar/all.php`](file:///d:/laragon/www/eng-abdulrahman-portfolio/resources/lang/ar/all.php) and [`resources/lang/en/all.php`](file:///d:/laragon/www/eng-abdulrahman-portfolio/resources/lang/en/all.php)):**
    - `resources/views/admin/pages/credential/`, `resources/views/admin/pages/service/`, `resources/views/admin/pages/testimonial/`, `resources/views/admin/pages/category/`, `resources/views/admin/pages/blog/` (with `ar`/`en` tabs, cover image, category, `BlogStatusEnum`, and publish date), `resources/views/admin/pages/faq/`, `resources/views/admin/pages/stat/`, and `resources/views/admin/pages/message/`.
5. **Added Comprehensive Phase 5B Tests in [`AdminPhase5BControllersTest`](file:///d:/laragon/www/eng-abdulrahman-portfolio/tests/Feature/Admin/AdminPhase5BControllersTest.php).**

### Phase 5C - DashboardStatisticsService, Permission-Aware Sidebar, Custom RTL/LTR CSS & Full Responsive Bilingual Admin UI — Completed ✅

1. **Built [`DashboardStatisticsService`](file:///d:/laragon/www/eng-abdulrahman-portfolio/app/Services/DashboardStatisticsService.php) & Updated Thin [`DashboardController`](file:///d:/laragon/www/eng-abdulrahman-portfolio/app/Http/Controllers/Admin/DashboardController.php) (Zero Queries in Blade):**
    - Added `getLatestForAdmin()` to [`ProjectRepositoryInterface`](file:///d:/laragon/www/eng-abdulrahman-portfolio/app/Repositories/Contracts/ProjectRepositoryInterface.php) / [`EloquentProjectRepository`](file:///d:/laragon/www/eng-abdulrahman-portfolio/app/Repositories/Eloquent/EloquentProjectRepository.php) and `countByLastMonths()` to [`ContactMessageRepositoryInterface`](file:///d:/laragon/www/eng-abdulrahman-portfolio/app/Repositories/Contracts/ContactMessageRepositoryInterface.php) / [`EloquentContactMessageRepository`](file:///d:/laragon/www/eng-abdulrahman-portfolio/app/Repositories/Eloquent/EloquentContactMessageRepository.php).
    - Aggregated KPI cards (`Projects`, `Technologies`, `Experiences`, `Blogs`, `Unread Contact Messages`, `Services`, `Credentials`, `Testimonials`), latest projects, latest messages, and a 6-month messages chart in [`resources/views/admin/index.blade.php`](file:///d:/laragon/www/eng-abdulrahman-portfolio/resources/views/admin/index.blade.php).
2. **Permission-Aware Sidebar ([`resources/views/admin/layouts/includes/aside.blade.php`](file:///d:/laragon/www/eng-abdulrahman-portfolio/resources/views/admin/layouts/includes/aside.blade.php)):**
    - Logically grouped modules into 5 sections (`Portfolio`, `Content`, `Inbox`, `Settings`, `Administration`), displaying only items and sections authorized for the current admin (`can('...', 'admin')`).
    - Shared the unread messages badge counter (`$sidebarUnreadMessagesCount`) via a View Composer in [`AppServiceProvider`](file:///d:/laragon/www/eng-abdulrahman-portfolio/app/Providers/AppServiceProvider.php) and updated `activeLink()` in [`HelperFunctions.php`](file:///d:/laragon/www/eng-abdulrahman-portfolio/app/Helpers/HelperFunctions.php) for accurate active states.
3. **Organized Custom Admin CSS & Removed Legacy Template References:**
    - Created [`dashboard-common.css`](file:///d:/laragon/www/eng-abdulrahman-portfolio/public/dashboard/assets/css/dashboard-common.css), [`dashboard-rtl.css`](file:///d:/laragon/www/eng-abdulrahman-portfolio/public/dashboard/assets/css/dashboard-rtl.css), and [`dashboard-ltr.css`](file:///d:/laragon/www/eng-abdulrahman-portfolio/public/dashboard/assets/css/dashboard-ltr.css), removing the legacy `custom.css` and `custom_ar.css`.
    - Cleaned up [`app.blade.php`](file:///d:/laragon/www/eng-abdulrahman-portfolio/resources/views/admin/layouts/app.blade.php), [`header.blade.php`](file:///d:/laragon/www/eng-abdulrahman-portfolio/resources/views/admin/layouts/includes/header.blade.php), [`footer.blade.php`](file:///d:/laragon/www/eng-abdulrahman-portfolio/resources/views/admin/layouts/includes/footer.blade.php), [`master.blade.php`](file:///d:/laragon/www/eng-abdulrahman-portfolio/resources/views/admin/layouts/master.blade.php), and [`login.blade.php`](file:///d:/laragon/www/eng-abdulrahman-portfolio/resources/views/admin/auth/login.blade.php) with full bilingual (`ar`/`en`) switching and responsive support, and removed unused legacy clinic/tourism view folders (`about`, `banner`, `client`, `contact`, `gallery`, `news`, `termsandcondition`).
4. **Added Comprehensive Phase 5C Tests in [`AdminDashboardTest`](file:///d:/laragon/www/eng-abdulrahman-portfolio/tests/Feature/Admin/AdminDashboardTest.php).**
