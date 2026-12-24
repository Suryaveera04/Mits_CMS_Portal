# MITS CMS Portal — Complete Project Context

> **Purpose of this document:** This file is the single source of truth for any AI model, developer, or collaborator continuing work on this project. Read this fully before making any changes.

---

## 1. What This Project Is

**MITS CMS Portal** is a role-based Content Management System built for **Madanapalle Institute of Technology & Science (MITS)**. It allows faculty and HODs to manage, submit, and approve department content including faculty profiles, events, MoUs, news, achievements, patents, publications, placements, student projects, subjects, and trending social media content.

The system has two layers:
- A **React frontend** (SPA) hosted on cPanel or Netlify
- A **PHP + MySQL backend** hosted on cPanel (`mits-cms.freedev.app`)

---

## 2. Tech Stack

### Frontend
| Item | Detail |
|---|---|
| Framework | React 19 (Vite 8) |
| Routing | React Router DOM v7 |
| Icons | Lucide React v1.7 |
| Drag & Drop | @dnd-kit/core, @dnd-kit/sortable |
| Styling | CSS Modules (per-component `.module.css` files) + global `index.css` |
| Font | Inter (Google Fonts) |
| State | React Context API (no Redux) |
| Build | `npm run build` → outputs to `dist/` |
| Deploy | Upload `dist/` contents to cPanel `public_html` |

### Backend
| Item | Detail |
|---|---|
| Language | PHP 8+ |
| Database | MySQL (via cPanel phpMyAdmin) |
| Auth | JWT tokens (custom `jwt_utils.php`) |
| API Style | REST-like PHP endpoints, each a single `.php` file |
| CORS | Handled in `cors.php`, included at top of every endpoint |
| Hosting | cPanel shared hosting at `mits-cms.freedev.app` |

### Environment
- Frontend env: `VITE_API_BASE_URL` set in `.env` files
- In dev: Vite proxies `/backend` → `https://mits-cms.freedev.app`
- In production: direct calls to `https://mits-cms.freedev.app/backend/`

---

## 3. User Roles

There are exactly **3 roles** in this system:

| Role | Access |
|---|---|
| `FACULTY` | Own profile builder, own submissions view |
| `HOD` | All FACULTY access + approvals board + faculty list + content studio + trending |
| `ADMIN` | All HOD access + cross-department view of everything |

Role is stored in `localStorage` as part of the `user` object after login. JWT token is also stored in `localStorage` under key `token`.

---

## 4. Project Folder Structure

