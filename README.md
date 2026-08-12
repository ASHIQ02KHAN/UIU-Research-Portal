<div align="center">

![UIU Research Portal Banner](assets/images/banner.png)

# UIU Research Portal

### A Full-Stack Academic Research Collaboration Platform

[![PHP](https://img.shields.io/badge/PHP-8.2-777BB4?style=for-the-badge&logo=php&logoColor=white)](https://www.php.net/)
[![MySQL](https://img.shields.io/badge/MySQL-8.0-4479A1?style=for-the-badge&logo=mysql&logoColor=white)](https://www.mysql.com/)
[![HTML5](https://img.shields.io/badge/HTML5-E34F26?style=for-the-badge&logo=html5&logoColor=white)](https://developer.mozilla.org/en-US/docs/Web/HTML)
[![CSS3](https://img.shields.io/badge/CSS3-1572B6?style=for-the-badge&logo=css3&logoColor=white)](https://developer.mozilla.org/en-US/docs/Web/CSS)
[![JavaScript](https://img.shields.io/badge/JavaScript-ES6+-F7DF1E?style=for-the-badge&logo=javascript&logoColor=black)](https://developer.mozilla.org/en-US/docs/Web/JavaScript)
[![XAMPP](https://img.shields.io/badge/XAMPP-FB7A24?style=for-the-badge&logo=xampp&logoColor=white)](https://www.apachefriends.org/)

[![License: MIT](https://img.shields.io/badge/License-MIT-green.svg?style=flat-square)](LICENSE)
[![Lines of Code](https://img.shields.io/badge/Lines%20of%20Code-11%2C467-blue?style=flat-square)](#)
[![API Endpoints](https://img.shields.io/badge/API%20Endpoints-28-orange?style=flat-square)](#-api-reference)
[![DB Tables](https://img.shields.io/badge/DB%20Tables-34-purple?style=flat-square)](#-database-schema)

**A comprehensive, production-ready research collaboration portal exclusively for United International University (UIU) students and faculty. Built with a PHP 8.2 REST API backend and a fully dynamic vanilla JavaScript frontend — no frameworks, no bloat.**

[🚀 Live Demo](#-quick-start) · [📖 Documentation](#-project-structure) · [🐛 Report Bug](../../issues) · [✨ Request Feature](../../issues)

</div>

---

## 📋 Table of Contents

- [About The Project](#-about-the-project)
- [Key Features](#-key-features)
- [Tech Stack](#-tech-stack)
- [Project Structure](#-project-structure)
- [Database Schema](#-database-schema)
- [API Reference](#-api-reference)
- [Quick Start](#-quick-start)
- [Configuration](#-configuration)
- [Screenshots](#-screenshots)
- [Reputation System](#-reputation-system)
- [Security Notes](#-security-notes)
- [Roadmap](#-roadmap)
- [Contributing](#-contributing)
- [License](#-license)

---

## 🎯 About The Project

The **UIU Research Portal** is an all-in-one academic collaboration platform designed specifically for the United International University community. It provides researchers, students, and faculty with a unified digital workspace to:

- **Discover** ongoing research projects across departments
- **Collaborate** in real time with peers through project workspaces and direct messaging
- **Share knowledge** through blog posts, research ideas, and academic datasets
- **Track contributions** with a gamified reputation and badge system
- **Coordinate** academic events and seminars with built-in registration

The platform is built entirely without any third-party frameworks — every feature from the Kanban board to the real-time messaging poller is implemented in vanilla PHP and JavaScript, demonstrating deep understanding of full-stack fundamentals.

---

## ✨ Key Features

### 🔐 Authentication & Access Control
- **UIU-exclusive registration** — only `@uiu.ac.bd` email addresses accepted (regex-enforced on both frontend and backend)
- **Secure session management** — PHP sessions with bcrypt password hashing (`password_hash()`)
- **7-day persistent sessions** — users stay logged in across browser restarts
- **Demo account** for instant exploration without registration

### 📊 Personalized Dashboard
- Aggregated stats: active projects, tasks due, resources shared, reputation points
- Recent activity feed showing cross-platform events
- Upcoming deadline tracker with visual countdown
- Quick-action cards for frequent tasks

### 🗂️ Project Management
- Create and manage research projects with domain tagging, visibility controls, and deadlines
- **Drag-and-drop Kanban board** (Todo → In Progress → Done) — task status saved to database on drop
- Auto-calculated project progress percentage from task completion ratio
- Project member management with role assignments (owner / member / viewer)
- Project milestone tracking

### 💬 Real-Time Messaging
- Two-pane chat UI with conversation list and live message thread
- Direct Messages (DM) and group conversations
- **5-second polling** for incoming message auto-detection (no page refresh)
- Smart deduplication — starting a DM with an existing contact reopens the previous thread
- Automatic notifications for new messages

### 📝 Knowledge Sharing (Blog)
- Publish academic articles and research summaries (+50 reputation)
- Individual post view with full comment thread
- Like toggle system with database persistence
- Search by keyword, filter by category, sort by date or popularity

### 💡 Innovation Hub (Ideas)
- Post research ideas and open calls for collaborators (+15 reputation)
- Community upvoting system — trending ideas rise to the top
- Skill tagging for ideas to attract the right collaborators
- Join request system for idea collaboration

### 📅 Events & Seminars
- Create academic events (seminar, workshop, conference, webinar) (+25 reputation)
- Registration with capacity limits — auto-closes when full
- Live countdown timer to the nearest upcoming event
- Filter by event type

### 📚 Resources & Datasets
- Upload and share research papers, PDFs, and documents
- Upload datasets (CSV, ZIP, JSON, `.ipynb`, `.pkl`)
- ⭐ Star/bookmark datasets — persists to database
- Search, filter by category, sort by downloads or date
- File size formatting and MIME-type validation (50 MB limit)

### 🔔 Notifications
- Real-time unread badge counter in navigation
- Grouped notification feed with type icons (message, blog, idea, event, system)
- Mark individual or all notifications as read
- Automatic notification creation on platform events

### 🏆 Reputation & Leaderboard
- Points awarded for every contribution action (see [Reputation System](#-reputation-system))
- Global leaderboard ranked by total reputation points
- Personal stats: total points, weekly points, rank, top-percentile position
- Full history of reputation-earning actions

### 📈 Contribution Analytics
- Visual contribution breakdown per user: uploads, tasks, posts, interactions
- Composite score calculation with normalized bar visualization
- Filter contributions by project
- Platform-wide activity timeline

### 👥 Collaborators Directory
- Browse all UIU portal members with live search
- Filter by department, skills, and online status
- Send and respond to collaboration requests
- User profile cards with reputation and stats

### 👤 User Profile
- Full profile editing: name, department, bio, academic year
- Secure password change with current-password verification
- Avatar upload support
- Public profile view with contribution history

---

## 🛠️ Tech Stack

| Layer | Technology | Details |
|---|---|---|
| **Backend** | PHP 8.2 | No frameworks — raw PDO, sessions, REST |
| **Database** | MySQL 8.0 (InnoDB) | utf8mb4, foreign key constraints |
| **ORM / DB Access** | PDO (PHP Data Objects) | Prepared statements throughout — no raw SQL injection risk |
| **Frontend** | Vanilla HTML5 + CSS3 + ES6+ JS | No React, Vue, or Angular |
| **CSS Architecture** | Custom Design System | CSS variables, 3-file split (global / components / animations) |
| **Icons** | Inline SVG | Bundled in JS — no icon font dependencies |
| **Server** | Apache (XAMPP) | `.htaccess` for URL routing |
| **Auth** | PHP Sessions + bcrypt | `password_hash()` / `password_verify()` |
| **Realtime** | HTTP Polling (5s) | WebSocket-ready architecture |

---

## 📁 Project Structure

```
uiu-portal/
│
├── 📂 api/                          # REST API backend (PHP)
│   ├── auth/
│   │   ├── login.php                # POST — authenticate user, create session
│   │   ├── register.php             # POST — register with @uiu.ac.bd email
│   │   ├── logout.php               # POST — destroy session
│   │   └── me.php                   # GET  — current user info
│   ├── dashboard/
│   │   └── stats.php                # GET  — aggregated dashboard stats
│   ├── users/
│   │   ├── index.php                # GET  — collaborators list or single user
│   │   └── update.php               # PUT  — update profile / change password
│   ├── projects/
│   │   └── index.php                # GET list/single | POST create
│   ├── tasks/
│   │   └── index.php                # GET list | POST create | PUT status change
│   ├── resources/
│   │   └── index.php                # GET list/stats | POST upload
│   ├── datasets/
│   │   └── index.php                # GET list | POST upload | PUT star toggle
│   ├── blogs/
│   │   ├── index.php                # GET list/single | POST create | PUT like
│   │   └── comments.php             # GET/POST blog comments
│   ├── ideas/
│   │   └── index.php                # GET list | POST create | PUT upvote
│   ├── events/
│   │   └── index.php                # GET list | POST create/register
│   ├── messages/
│   │   └── index.php                # GET conversations/thread | POST send/new DM
│   ├── notifications/
│   │   └── index.php                # GET list+count | PUT mark read
│   ├── contributions/
│   │   └── index.php                # GET member scores + timeline
│   ├── reputation/
│   │   └── index.php                # GET personal stats + leaderboard
│   ├── collab/
│   │   ├── send.php                 # POST — send collaboration request
│   │   └── respond.php              # POST — accept/decline collaboration request
│   └── editor/
│       └── index.php                # Rich text editor API support
│
├── 📂 config/
│   ├── db.php                       # PDO singleton — DB::connect()
│   └── constants.php                # BASE_URL, upload paths, MIME types, session config
│
├── 📂 includes/
│   ├── response.php                 # setAPIHeaders(), sendJSON(), sendError(), getJSONBody()
│   ├── auth_check.php               # requireAuth(), currentUserId(), currentUser()
│   └── helpers.php                  # timeAgo(), formatFileSize(), createNotification(), addReputation()
│
├── 📂 database/
│   └── uiu_portal.sql               # Full schema + seed data (34 tables, 12 demo users)
│
├── 📂 assets/
│   ├── css/
│   │   ├── global.css               # CSS variables, resets, typography, layout
│   │   ├── components.css           # Cards, buttons, modals, nav, badges
│   │   └── animations.css           # Keyframes, transitions, scroll-reveal
│   ├── js/
│   │   ├── api.js                   # Centralized fetch wrapper + BASE_URL constant
│   │   ├── app.js                   # Theme, sidebar, modals, tabs, scroll-reveal
│   │   └── data.js                  # Legacy mock data (Phase 1 remnant)
│   └── images/
│       └── banner.png               # Repository banner
│
├── 📂 uploads/                      # User-uploaded files (gitignored)
│   ├── resources/
│   ├── datasets/
│   └── avatars/
│
├── 📂 auth/
│   ├── login.html
│   └── register.html
├── 📂 dashboard/        → index.html
├── 📂 projects/         → index.html, workspace.html
├── 📂 blog/             → index.html, post.html
├── 📂 ideas/            → index.html
├── 📂 events/           → index.html
├── 📂 resources/        → index.html
├── 📂 datasets/         → index.html
├── 📂 messages/         → index.html
├── 📂 notifications/    → index.html
├── 📂 contributions/    → index.html
├── 📂 reputation/       → index.html
├── 📂 profile/          → index.html
├── 📂 collaborators/    → index.html
├── 📂 editor/           → index.html
│
├── PROGRESS.md                      # Phase-by-phase backend build log
├── Technical_Documentation.md       # Architecture & workflow reference
└── README.md                        # This file
```

**Codebase at a glance:**

| File Type | Files | Lines |
|---|---|---|
| PHP (Backend) | 33 | 2,767 |
| HTML (Frontend) | 19 | 5,743 |
| CSS (Styles) | 6 | 1,760 |
| JavaScript | 3 | 1,197 |
| **Total** | **61** | **11,467** |

---

## 🗄️ Database Schema

The database `uiu_portal` contains **34 tables** with full InnoDB foreign key constraints and utf8mb4 character set.

```
Core Entities
├── users               — Profile, credentials, reputation, online status
├── user_skills         — Skills tagged per user
├── user_interests      — Interests tagged per user
│
Research Projects
├── projects            — Title, domain, status, progress, visibility, deadline
├── project_tags        — M:N tags per project
├── project_members     — M:N user-project with role (owner/member/viewer)
├── milestones          — Project milestone tracking
├── tasks               — Kanban tasks with status (todo/inprogress/done)
│
Content
├── resources           — Uploaded files with metadata
├── resource_tags       — M:N tags per resource
├── datasets            — Research datasets with star count
├── dataset_tags        — M:N tags per dataset
├── dataset_stars       — User star records per dataset
├── blog_posts          — Articles with author, category, like count
├── blog_tags           — M:N tags per post
├── blog_comments       — Threaded comments per post
├── post_likes          — User like records per post
├── ideas               — Research ideas with upvote count
├── idea_skills         — Required skills per idea
├── idea_upvotes        — User upvote records per idea
├── idea_join_requests  — Join requests for ideas
│
Events
├── events              — Academic events with type, capacity, dates
├── event_tags          — M:N tags per event
├── event_registrations — User registration records
│
Messaging
├── conversations       — DM or group thread metadata
├── conversation_members — M:N users per conversation
├── messages            — Individual messages per conversation
│
Gamification
├── notifications       — Platform-wide notifications per user
├── reputation_log      — Audit log of every point-earning action
├── badges              — Badge definitions
├── user_badges         — Awarded badges per user
├── contributions       — Contribution records
│
Collaboration
├── collab_requests     — Peer collaboration request records
│
Security
└── login_attempts      — Brute-force rate limit tracking
```

### Entity-Relationship Overview

```
users ──< project_members >── projects ──< tasks
  │                                │
  │                           project_tags
  │
  ├──< resources >── resource_tags
  ├──< datasets  >── dataset_tags
  ├──< blog_posts >── blog_tags, blog_comments, post_likes
  ├──< ideas >── idea_skills, idea_upvotes
  ├──< events >── event_tags, event_registrations
  ├──< conversation_members >── conversations ──< messages
  ├──< notifications
  └──< reputation_log
```

---

## 📡 API Reference

All endpoints are located under `/uiu-portal/api/`. All responses are JSON. Authentication is required (PHP session cookie) for all endpoints except `auth/login.php` and `auth/register.php`.

### Authentication

| Method | Endpoint | Description |
|---|---|---|
| `POST` | `/api/auth/login.php` | Login with email + password |
| `POST` | `/api/auth/register.php` | Register with `@uiu.ac.bd` email |
| `POST` | `/api/auth/logout.php` | Destroy session |
| `GET` | `/api/auth/me.php` | Get current user info |

### Users & Profiles

| Method | Endpoint | Description |
|---|---|---|
| `GET` | `/api/users/index.php` | List all users (collaborators) |
| `GET` | `/api/users/index.php?id={id}` | Get single user profile |
| `PUT` | `/api/users/update.php` | Update name / bio / dept / password |

### Projects & Tasks

| Method | Endpoint | Description |
|---|---|---|
| `GET` | `/api/projects/index.php` | List projects (filter: `all`, `mine`) |
| `GET` | `/api/projects/index.php?id={id}` | Get single project with members & tasks |
| `POST` | `/api/projects/index.php` | Create new project |
| `GET` | `/api/tasks/index.php?project_id={id}` | Get tasks for a project |
| `POST` | `/api/tasks/index.php` | Create task |
| `PUT` | `/api/tasks/index.php` | Update task status (Kanban move) |

### Content

| Method | Endpoint | Description |
|---|---|---|
| `GET` | `/api/blogs/index.php` | List blog posts (search, category, sort) |
| `GET` | `/api/blogs/index.php?id={id}` | Get single post |
| `POST` | `/api/blogs/index.php` | Publish a blog post (+50 rep) |
| `PUT` | `/api/blogs/index.php` | Toggle like on a post |
| `GET` | `/api/blogs/comments.php?post_id={id}` | Get comments for a post |
| `POST` | `/api/blogs/comments.php` | Post a comment |
| `GET` | `/api/ideas/index.php` | List ideas (sort: `trending`, `new`, `open`) |
| `POST` | `/api/ideas/index.php` | Post new idea (+15 rep) |
| `PUT` | `/api/ideas/index.php` | Toggle upvote on an idea |
| `GET` | `/api/events/index.php` | List events (filter by type) |
| `POST` | `/api/events/index.php` | Create event (+25 rep) OR register for event |

### Resources & Datasets

| Method | Endpoint | Description |
|---|---|---|
| `GET` | `/api/resources/index.php` | List resources (search, filter, sort) |
| `POST` | `/api/resources/index.php` | Upload resource metadata |
| `GET` | `/api/datasets/index.php` | List datasets (search, filter, sort) |
| `POST` | `/api/datasets/index.php` | Upload dataset metadata |
| `PUT` | `/api/datasets/index.php` | Toggle star on a dataset |

### Messaging & Notifications

| Method | Endpoint | Description |
|---|---|---|
| `GET` | `/api/messages/index.php` | List conversations |
| `GET` | `/api/messages/index.php?conversation_id={id}` | Load message thread |
| `POST` | `/api/messages/index.php` | Send message OR start new DM |
| `GET` | `/api/notifications/index.php` | List notifications + unread count |
| `PUT` | `/api/notifications/index.php` | Mark single/all notifications as read |

### Analytics

| Method | Endpoint | Description |
|---|---|---|
| `GET` | `/api/contributions/index.php` | Member contributions + timeline |
| `GET` | `/api/contributions/index.php?project_id={id}` | Filter by project |
| `GET` | `/api/reputation/index.php` | Personal stats + global leaderboard |
| `GET` | `/api/dashboard/stats.php` | Aggregated dashboard statistics |

### Collaboration

| Method | Endpoint | Description |
|---|---|---|
| `POST` | `/api/collab/send.php` | Send collaboration request |
| `POST` | `/api/collab/respond.php` | Accept or decline request |

### Example Response — `GET /api/auth/me.php`

```json
{
  "success": true,
  "data": {
    "id": 1,
    "name": "Rafsan Ahmed",
    "email": "rafsan@uiu.ac.bd",
    "department": "CSE",
    "role": "Undergraduate Student",
    "academic_year": "4th Year",
    "bio": "Passionate about AI and distributed systems.",
    "initials": "RA",
    "color": "accent",
    "reputation_points": 1250,
    "online_status": "online"
  }
}
```

### Error Format

```json
{
  "success": false,
  "error": "Unauthorized. Please log in.",
  "code": 401
}
```

---

## 🚀 Quick Start

### Prerequisites

| Requirement | Version | Notes |
|---|---|---|
| [XAMPP](https://www.apachefriends.org/) | 8.2+ | Or any Apache + PHP 8.2 + MySQL stack |
| PHP | 8.2+ | `password_hash()`, PDO, JSON functions required |
| MySQL | 5.7+ / 8.0 | InnoDB engine, utf8mb4 charset |
| Web Browser | Modern | Chrome, Firefox, Edge (ES6+ required) |

### Installation

**1. Clone the repository**

```bash
git clone https://github.com/your-username/uiu-portal.git
```

**2. Move to your XAMPP web root**

```bash
# Windows
move uiu-portal C:\xampp\htdocs\uiu-portal

# macOS / Linux
mv uiu-portal /Applications/XAMPP/htdocs/uiu-portal
# or
mv uiu-portal /opt/lampp/htdocs/uiu-portal
```

**3. Start XAMPP**

Open the XAMPP Control Panel and start:
- ✅ **Apache** (default port 80, or 8080 if port 80 is taken)
- ✅ **MySQL**

**4. Import the database**

1. Open your browser → `http://localhost/phpmyadmin` (or `http://localhost:8080/phpmyadmin`)
2. Click **New** → create database named `uiu_portal`
3. Click the `uiu_portal` database → **Import** tab
4. Choose file: `database/uiu_portal.sql`
5. Click **Go** — all 34 tables and seed data will be imported

**5. Verify the connection**

```
http://localhost:8080/uiu-portal/api/test.php
```

Expected response:
```json
{
  "success": true,
  "data": {
    "status": "connected",
    "database": "uiu_portal",
    "php_version": "8.2.x",
    "user_count": 12
  }
}
```

**6. Open the portal**

```
http://localhost:8080/uiu-portal/auth/login.html
```

**7. Login with the demo account**

| Field | Value |
|---|---|
| Email | `rafsan@uiu.ac.bd` |
| Password | `password` |

> **Note:** If Apache is running on port 80, replace `8080` with `80` in all URLs above. The app auto-detects the port.

---

## ⚙️ Configuration

All configuration lives in `config/constants.php`. Key settings:

```php
// Timezone (change for your region)
date_default_timezone_set('Asia/Dhaka');

// Debug mode — set false in production
define('DEBUG_MODE', true);

// File upload limits
define('MAX_FILE_SIZE', 50 * 1024 * 1024);  // 50 MB

// Session lifetime
define('SESSION_LIFETIME', 60 * 60 * 24 * 7);  // 7 days

// Allowed email domains for registration
define('ALLOWED_EMAIL_DOMAINS', ['uiu.ac.bd', 'uiu.edu.bd']);
```

**To change the database credentials**, edit `config/db.php`:

```php
private static function createConnection(): PDO {
    $dsn  = 'mysql:host=localhost;dbname=uiu_portal;charset=utf8mb4';
    $user = 'root';      // ← your MySQL username
    $pass = '';          // ← your MySQL password
    ...
}
```

### Upload Directory Permissions

Ensure the `uploads/` directory is writable:

```bash
# Linux / macOS
chmod -R 775 uploads/
chown -R www-data:www-data uploads/
```

On Windows XAMPP this is typically handled automatically.

---

## 📸 Screenshots

### Login Page
> Clean authentication portal with UIU branding, demo login button, and form validation.

### Dashboard
> Personalized stats cards, project progress overview, activity feed, and upcoming deadlines.

### Project Kanban Board
> Drag-and-drop task management across Todo / In Progress / Done columns with real-time DB sync.

### Messages
> Two-pane chat interface with conversation list, message thread, and 5-second message polling.

### Reputation Leaderboard
> Ranked global leaderboard with personal stats, weekly points, and full history.

### Innovation Hub
> Community-driven idea board with upvoting, skill tagging, and collaboration requests.

---

## 🏆 Reputation System

Every action on the platform earns reputation points, building an incentivized research community:

| Action | Points |
|---|---|
| Publish a blog post | +50 pts |
| Post an idea | +15 pts |
| Create an event | +25 pts |
| Upload a resource | +50 pts (config) |
| Complete a project | +500 pts (config) |
| Blog idea gets 50 upvotes | +75 pts (config) |
| Dataset downloaded 100 times | +100 pts (config) |
| Receive peer help | +25 pts (config) |

Points are logged to the `reputation_log` table for a full audit trail. The global leaderboard ranks all users by total accumulated points and shows personal rank and top-percentile position.

---

## 🔒 Security Notes

> ⚠️ **This project is configured for local development.** Before any production deployment, apply the following hardening steps:

| Concern | Current State | Production Fix |
|---|---|---|
| **CSRF Tokens** | Not implemented | Add CSRF token to all POST forms and validate server-side |
| **Rate Limiting** | Bypassed on localhost | Enable `login_attempts` table enforcement |
| **Directory Access** | Open | Add `.htaccess` to block direct access to `api/`, `config/`, `includes/` |
| **DEBUG_MODE** | `true` | Set to `false` — disables verbose error output |
| **File Upload Validation** | MIME type checking | Add server-side `finfo` MIME verification + antivirus scanning |
| **HTTPS** | Not enforced | Configure SSL certificate and force HTTPS redirect |
| **Password Policy** | Minimum 6 chars | Enforce complexity requirements |

### What IS already secure:
- ✅ All database queries use **PDO prepared statements** (no SQL injection)
- ✅ Passwords hashed with **bcrypt** via `password_hash()`
- ✅ Email domain **whitelist enforcement** on both client and server
- ✅ Session-based authentication (no JWTs to intercept)
- ✅ `requireAuth()` called at the top of every protected endpoint

---

## 🗺️ Roadmap

- [ ] **WebSocket Messaging** — replace 5s polling with persistent WebSocket connection
- [ ] **Email Notifications** — send email digests for new messages and activity
- [ ] **Real File Storage** — integrate with local filesystem or S3 for binary file uploads
- [ ] **Advanced Search** — full-text search across projects, blogs, datasets, and users
- [ ] **OAuth / SSO** — UIU institutional login via SAML or OAuth2
- [ ] **Mobile App** — React Native companion app consuming the existing REST API
- [ ] **PDF Viewer** — inline resource preview without downloading
- [ ] **Project Analytics** — velocity charts, burndown, contributor graphs
- [ ] **Weekly Rank Delta** — track reputation leaderboard position changes week over week
- [ ] **Unread Message Count** — requires `last_read_at` column on `conversation_members`
- [ ] **CSRF Protection** — token-based CSRF for all mutating requests
- [ ] **Docker Setup** — `docker-compose.yml` for one-command environment spin-up

---

## 🤝 Contributing

Contributions are what make open source amazing. Any contributions are **greatly appreciated**.

1. Fork the repository
2. Create your feature branch: `git checkout -b feature/AmazingFeature`
3. Commit your changes: `git commit -m 'Add some AmazingFeature'`
4. Push to the branch: `git push origin feature/AmazingFeature`
5. Open a Pull Request

### Development Notes

- Follow the existing **REST API patterns** in `api/` — every endpoint includes `setAPIHeaders()`, `requireAuth()`, and returns via `sendJSON()` / `sendError()`
- Frontend pages fetch data by calling the centralized `const API = '/uiu-portal/api'` constant defined in each page's `<script>` block
- The `addReputation($db, $userId, $action, $points)` helper in `includes/helpers.php` must be called after every reputation-earning action
- The `createNotification($db, $userId, $type, $message, $link)` helper handles all notification creation

### Code Style

- PHP: PSR-12 style, docblocks on all functions
- JavaScript: ES6+ (const/let, arrow functions, template literals, async/await)
- CSS: BEM-adjacent naming, all values via CSS custom properties (`var(--space-4)`)

---

## 📄 License

Distributed under the MIT License. See `LICENSE` for more information.

---

## 👨‍💻 Authors

Built with ❤️ for the UIU research community.

---

<div align="center">

**[⬆ Back to Top](#uiu-research-portal)**

Made for United International University · Dhaka, Bangladesh

</div>
