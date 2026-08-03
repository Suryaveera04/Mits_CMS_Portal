<div align="center">

<img src="src/assets/MITS name.jpg" alt="MITS Logo" width="320" />

# 🎓 MITS CMS Portal

### **Department Content Management System**
#### *Madanapalle Institute of Technology & Science*

<br/>

[![React](https://img.shields.io/badge/React-19.2-61DAFB?style=for-the-badge&logo=react&logoColor=black)](https://react.dev)
[![Vite](https://img.shields.io/badge/Vite-8.0-646CFF?style=for-the-badge&logo=vite&logoColor=white)](https://vitejs.dev)
[![PHP](https://img.shields.io/badge/PHP-8.2-777BB4?style=for-the-badge&logo=php&logoColor=white)](https://php.net)
[![MySQL](https://img.shields.io/badge/MySQL-8.0-4479A1?style=for-the-badge&logo=mysql&logoColor=white)](https://mysql.com)
[![Apache](https://img.shields.io/badge/Apache-2.4-D22128?style=for-the-badge&logo=apache&logoColor=white)](https://httpd.apache.org)

[![License](https://img.shields.io/badge/License-MIT-green?style=for-the-badge)](LICENSE)
[![Status](https://img.shields.io/badge/Status-Production-brightgreen?style=for-the-badge)]()
[![Version](https://img.shields.io/badge/Version-1.0.0-blue?style=for-the-badge)]()

<br/>

> **A full-stack, role-based Content Management System** built for MITS to manage faculty profiles, departmental events, MoUs, publications, patents, placements, and more — with structured approval workflows and a public-facing REST API for the college website.

<br/>

🌐 **Live:** [https://aicampus.mits.ac.in/mits-cms](https://aicampus.mits.ac.in/mits-cms)

</div>

---

## 📋 Table of Contents

- [✨ Features](#-features)
- [🏗️ Architecture](#️-architecture)
- [👥 User Roles](#-user-roles)
- [📁 Project Structure](#-project-structure)
- [🗄️ Database Schema](#️-database-schema)
- [🔌 API Reference](#-api-reference)
- [🚀 Getting Started](#-getting-started)
- [⚙️ Configuration](#️-configuration)
- [🌍 Deployment](#-deployment)
- [🔐 Security](#-security)
- [🛠️ Tech Stack](#️-tech-stack)

---

## ✨ Features

<table>
<tr>
<td width="50%">

### 👨🏫 Faculty
- 📝 Rich profile builder with 15+ sections
- 📚 Manage publications, patents, projects
- 🏆 Log achievements and awards
- 📅 Submit events and MoUs for approval
- 📊 Track submission status in real-time
- 🖼️ Avatar upload with live preview
- 💾 Auto-save drafts locally

</td>
<td width="50%">

### 🏛️ HOD (Head of Department)
- ✅ Approve / reject faculty submissions
- 👥 View all faculty in department
- 📋 Department-scoped content view
- 📈 Trending content management
- 🔍 Profile comparison (before/after)
- 📌 Approvals board with comments
- 👤 HOD profile management

</td>
</tr>
<tr>
<td width="50%">

### 🛡️ Admin
- 🏢 Dynamic department management (add/delete)
- 📰 News, Events, MoUs — full CRUD
- 📊 Cross-department content studio
- 🎯 Content editor with rich text
- 📦 Subjects & curriculum management
- 👁️ System-wide submissions overview
- 🔧 HOD account creation per department

</td>
<td width="50%">

### 🌐 Public API
- 📡 REST endpoints for college website
- 🎓 Events, MoUs, Publications per dept
- 🏅 Achievements, Patents, Placements
- 🖼️ Image serving via proxy endpoints
- 🔒 CORS-secured for allowed origins
- ⚡ No auth required for public data

</td>
</tr>
</table>

---

## 🏗️ Architecture

```
┌─────────────────────────────────────────────────────────────┐
│                     MITS CMS Portal                         │
├─────────────────────────┬───────────────────────────────────┤
│      FRONTEND           │           BACKEND                 │
│   React 19 + Vite       │        PHP 8.2 + MySQL            │
│                         │                                   │
│  ┌─────────────────┐    │   ┌──────────────────────────┐   │
│  │   AuthContext   │◄───┼───│      login.php            │   │
│  │  (JWT + 30min   │    │   │  (email/username lookup)  │   │
│  │  idle timeout)  │    │   └──────────────────────────┘   │
│  └─────────────────┘    │                                   │
│                         │   ┌──────────────────────────┐   │
│  ┌─────────────────┐    │   │    auth_middleware.php    │   │
│  │   DataContext   │◄───┼───│  (JWT verify + RBAC)     │   │
│  │ (departments,   │    │   └──────────────────────────┘   │
│  │  submissions)   │    │                                   │
│  └─────────────────┘    │   ┌──────────────────────────┐   │
│                         │   │      public_api/          │   │
│  ┌─────────────────┐    │   │  (open REST endpoints    │   │
│  │   api.js        │◄───┼───│   for college website)   │   │
│  │ (all API calls) │    │   └──────────────────────────┘   │
│  └─────────────────┘    │                                   │
└─────────────────────────┴───────────────────────────────────┘
                                    │
                          ┌─────────▼──────────┐
                          │   MySQL Database    │
                          │   (44 tables)       │
                          │   mits_cms          │
                          └────────────────────┘
```

---

## 👥 User Roles

| Role | Access Level |
|------|-------------|
| 🛡️ **Admin** | Full system access — all departments, all content, department management |
| 🏛️ **HOD** | Department-scoped — approvals, faculty list, trending, own profile |
| 👨🏫 **Faculty** | Own profile + submissions — create, edit, track status |

### 🔄 Approval Workflow

```
Faculty Submits
      │
      ▼
 [Pending] ──────► HOD Reviews
                        │
              ┌─────────┴──────────┐
              ▼                    ▼
         [Approved]           [Rejected]
              │                    │
              ▼                    ▼
     Published to             Returned with
     Public API               Comment
```

---

## 📁 Project Structure

```
MITS-CMS-Portal/
│
├── 📂 src/                          # React Frontend
│   ├── 📂 context/
│   │   ├── AuthContext.jsx          # JWT auth + 30-min idle timeout
│   │   ├── DataContext.jsx          # Global data state
│   │   └── useAuth.js               # Auth hook
│   │
│   ├── 📂 pages/
│   │   ├── 📂 Admin/
│   │   │   ├── AdminDashboard.jsx   # Tabs: Faculty, Events, MoUs, News, Departments
│   │   │   ├── ContentStudio.jsx    # Cross-dept content browser
│   │   │   ├── ContentEditor.jsx    # Rich text content editor
│   │   │   ├── EventReportForm.jsx  # Event submission form
│   │   │   ├── MoUReportForm.jsx    # MoU submission form
│   │   │   ├── NewsReportForm.jsx   # News submission form
│   │   │   ├── AchievementsForm.jsx
│   │   │   ├── PatentsForm.jsx
│   │   │   ├── PublicationsForm.jsx
│   │   │   ├── PlacementsForm.jsx
│   │   │   └── StudentProjectsForm.jsx
│   │   │
│   │   ├── 📂 HOD/
│   │   │   ├── HODDashboard.jsx     # HOD home with stats
│   │   │   ├── ApprovalsBoard.jsx   # Pending submissions queue
│   │   │   ├── FacultyList.jsx      # Dept faculty directory
│   │   │   ├── HODProfileView.jsx   # HOD's own profile
│   │   │   └── Trending.jsx         # Trending content manager
│   │   │
│   │   ├── 📂 Faculty/
│   │   │   ├── ProfileBuilder.jsx   # 15-section profile editor
│   │   │   └── FacultyDashboard.jsx
│   │   │
│   │   ├── 📂 Shared/
│   │   │   ├── MySubmissions.jsx    # Submission tracker
│   │   │   └── FacultyProfileModal.jsx
│   │   │
│   │   ├── Login.jsx                # Role-based login page
│   │   └── Dashboard.jsx            # Role-aware home redirect
│   │
│   ├── 📂 services/
│   │   └── api.js                   # All API calls (40+ endpoints)
│   │
│   └── 📂 components/
│       ├── Layout/                  # App shell + nav
│       └── common/                  # Avatar, ImageUploader, RichTextEditor, UI
│
├── 📂 backend/                      # PHP Backend
│   ├── config.php                   # DB config (auto-detects environment)
│   ├── login.php                    # Email/username auth with JWT
│   ├── jwt_utils.php                # JWT generate/verify (30-min expiry)
│   ├── auth_middleware.php          # RBAC + department isolation
│   │
│   ├── 📂 public_api/               # Open API for college website
│   │   ├── events.php
│   │   ├── mous.php
│   │   ├── publications.php
│   │   ├── patents.php
│   │   ├── placements.php
│   │   ├── projects.php
│   │   ├── achievements.php
│   │   └── *_detail.php             # Detail endpoints per content type
│   │
│   ├── get_*.php                    # Authenticated GET endpoints
│   ├── save_*.php                   # Authenticated POST/PUT endpoints
│   ├── delete_*.php                 # Authenticated DELETE endpoints
│   └── upload_avatar.php            # Binary avatar storage
│
├── 📂 backend/migrations/
│   └── 001_dynamic_departments.sql  # DB migration script
│
├── .env.example                     # Environment template
├── .env.production                  # Production API URL (not committed)
├── vite.config.js
└── package.json
```

---

## 🗄️ Database Schema

The database `mits_cms` contains **44 tables** across 4 categories:

### 👤 Authentication Tables
| Table | Description |
|-------|-------------|
| `admin_login` | Admin credentials |
| `hod_login` | HOD credentials + department mapping |
| `faculty_login` | Faculty credentials |

### 🏢 Core Content Tables
| Table | Description |
|-------|-------------|
| `departments` | Dynamic department registry |
| `events` | Department events |
| `event_images` | Event posters & gallery photos |
| `event_coordinators` | Event coordinator details |
| `event_resource_persons` | Resource persons per event |
| `mous` | Memoranda of Understanding |
| `mou_images` | MoU signing ceremony photos |
| `mou_coordinators` | MoU coordinator details |
| `news` | Department news |
| `news_images` | News images |
| `patents` | Faculty patents |
| `patent_images` | Patent certificate images |
| `publications` | Research publications |
| `placements` | Placement & internship records |
| `placement_gallery` | Placement event photos |
| `projects` | Student projects |
| `project_images` | Project images |
| `achievements` | Faculty & student achievements |
| `subjects` | Curriculum subjects |
| `submissions` | Approval workflow queue |
| `trending` | Trending content |

### 👨🏫 Faculty Profile Tables (15 sections)
| Table | Description |
|-------|-------------|
| `faculty_education` | Education history |
| `faculty_research_profile` | Research overview |
| `faculty_research_interest` | Research interests |
| `faculty_research_details` | Detailed research data |
| `faculty_publications` | Faculty-linked publications |
| `faculty_patents` | Faculty-linked patents |
| `faculty_funded_projects` | Funded research projects |
| `faculty_awards` | Awards & recognitions |
| `faculty_books_chapters` | Books & book chapters |
| `faculty_events_attended` | Events attended |
| `faculty_events_organised` | Events organised |
| `faculty_invitations` | Invited talks |
| `faculty_affiliations` | Professional affiliations |
| `faculty_industry_collaboration` | Industry tie-ups |
| `faculty_consultancy_projects` | Consultancy work |
| `faculty_outreach_activities` | Outreach activities |
| `faculty_academic_exposure` | Academic exposure |
| `faculty_academic_visit` | Academic visits |
| `faculty_post_doctoral` | Post-doctoral work |
| `faculty_other_info` | Miscellaneous info |
| `pending_profile_data` | Pending profile changes |

---

## 🔌 API Reference

### 🔓 Public API (No Auth Required)

Base URL: `https://aicampus.mits.ac.in/mits-cms/backend/public_api/`

| Endpoint | Method | Params | Description |
|----------|--------|--------|-------------|
| `events.php` | GET | `?dept=cse` | Get approved events for a department |
| `mous.php` | GET | `?dept=cse` | Get approved MoUs |
| `publications.php` | GET | `?dept=cse` | Get publications |
| `patents.php` | GET | `?dept=cse` | Get patents |
| `placements.php` | GET | `?dept=cse` | Get placement records |
| `projects.php` | GET | `?dept=cse` | Get student projects |
| `achievements.php` | GET | `?dept=cse` | Get achievements |
| `event_detail.php` | GET | `?id=<id>` | Full event details + gallery |
| `mou_detail.php` | GET | `?id=<id>` | Full MoU details + images |
| `publication_detail.php` | GET | `?id=<id>` | Full publication details |
| `patent_detail.php` | GET | `?id=<id>` | Full patent details |
| `placement_detail.php` | GET | `?id=<id>` | Full placement details |
| `project_detail.php` | GET | `?id=<id>` | Full project details |
| `achievement_detail.php` | GET | `?id=<id>` | Full achievement details |

#### Department Key Mapping
| URL Key | CMS Code | Department |
|---------|----------|------------|
| `cse` | CSE | Computer Science & Engineering |
| `aiml` | AIML | AI & Machine Learning |
| `ai` | AI | Artificial Intelligence |
| `cseds` | DS | Data Science |
| `csecs` | CS | Cyber Security |
| `ece` | ECE | Electronics & Communication |
| `eee` | EEE | Electrical & Electronics |
| `ce` | CIVIL | Civil Engineering |
| `me` | MECH | Mechanical Engineering |
| `bsh` | BSH | Basic Sciences & Humanities |

### 🔒 Authenticated API (JWT Required)

Base URL: `https://aicampus.mits.ac.in/mits-cms/backend/`

All requests must include:
```
Authorization: Bearer <jwt_token>
```

| Endpoint | Method | Role | Description |
|----------|--------|------|-------------|
| `login.php` | POST | — | Authenticate user, returns JWT |
| `get_profile.php` | GET | ALL | Get faculty profile |
| `save_profile.php` | POST | FACULTY/HOD | Save profile sections |
| `get_submissions.php` | GET | ALL | Get submissions (dept-scoped) |
| `create_submission.php` | POST | FACULTY/HOD | Submit for approval |
| `update_submission.php` | POST | HOD/ADMIN | Approve/reject submission |
| `get_events.php` | GET | ALL | Get events (dept-scoped) |
| `save_event.php` | POST | HOD/ADMIN | Create/update event |
| `get_mous.php` | GET | ALL | Get MoUs |
| `save_mou.php` | POST | HOD/ADMIN | Create/update MoU |
| `get_departments.php` | GET | ALL | List all departments |
| `save_department.php` | POST | ADMIN | Add new department + HOD |
| `delete_department.php` | POST | ADMIN | Remove department |
| `upload_avatar.php` | POST | ALL | Upload profile photo |
| `get_avatar.php` | GET | — | Serve avatar image |

---

## 🚀 Getting Started

### Prerequisites

- **Node.js** 18+ and npm
- **PHP** 8.2+
- **MySQL** 8.0+
- **Apache** with `mod_rewrite` enabled (XAMPP recommended)

### 1️⃣ Clone the Repository

```bash
git clone https://github.com/Suryaveera04/Mits_CMS_Portal.git
cd Mits_CMS_Portal
```

### 2️⃣ Install Frontend Dependencies

```bash
npm install
```

### 3️⃣ Set Up the Database

1. Open phpMyAdmin and create a database named `mits_cms`
2. Import the migration script:

```bash
mysql -u <your_db_user> mits_cms < backend/migrations/001_dynamic_departments.sql
```

### 4️⃣ Configure Environment

```bash
cp .env.example .env.local
```

Edit `.env.local`:
```env
VITE_API_BASE_URL=http://localhost/<your-project-folder>/backend
```

### 5️⃣ Deploy Backend

Copy the `backend/` folder into your Apache web root under your project folder.

### 6️⃣ Run Development Server

```bash
npm run dev
```

### 7️⃣ Build for Production

```bash
npm run build
```

Copy the `dist/` contents into your Apache web root project folder.

---

## ⚙️ Configuration

### Environment Variables

| Variable | Description | Example |
|----------|-------------|---------|
| `VITE_API_BASE_URL` | Backend API base URL | `https://your-domain.com/mits-cms/backend` |
| `VITE_ENABLE_MOCK_LOGIN` | Enable mock login for dev | `false` |

### Backend Config (`backend/config.php`)

The backend auto-detects the environment based on `HTTP_HOST` and connects to the appropriate database. Copy `.env.example` to understand the required variables and configure `config.php` with your own database credentials — **never commit real credentials to version control**.

### CORS

Update the `$allowedOrigins` array in `backend/config.php` and `backend/public_api/cors.php` to include your frontend domain.

---

## 🌍 Deployment

### Production Server (Apache + MySQL)

1. Run `npm run build`
2. Upload `dist/` contents to your web root project folder
3. Upload `backend/` to the same project folder
4. Update `backend/config.php` with your production DB credentials
5. Update `.env.production` with your production API base URL and rebuild

### Requirements
- Apache with `mod_rewrite` enabled
- PHP 8.2+
- MySQL 8.0+
- HTTPS recommended for production

---

## 🔐 Security

| Feature | Implementation |
|---------|---------------|
| **Authentication** | JWT tokens (HS256, 30-minute expiry) |
| **Session Timeout** | 30-min idle timeout with 30-sec warning banner |
| **Role-Based Access** | `requireRole()` middleware on every endpoint |
| **Department Isolation** | HOD/Faculty can only access own department data |
| **SQL Injection** | PDO prepared statements throughout |
| **CORS** | Whitelist-based origin validation |
| **Authorization Header** | Apache rewrite fallback for hosts that strip headers |

> ⚠️ **Important:** Change all default credentials immediately after first deployment. Never commit `.env.production` or `config.php` with real credentials to version control.

---

## 🛠️ Tech Stack

<table>
<tr>
<th>Layer</th>
<th>Technology</th>
<th>Version</th>
<th>Purpose</th>
</tr>
<tr>
<td>⚛️ UI Framework</td>
<td>React</td>
<td>19.2</td>
<td>Component-based UI</td>
</tr>
<tr>
<td>⚡ Build Tool</td>
<td>Vite</td>
<td>8.0</td>
<td>Dev server + production build</td>
</tr>
<tr>
<td>🧭 Routing</td>
<td>React Router DOM</td>
<td>7.13</td>
<td>Client-side routing + guards</td>
</tr>
<tr>
<td>🎨 Styling</td>
<td>CSS Modules</td>
<td>—</td>
<td>Scoped component styles</td>
</tr>
<tr>
<td>🖱️ Drag & Drop</td>
<td>@dnd-kit</td>
<td>6.3</td>
<td>Sortable profile sections</td>
</tr>
<tr>
<td>🔣 Icons</td>
<td>Lucide React</td>
<td>1.7</td>
<td>UI icons</td>
</tr>
<tr>
<td>🐘 Backend</td>
<td>PHP</td>
<td>8.2</td>
<td>REST API endpoints</td>
</tr>
<tr>
<td>🗄️ Database</td>
<td>MySQL</td>
<td>8.0</td>
<td>Relational data storage</td>
</tr>
<tr>
<td>🌐 Web Server</td>
<td>Apache</td>
<td>2.4</td>
<td>PHP hosting + mod_rewrite</td>
</tr>
<tr>
<td>🔐 Auth</td>
<td>JWT (HS256)</td>
<td>—</td>
<td>Stateless authentication</td>
</tr>
</table>

---

## 📊 Project Stats

```
📦 Total Files:        150+
🗄️ Database Tables:    44
🔌 API Endpoints:      40+
👥 User Roles:         3 (Admin, HOD, Faculty)
🏢 Departments:        10 (dynamic, DB-driven)
📝 Profile Sections:   15+
```

---

## 🤝 Contributing

1. Fork the repository
2. Create a feature branch: `git checkout -b feature/your-feature`
3. Commit changes: `git commit -m 'feat: add your feature'`
4. Push to branch: `git push origin feature/your-feature`
5. Open a Pull Request

---

## 📄 License

This project is licensed under the **MIT License** — see the [LICENSE](LICENSE) file for details.

---

<div align="center">

**Built with ❤️ for Madanapalle Institute of Technology & Science**

[![MITS](https://img.shields.io/badge/MITS-Madanapalle-orange?style=for-the-badge)](https://mits.ac.in)
[![Made in India](https://img.shields.io/badge/Made%20in-India%20🇮🇳-green?style=for-the-badge)]()

*© 2024 MITS — Department of AI & Machine Learning*

</div>