```
MITS-CMS-Portal-main/
├── backend/                        ← PHP API (deployed to cPanel)
│   ├── public_api/                 ← Public-facing read-only API (no auth)
│   │   ├── cors.php
│   │   ├── events.php
│   │   ├── mous.php
│   │   ├── news.php
│   │   ├── achievements.php
│   │   ├── patents.php
│   │   ├── publications.php
│   │   ├── placements.php
│   │   ├── projects.php
│   │   └── db.php
│   ├── cors.php                    ← CORS headers (included in every endpoint)
│   ├── db.php                      ← MySQL PDO connection
│   ├── config.php                  ← DB credentials
│   ├── jwt_utils.php               ← JWT encode/decode helpers
│   ├── auth_middleware.php         ← Validates Bearer token on protected routes
│   ├── login.php                   ← POST: username + password + role → JWT
│   ├── get_faculty.php             ← GET: all faculty users
│   ├── get_profile.php             ← GET: faculty profile by ID
│   ├── save_profile.php            ← POST: save/update faculty profile
│   ├── get_submissions.php         ← GET: all approval submissions
│   ├── create_submission.php       ← POST: create new submission
│   ├── update_submission.php       ← POST: approve/reject submission
│   ├── get_events.php              ← GET: events list
│   ├── save_event.php              ← POST: create/update event
│   ├── get_mous.php                ← GET: MoUs list
│   ├── save_mou.php                ← POST: create/update MoU
│   ├── get_news.php                ← GET: news list
│   ├── save_news.php               ← POST: create/update news
│   ├── get_trending.php            ← GET: trending content list
│   ├── save_trending.php           ← POST: create/update trending
│   ├── get_achievements.php        ← GET: achievements
│   ├── save_achievement.php        ← POST: create/update achievement
│   ├── get_patents.php             ← GET: patents
│   ├── save_patent.php             ← POST: create/update patent
│   ├── get_publications.php        ← GET: publications
│   ├── save_publication.php        ← POST: create/update publication
│   ├── get_placements.php          ← GET: placements/training
│   ├── save_placement.php          ← POST: create/update placement
│   ├── get_projects.php            ← GET: student projects
│   ├── save_project.php            ← POST: create/update project
│   ├── get_subjects.php            ← GET: subjects/curriculum
│   ├── save_subject.php            ← POST: create/update subject
│   ├── delete_content.php          ← POST: delete any content type by id+type
│   ├── update_user.php             ← POST: update faculty login record
│   ├── upload_avatar.php           ← POST: upload faculty avatar image
│   ├── get_avatar.php              ← GET: fetch avatar by faculty ID
│   └── get_content_image.php       ← GET: fetch uploaded content image
│
├── src/                            ← React frontend source
│   ├── main.jsx                    ← React DOM entry point
│   ├── App.jsx                     ← Router + providers wrapper
│   ├── index.css                   ← Global CSS tokens & resets
│   │
│   ├── context/
│   │   ├── AuthContext.jsx         ← Auth state: user, login(), logout(), updateUser()
│   │   ├── useAuth.js              ← useAuth() hook export
│   │   └── DataContext.jsx         ← ALL app data: events, trending, profile, submissions etc.
│   │
│   ├── services/
│   │   └── api.js                  ← All fetch calls to backend, grouped by resource
│   │
│   ├── hooks/
│   │   └── useLocalDraft.js        ← Saves form drafts to localStorage
│   │
│   ├── constants/
│   │   └── departments.js          ← Array of { code, name } for all MITS departments
│   │
│   ├── components/
│   │   ├── Layout/
│   │   │   ├── Layout.jsx          ← Sidebar + topbar shell wrapping all pages
│   │   │   └── Layout.module.css
│   │   └── common/
│   │       ├── UI.jsx              ← Reusable: Button, Input, FormField, Badge, PageHeader, EmptyState, useToast, ToastProvider
│   │       ├── Common.module.css
│   │       ├── Avatar.jsx          ← Faculty avatar display + upload
│   │       ├── Avatar.module.css
│   │       ├── ImageUploader.jsx   ← Multi-image upload with preview
│   │       ├── ImageUploader.module.css
│   │       ├── RichTextEditor.jsx  ← Basic rich text (bold, italic, lists, headings)
│   │       ├── RichTextEditor.module.css
│   │       ├── ProfileComparisonModal.jsx   ← HOD view: old vs new profile diff
│   │       └── ProfileComparisonModal.module.css
│   │
│   └── pages/
│       ├── Login.jsx               ← Login page (role selector + form)
│       ├── Dashboard.jsx           ← Role-based redirect hub
│       │
│       ├── Admin/                  ← HOD + ADMIN pages
│       │   ├── ContentStudio.jsx   ← Browse/search/filter/delete all content types
│       │   ├── ContentStudio.module.css
│       │   ├── ContentEditor.jsx   ← Create/edit content with live preview panel
│       │   ├── ContentEditor.module.css
│       │   ├── EventReportForm.jsx         ← 10-section collapsible event form
│       │   ├── EventReportForm.module.css
│       │   ├── MoUReportForm.jsx           ← 8-section MoU form
│       │   ├── MoUReportForm.module.css
│       │   ├── NewsReportForm.jsx          ← News article form
│       │   ├── NewsReportForm.module.css
│       │   ├── ContentTrendingForm.jsx     ← Trending reel/short form
│       │   ├── ContentTrendingForm.module.css
│       │   ├── AchievementsForm.jsx        ← Achievement entry form
│       │   ├── PatentsForm.jsx             ← Patent entry form
│       │   ├── PublicationsForm.jsx        ← Publication entry form
│       │   ├── PlacementsForm.jsx          ← Placement/training form
│       │   ├── StudentProjectsForm.jsx     ← Student project form
│       │   ├── SubjectsForm.jsx            ← Subject/curriculum form
│       │   ├── SubjectsCurriculum.jsx      ← Curriculum table view
│       │   ├── SubjectsCurriculum.module.css
│       │   ├── AdminDashboard.jsx
│       │   ├── AdminDashboard.module.css
│       │   ├── HodLogin.jsx
│       │   └── ModernForm.module.css
│       │
│       ├── Faculty/
│       │   ├── ProfileBuilder.jsx   ← Multi-section faculty profile editor
│       │   ├── ProfileBuilder.module.css
│       │   ├── ProfileView.jsx      ← Read-only faculty profile display
│       │   └── ProfileView.module.css
│       │
│       ├── HOD/
│       │   ├── HODDashboard.jsx     ← HOD stats + quick actions
│       │   ├── HODDashboard.module.css
│       │   ├── ApprovalsBoard.jsx   ← Pending submissions, approve/reject with comments
│       │   ├── ApprovalsBoard.module.css
│       │   ├── FacultyList.jsx      ← Department faculty list with profile status
│       │   ├── FacultyList.module.css
│       │   ├── HODProfileView.jsx   ← HOD's own profile view
│       │   ├── Trending.jsx         ← View/manage trending content
│       │   └── Trending.module.css
│       │
│       └── Shared/
│           ├── MySubmissions.jsx    ← Faculty: view own submission history + status
│           ├── MySubmissions.module.css
│           └── FacultyProfileModal.jsx  ← HOD: click faculty → full profile modal
│
├── public/
│   ├── favicon.svg
│   └── icons.svg
│
├── dist/                           ← Build output (upload this to cPanel public_html)
├── .env.example                    ← Template for environment variables
├── .env.production                 ← Production env (VITE_API_BASE_URL)
├── vite.config.js                  ← Vite config with dev proxy to backend
├── package.json
├── netlify.toml                    ← Netlify deploy config (publish=dist, SPA redirect)
└── PROJECT_CONTEXT.md              ← THIS FILE
```

---

## 5. Key Architecture Decisions

### 5.1 Context Pattern
All data lives in two React Contexts:
- **AuthContext** — current user object (`id`, `name`, `role`, `department`, `avatar`, `email`, `designation`)
- **DataContext** — all fetched data arrays + CRUD functions for every content type

Every page imports `useAuth()` and `useData()`. There is no Redux, no Zustand, no external state library.

### 5.2 API Layer (`src/services/api.js`)
- Single file exports one object per resource: `eventsAPI`, `mousAPI`, `newsAPI`, `trendingAPI`, `achievementsAPI`, `patentsAPI`, `publicationsAPI`, `placementsAPI`, `projectsAPI`, `subjectsAPI`, `profileAPI`, `submissionsAPI`, `facultyAPI`
- Each object has: `getAll()`, `create(data)`, `update(id, data)`, `remove(id)`
- JWT token is auto-appended as `Authorization: Bearer <token>` header AND as `?token=<token>` query param (fallback for hosts that strip headers)
- Base URL: `import.meta.env.VITE_API_BASE_URL || "/backend"`

### 5.3 Events / MoUs / News Share One Array
In `DataContext`, events, MoUs, and news are all stored in the same `events` state array. Each item has a `type` field: `"Event"`, `"MoU"`, or `"News"`. This is why `ContentStudio` filters by `e.type === tabMeta.type`.

### 5.4 Profile System
- Faculty profiles are multi-section objects stored in a `faculty_profiles` MySQL table as JSON blobs
- A profile goes through: `Draft` → `Pending` (submitted) → `Approved` or `Rejected`
- When submitted, a **submission record** is created in `submissions` table with full profile snapshot
- HOD sees the diff (`ProfileComparisonModal`) and can approve/reject with comments
- On approval, the profile snapshot is written back to `faculty_profiles` with status `Approved`

### 5.5 Content Studio vs Content Editor
- **ContentStudio** (`/content`) — browse, filter, search, preview (ViewModal), delete all content types across tabs
- **ContentEditor** (`/content/edit?type=X&id=Y`) — create or edit a single content item using a full form + **live preview panel**

### 5.6 Live Preview Panel (ContentEditor)
The right-side `PreviewPanel` in `ContentEditor` receives live `data` from `onPreviewChange` prop passed to each form. It renders a **full document-style preview** (not a card thumbnail) with:
- Hero image if available
- Type badge + status chip
- All section data in labelled rows (`PreviewInfoRow`)
- Person cards with avatar circles
- Gallery grids
- Rich text sections
- Pulsing green "Live" indicator
- Width: `420px`, sticky with `max-height: calc(100vh - 40px)` and internal scroll
- Breaks to single column below `1280px`

Three full preview variants exist:
- `EventFullPreview` — events with resource persons, coordinators, budget, photos
- `MoUFullPreview` — MoUs with coordinators (internal/external), benefits, implementation
- `NewsFullPreview` — news with summary, full article, gallery
- `GenericFullPreview` — all other types (achievements, patents, publications, placements, projects)

---

## 6. Content Types & Their Forms

| Tab in Studio | Type value | Form File | Key Fields |
|---|---|---|---|
| Events | `Event` | `EventReportForm.jsx` | title, eventType, fromDate/toDate, venue, mode, resourcePersons[], coordinators[], participants, budget, poster, geoPhotos[], outcome |
| MoUs | `MoU` | `MoUReportForm.jsx` | title, partnerOrg, orgType, country, startDate/endDate, mouCategory, purpose, scope, objectives, collabAreas[], internalCoordinators[], externalCoordinators[], benefits, signingImages[] |
| News | `News` | `NewsReportForm.jsx` | title, category, date, summary, fullContent (rich), coverImage, gallery[], featured, tags[] |
| Trending | `Trending` | `ContentTrendingForm.jsx` | title, date, reelUrl, coverImage, department |
| Achievements | `Achievement` | `AchievementsForm.jsx` | title, name, achievementType, date, department, pdf |
| Patents | `Patent` | `PatentsForm.jsx` | title, inventors, patentNumber, applicationNumber, filingDate, office |
| Publications | `Publication` | `PublicationsForm.jsx` | title, authors, venue, year, doi, citationCount |
| Placements | `Placement` | `PlacementsForm.jsx` | subtype (Placement/Training), studentName/programTitle, companyName/conductedBy, role, year, rollNumber |
| Projects | `Project` | `StudentProjectsForm.jsx` | title, guide, stack, github, academicYear |
| Subjects | `Subject` | `SubjectsForm.jsx` | name, code, type, credits, faculty, regulation, semester, department |

---

## 7. Approval Workflow

```
Faculty fills form → clicks "Submit"
        ↓
ContentEditor calls DataContext.addEvent/addMou/addNews etc.
        ↓
Data saved to MySQL with status = "Approved" (direct for HOD/ADMIN)
OR
Profile: status = "Pending" → submission record created
        ↓
HOD sees pending items in ApprovalsBoard (/approvals)
        ↓
HOD clicks Approve → updateSubmissionStatus(id, "Approved")
        ↓
Backend updates record status, profile snapshot written back
        ↓
Notification created in AuthContext
```

For **Events/MoUs/News/Trending**: HOD/ADMIN saves directly as `Approved`/`Published`. No separate approval step for content (only profiles go through submission workflow).

---

## 8. Backend PHP Endpoints — Pattern

Every PHP file follows this pattern:
```php
<?php
require_once 'cors.php';      // Sets CORS headers
require_once 'db.php';        // $pdo = PDO connection
require_once 'auth_middleware.php';  // Validates JWT, sets $currentUser

// Handle GET or POST
if ($_SERVER['REQUEST_METHOD'] === 'GET') { ... }
if ($_SERVER['REQUEST_METHOD'] === 'POST') { ... }

echo json_encode(['success' => true, 'data' => $result]);
```

All responses return `{ success: true/false, message: "...", data: ... }`.

IDs in MySQL are integers. Frontend normalizes via `item._id || item.id`.

---

## 9. CSS Design System

All styling uses **CSS Modules** (`.module.css` per component). Global tokens are in `src/index.css`:

```css
--primary: #1E3A8A          /* MITS deep blue */
--primary-light: #2563EB    /* accent blue */
--primary-bg: #EFF6FF       /* light blue bg */
--gray-50 to --gray-900     /* full gray scale */
--font-sans: 'Inter'        /* single font */
--shadow-sm / md / lg / xl  /* shadow scale */
--radius-sm to --radius-full /* border radius scale */
```

Common UI components (`Button`, `Input`, `FormField`, `Badge`, `PageHeader`, `EmptyState`, `useToast`) are all in `src/components/common/UI.jsx`.

---

## 10. Deployment Process

### Every time you change source code:
```bash
# 1. Make changes to src/ files
# 2. Build
npm run build

# 3. Upload dist/ folder contents to cPanel public_html
#    (delete old files first, keep backend/ folder untouched)

# 4. Hard refresh browser: Ctrl+Shift+R
```

### cPanel folder layout (production):
```
public_html/
├── index.html          ← from dist/
├── favicon.svg         ← from dist/
├── icons.svg           ← from dist/
├── assets/             ← from dist/assets/
│   ├── index-[hash].js
│   ├── index-[hash].css
│   └── MITS name-[hash].jpg
└── backend/            ← PHP files (never delete or overwrite these)
    ├── cors.php
    ├── db.php
    ├── config.php
    ├── login.php
    └── ... all other .php files
```

> **CRITICAL:** Never upload `src/` or `node_modules/` to the server. Only upload `dist/` contents and `backend/`.

---

## 11. What Has Been Built (Completed Features)

- [x] JWT-based login with role selector (FACULTY / HOD / ADMIN)
- [x] Microsoft Entra ID (Azure AD) SSO authentication with auto-role detection & account linking modal
- [x] Dual login flow (primary Microsoft Sign-In + fallback static username/password login)
- [x] Role-based route guarding (`GuardedRoute` in `App.jsx`)
- [x] Sidebar + topbar layout with responsive collapse
- [x] Faculty Profile Builder (multi-section: education, research, projects, awards, etc.)
- [x] Profile approval workflow (submit → HOD reviews diff → approve/reject)
- [x] ProfileComparisonModal (side-by-side old vs new profile diff for HOD)
- [x] Content Studio with 10 tabs: Events, MoUs, News, Trending, Achievements, Patents, Publications, Placements, Projects, Subjects
- [x] Content Studio: search, status filter, department filter, stats bar
- [x] Content Studio: ViewModal — full document-style preview of any content item
- [x] ContentEditor with live preview panel (420px sticky sidebar, full document preview)
- [x] Live preview variants: EventFullPreview, MoUFullPreview, NewsFullPreview, GenericFullPreview
- [x] EventReportForm — 10 collapsible sections with progress bar
- [x] MoUReportForm — 8 collapsible sections with auto-computed duration/status
- [x] NewsReportForm — with rich text editor and gallery upload
- [x] ContentTrendingForm — Instagram/YouTube reel content
- [x] AchievementsForm, PatentsForm, PublicationsForm, PlacementsForm, StudentProjectsForm, SubjectsForm
- [x] SubjectsCurriculum — tabular curriculum view per department
- [x] HOD Dashboard with stats
- [x] ApprovalsBoard — pending submissions with approve/reject + comments
- [x] FacultyList — department faculty with profile status indicators
- [x] MySubmissions — faculty submission history
- [x] Avatar upload and display
- [x] ImageUploader component (multi-image, base64 preview)
- [x] RichTextEditor (bold, italic, underline, lists, headings)
- [x] Toast notification system
- [x] Notification bell with unread count
- [x] DataContext — centralised state for all 10+ content types + profile + submissions
- [x] API service layer with JWT auto-injection
- [x] Public API endpoints (no auth required) for external website consumption
- [x] Full MySQL backend with PHP REST endpoints for all content types
- [x] Netlify deployment config (`netlify.toml` with SPA redirect)
- [x] cPanel deployment workflow

---

## 12. Known Patterns & Conventions

- **ID normalization:** Always use `item._id || item.id` — backend returns `_id` in some places and `id` in others
- **Form save pattern:** Every form accepts `{ initial, onSave, onClose, saving, onPreviewChange }` props
- **Preview update:** Every form calls `onPreviewChange?.({ ...form, type: 'XXX' })` inside a `useEffect` watching `form`
- **Tab data:** Events/MoUs/News all live in `events[]` array in DataContext, differentiated by `.type`
- **Status values:** `"Draft"`, `"Pending"`, `"Approved"`, `"Published"`, `"Rejected"`
- **Department filter:** HOD sees only their department; ADMIN sees all
- **Delete:** All content uses single `delete_content.php` endpoint with `{ id, type }` body
- **CSS variable pattern:** Per-component accent colors use CSS custom properties like `--tc` (tab color) and `--acc` (section accent)

---

## 13. Environment Variables

```env
# .env (local development)
VITE_API_BASE_URL=/backend

# .env.production
VITE_API_BASE_URL=https://mits-cms.freedev.app/backend
```

---

## 14. What To Continue / Possible Next Features

The following have been discussed or are natural next steps:

- [ ] HOD can directly edit/delete faculty content from ApprovalsBoard
- [ ] Export content to PDF report format (for NAAC/NBA accreditation)
- [ ] Dashboard analytics charts (events per month, placements graph, etc.)
- [ ] Email notification when submission is approved/rejected
- [ ] Bulk import via Excel/CSV for placements and publications
- [ ] Public-facing website page that reads from `public_api/` endpoints
- [ ] Search across all content types globally
- [ ] Print/share individual preview (the ViewModal or live preview)
- [ ] Mobile responsive improvements for the forms

---

## 15. Quick Reference — File to Edit for Common Tasks

| Task | File(s) to Edit |
|---|---|
| Change login logic | `backend/login.php`, `src/pages/Login.jsx` |
| Add a new content type | `DataContext.jsx`, `api.js`, new Form JSX, `ContentStudio.jsx` (TABS + TAB_META), `ContentEditor.jsx` (TYPE_OPTIONS + form render) |
| Change preview panel layout | `src/pages/Admin/ContentEditor.jsx` (PreviewPanel + sub-components) + `ContentEditor.module.css` |
| Change ViewModal (ContentStudio preview) | `src/pages/Admin/ContentStudio.jsx` (ViewModal + type-specific Preview components) + `ContentStudio.module.css` |
| Change sidebar/topbar | `src/components/Layout/Layout.jsx` + `Layout.module.css` |
| Add a new UI component | `src/components/common/UI.jsx` |
| Change global colors/fonts | `src/index.css` (CSS variables in `:root`) |
| Change departments list | `src/constants/departments.js` |
| Fix CORS issues | `backend/cors.php` |
| Fix database connection | `backend/config.php`, `backend/db.php` |
| Add backend endpoint | New `.php` file in `backend/`, add to `api.js` |
