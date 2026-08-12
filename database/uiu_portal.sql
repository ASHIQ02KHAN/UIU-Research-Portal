-- ============================================================
--  UIU Research Portal — Full Database Schema + Seed Data
--  Database : uiu_portal
--  Engine   : InnoDB | Charset : utf8mb4
--  Run this in phpMyAdmin → SQL tab
-- ============================================================

CREATE DATABASE IF NOT EXISTS uiu_portal
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;

USE uiu_portal;

SET FOREIGN_KEY_CHECKS = 0;

-- ─────────────────────────────────────────────────────────────
-- 1. USERS
-- ─────────────────────────────────────────────────────────────
DROP TABLE IF EXISTS users;
CREATE TABLE users (
    id                INT          PRIMARY KEY AUTO_INCREMENT,
    name              VARCHAR(100) NOT NULL,
    email             VARCHAR(150) NOT NULL UNIQUE,
    password_hash     VARCHAR(255) NOT NULL,
    department        VARCHAR(100) DEFAULT NULL,
    academic_year     VARCHAR(20)  DEFAULT NULL,
    role              VARCHAR(50)  DEFAULT 'Undergraduate Student',
    bio               TEXT         DEFAULT NULL,
    avatar_path       VARCHAR(255) DEFAULT NULL,
    initials          VARCHAR(5)   DEFAULT NULL,
    color             VARCHAR(20)  DEFAULT 'accent',
    reputation_points INT          DEFAULT 0,
    online_status     ENUM('online','offline','away') DEFAULT 'offline',
    is_active         TINYINT(1)   DEFAULT 1,
    created_at        TIMESTAMP    DEFAULT CURRENT_TIMESTAMP,
    updated_at        TIMESTAMP    DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ─────────────────────────────────────────────────────────────
-- 2. USER SKILLS & INTERESTS
-- ─────────────────────────────────────────────────────────────
DROP TABLE IF EXISTS user_skills;
CREATE TABLE user_skills (
    id      INT         PRIMARY KEY AUTO_INCREMENT,
    user_id INT         NOT NULL,
    skill   VARCHAR(100) NOT NULL,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

DROP TABLE IF EXISTS user_interests;
CREATE TABLE user_interests (
    id       INT          PRIMARY KEY AUTO_INCREMENT,
    user_id  INT          NOT NULL,
    interest VARCHAR(100) NOT NULL,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ─────────────────────────────────────────────────────────────
-- 3. PROJECTS
-- ─────────────────────────────────────────────────────────────
DROP TABLE IF EXISTS projects;
CREATE TABLE projects (
    id          INT          PRIMARY KEY AUTO_INCREMENT,
    title       VARCHAR(200) NOT NULL,
    description TEXT         DEFAULT NULL,
    domain      VARCHAR(100) DEFAULT NULL,
    status      ENUM('active','completed','paused') DEFAULT 'active',
    visibility  ENUM('public','private') DEFAULT 'public',
    progress    TINYINT      DEFAULT 0,
    deadline    DATE         DEFAULT NULL,
    files_count INT          DEFAULT 0,
    created_by  INT          NOT NULL,
    created_at  TIMESTAMP    DEFAULT CURRENT_TIMESTAMP,
    updated_at  TIMESTAMP    DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (created_by) REFERENCES users(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

DROP TABLE IF EXISTS project_tags;
CREATE TABLE project_tags (
    project_id INT         NOT NULL,
    tag        VARCHAR(50) NOT NULL,
    PRIMARY KEY (project_id, tag),
    FOREIGN KEY (project_id) REFERENCES projects(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ─────────────────────────────────────────────────────────────
-- 4. PROJECT MEMBERS
-- ─────────────────────────────────────────────────────────────
DROP TABLE IF EXISTS project_members;
CREATE TABLE project_members (
    project_id INT  NOT NULL,
    user_id    INT  NOT NULL,
    role       ENUM('owner','member','viewer') DEFAULT 'member',
    joined_at  TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (project_id, user_id),
    FOREIGN KEY (project_id) REFERENCES projects(id) ON DELETE CASCADE,
    FOREIGN KEY (user_id)    REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ─────────────────────────────────────────────────────────────
-- 5. MILESTONES
-- ─────────────────────────────────────────────────────────────
DROP TABLE IF EXISTS milestones;
CREATE TABLE milestones (
    id           INT          PRIMARY KEY AUTO_INCREMENT,
    project_id   INT          NOT NULL,
    title        VARCHAR(200) NOT NULL,
    description  TEXT         DEFAULT NULL,
    due_date     DATE         DEFAULT NULL,
    is_completed TINYINT(1)   DEFAULT 0,
    created_at   TIMESTAMP    DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (project_id) REFERENCES projects(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ─────────────────────────────────────────────────────────────
-- 6. TASKS (KANBAN)
-- ─────────────────────────────────────────────────────────────
DROP TABLE IF EXISTS tasks;
CREATE TABLE tasks (
    id          INT          PRIMARY KEY AUTO_INCREMENT,
    project_id  INT          NOT NULL,
    title       VARCHAR(200) NOT NULL,
    description TEXT         DEFAULT NULL,
    status      ENUM('todo','in_progress','review','done') DEFAULT 'todo',
    priority    ENUM('low','medium','high') DEFAULT 'medium',
    assignee_id INT          DEFAULT NULL,
    due_date    DATE         DEFAULT NULL,
    created_by  INT          NOT NULL,
    created_at  TIMESTAMP    DEFAULT CURRENT_TIMESTAMP,
    updated_at  TIMESTAMP    DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (project_id)  REFERENCES projects(id) ON DELETE CASCADE,
    FOREIGN KEY (assignee_id) REFERENCES users(id) ON DELETE SET NULL,
    FOREIGN KEY (created_by)  REFERENCES users(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ─────────────────────────────────────────────────────────────
-- 7. RESOURCES
-- ─────────────────────────────────────────────────────────────
DROP TABLE IF EXISTS resources;
CREATE TABLE resources (
    id             INT          PRIMARY KEY AUTO_INCREMENT,
    title          VARCHAR(200) NOT NULL,
    type           ENUM('Paper','Study Material','PDF','Tutorial','Code','Other') DEFAULT 'PDF',
    category       VARCHAR(50)  DEFAULT NULL,
    file_path      VARCHAR(500) NOT NULL,
    file_name      VARCHAR(255) NOT NULL,
    file_size      VARCHAR(20)  DEFAULT NULL,
    uploaded_by    INT          NOT NULL,
    download_count INT          DEFAULT 0,
    rating         DECIMAL(3,1) DEFAULT 0.0,
    rating_count   INT          DEFAULT 0,
    created_at     TIMESTAMP    DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (uploaded_by) REFERENCES users(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

DROP TABLE IF EXISTS resource_tags;
CREATE TABLE resource_tags (
    resource_id INT         NOT NULL,
    tag         VARCHAR(50) NOT NULL,
    PRIMARY KEY (resource_id, tag),
    FOREIGN KEY (resource_id) REFERENCES resources(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ─────────────────────────────────────────────────────────────
-- 8. DATASETS
-- ─────────────────────────────────────────────────────────────
DROP TABLE IF EXISTS datasets;
CREATE TABLE datasets (
    id             INT          PRIMARY KEY AUTO_INCREMENT,
    title          VARCHAR(200) NOT NULL,
    description    TEXT         DEFAULT NULL,
    type           ENUM('Dataset','Code','Experiment','Model') DEFAULT 'Dataset',
    file_path      VARCHAR(500) NOT NULL,
    file_name      VARCHAR(255) NOT NULL,
    file_size      VARCHAR(20)  DEFAULT NULL,
    license        VARCHAR(50)  DEFAULT NULL,
    version        VARCHAR(20)  DEFAULT 'v1.0',
    uploaded_by    INT          NOT NULL,
    download_count INT          DEFAULT 0,
    star_count     INT          DEFAULT 0,
    fork_count     INT          DEFAULT 0,
    created_at     TIMESTAMP    DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (uploaded_by) REFERENCES users(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

DROP TABLE IF EXISTS dataset_tags;
CREATE TABLE dataset_tags (
    dataset_id INT         NOT NULL,
    tag        VARCHAR(50) NOT NULL,
    PRIMARY KEY (dataset_id, tag),
    FOREIGN KEY (dataset_id) REFERENCES datasets(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

DROP TABLE IF EXISTS dataset_stars;
CREATE TABLE dataset_stars (
    dataset_id INT       NOT NULL,
    user_id    INT       NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (dataset_id, user_id),
    FOREIGN KEY (dataset_id) REFERENCES datasets(id) ON DELETE CASCADE,
    FOREIGN KEY (user_id)    REFERENCES users(id)    ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ─────────────────────────────────────────────────────────────
-- 9. BLOG POSTS
-- ─────────────────────────────────────────────────────────────
DROP TABLE IF EXISTS blog_posts;
CREATE TABLE blog_posts (
    id            INT          PRIMARY KEY AUTO_INCREMENT,
    author_id     INT          NOT NULL,
    title         VARCHAR(300) NOT NULL,
    content       LONGTEXT     DEFAULT NULL,
    excerpt       TEXT         DEFAULT NULL,
    category      VARCHAR(50)  DEFAULT NULL,
    read_time     VARCHAR(20)  DEFAULT NULL,
    like_count    INT          DEFAULT 0,
    comment_count INT          DEFAULT 0,
    published_at  TIMESTAMP    DEFAULT CURRENT_TIMESTAMP,
    updated_at    TIMESTAMP    DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (author_id) REFERENCES users(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

DROP TABLE IF EXISTS blog_tags;
CREATE TABLE blog_tags (
    post_id INT         NOT NULL,
    tag     VARCHAR(50) NOT NULL,
    PRIMARY KEY (post_id, tag),
    FOREIGN KEY (post_id) REFERENCES blog_posts(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

DROP TABLE IF EXISTS post_likes;
CREATE TABLE post_likes (
    post_id    INT       NOT NULL,
    user_id    INT       NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (post_id, user_id),
    FOREIGN KEY (post_id) REFERENCES blog_posts(id) ON DELETE CASCADE,
    FOREIGN KEY (user_id) REFERENCES users(id)      ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

DROP TABLE IF EXISTS blog_comments;
CREATE TABLE blog_comments (
    id         INT       PRIMARY KEY AUTO_INCREMENT,
    post_id    INT       NOT NULL,
    author_id  INT       NOT NULL,
    content    TEXT      NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (post_id)   REFERENCES blog_posts(id) ON DELETE CASCADE,
    FOREIGN KEY (author_id) REFERENCES users(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ─────────────────────────────────────────────────────────────
-- 10. IDEAS (INNOVATION HUB)
-- ─────────────────────────────────────────────────────────────
DROP TABLE IF EXISTS ideas;
CREATE TABLE ideas (
    id           INT          PRIMARY KEY AUTO_INCREMENT,
    author_id    INT          NOT NULL,
    title        VARCHAR(200) NOT NULL,
    description  TEXT         DEFAULT NULL,
    domain       VARCHAR(100) DEFAULT NULL,
    status       ENUM('Open','In Progress','Completed') DEFAULT 'Open',
    upvote_count INT          DEFAULT 0,
    created_at   TIMESTAMP    DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (author_id) REFERENCES users(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

DROP TABLE IF EXISTS idea_skills;
CREATE TABLE idea_skills (
    idea_id INT         NOT NULL,
    skill   VARCHAR(100) NOT NULL,
    PRIMARY KEY (idea_id, skill),
    FOREIGN KEY (idea_id) REFERENCES ideas(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

DROP TABLE IF EXISTS idea_upvotes;
CREATE TABLE idea_upvotes (
    idea_id    INT       NOT NULL,
    user_id    INT       NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (idea_id, user_id),
    FOREIGN KEY (idea_id) REFERENCES ideas(id) ON DELETE CASCADE,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

DROP TABLE IF EXISTS idea_join_requests;
CREATE TABLE idea_join_requests (
    id         INT       PRIMARY KEY AUTO_INCREMENT,
    idea_id    INT       NOT NULL,
    user_id    INT       NOT NULL,
    message    TEXT      DEFAULT NULL,
    status     ENUM('pending','accepted','rejected') DEFAULT 'pending',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (idea_id) REFERENCES ideas(id)  ON DELETE CASCADE,
    FOREIGN KEY (user_id) REFERENCES users(id)  ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ─────────────────────────────────────────────────────────────
-- 11. MESSAGING
-- ─────────────────────────────────────────────────────────────
DROP TABLE IF EXISTS conversations;
CREATE TABLE conversations (
    id         INT         PRIMARY KEY AUTO_INCREMENT,
    type       ENUM('dm','group') DEFAULT 'dm',
    name       VARCHAR(100) DEFAULT NULL,
    created_by INT         NOT NULL,
    created_at TIMESTAMP   DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (created_by) REFERENCES users(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

DROP TABLE IF EXISTS conversation_members;
CREATE TABLE conversation_members (
    conversation_id INT       NOT NULL,
    user_id         INT       NOT NULL,
    joined_at       TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (conversation_id, user_id),
    FOREIGN KEY (conversation_id) REFERENCES conversations(id) ON DELETE CASCADE,
    FOREIGN KEY (user_id)         REFERENCES users(id)         ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

DROP TABLE IF EXISTS messages;
CREATE TABLE messages (
    id              INT       PRIMARY KEY AUTO_INCREMENT,
    conversation_id INT       NOT NULL,
    sender_id       INT       NOT NULL,
    content         TEXT      NOT NULL,
    sent_at         TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (conversation_id) REFERENCES conversations(id) ON DELETE CASCADE,
    FOREIGN KEY (sender_id)       REFERENCES users(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ─────────────────────────────────────────────────────────────
-- 12. EVENTS
-- ─────────────────────────────────────────────────────────────
DROP TABLE IF EXISTS events;
CREATE TABLE events (
    id                  INT          PRIMARY KEY AUTO_INCREMENT,
    title               VARCHAR(200) NOT NULL,
    type                ENUM('Hackathon','Competition','Workshop','Conference') DEFAULT 'Workshop',
    description         TEXT         DEFAULT NULL,
    event_date          DATE         NOT NULL,
    end_date            DATE         DEFAULT NULL,
    location            VARCHAR(200) DEFAULT NULL,
    prize               VARCHAR(100) DEFAULT NULL,
    max_participants    INT          DEFAULT NULL,
    current_participants INT         DEFAULT 0,
    organizer           VARCHAR(200) DEFAULT NULL,
    status              ENUM('open','closing-soon','closed') DEFAULT 'open',
    created_at          TIMESTAMP    DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

DROP TABLE IF EXISTS event_tags;
CREATE TABLE event_tags (
    event_id INT         NOT NULL,
    tag      VARCHAR(50) NOT NULL,
    PRIMARY KEY (event_id, tag),
    FOREIGN KEY (event_id) REFERENCES events(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

DROP TABLE IF EXISTS event_registrations;
CREATE TABLE event_registrations (
    event_id      INT       NOT NULL,
    user_id       INT       NOT NULL,
    registered_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (event_id, user_id),
    FOREIGN KEY (event_id) REFERENCES events(id) ON DELETE CASCADE,
    FOREIGN KEY (user_id)  REFERENCES users(id)  ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ─────────────────────────────────────────────────────────────
-- 13. NOTIFICATIONS
-- ─────────────────────────────────────────────────────────────
DROP TABLE IF EXISTS notifications;
CREATE TABLE notifications (
    id         INT       PRIMARY KEY AUTO_INCREMENT,
    user_id    INT       NOT NULL,
    type       ENUM('collab','project','message','idea','blog','resource','event','system') DEFAULT 'system',
    message    TEXT      NOT NULL,
    link       VARCHAR(255) DEFAULT NULL,
    is_read    TINYINT(1)   DEFAULT 0,
    created_at TIMESTAMP    DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    INDEX idx_user_read (user_id, is_read)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ─────────────────────────────────────────────────────────────
-- 14. COLLABORATION REQUESTS
-- ─────────────────────────────────────────────────────────────
DROP TABLE IF EXISTS collab_requests;
CREATE TABLE collab_requests (
    id           INT       PRIMARY KEY AUTO_INCREMENT,
    from_user_id INT       NOT NULL,
    to_user_id   INT       NOT NULL,
    message      TEXT      DEFAULT NULL,
    status       ENUM('pending','accepted','declined') DEFAULT 'pending',
    created_at   TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (from_user_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (to_user_id)   REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ─────────────────────────────────────────────────────────────
-- 15. REPUTATION & BADGES
-- ─────────────────────────────────────────────────────────────
DROP TABLE IF EXISTS reputation_log;
CREATE TABLE reputation_log (
    id         INT          PRIMARY KEY AUTO_INCREMENT,
    user_id    INT          NOT NULL,
    action     VARCHAR(200) NOT NULL,
    points     INT          NOT NULL,
    created_at TIMESTAMP    DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

DROP TABLE IF EXISTS badges;
CREATE TABLE badges (
    id              INT          PRIMARY KEY AUTO_INCREMENT,
    name            VARCHAR(100) NOT NULL,
    icon            VARCHAR(10)  DEFAULT NULL,
    color           VARCHAR(20)  DEFAULT 'accent',
    description     TEXT         DEFAULT NULL,
    threshold_type  VARCHAR(50)  DEFAULT NULL,
    threshold_value INT          DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

DROP TABLE IF EXISTS user_badges;
CREATE TABLE user_badges (
    user_id    INT       NOT NULL,
    badge_id   INT       NOT NULL,
    earned_at  TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (user_id, badge_id),
    FOREIGN KEY (user_id)  REFERENCES users(id)   ON DELETE CASCADE,
    FOREIGN KEY (badge_id) REFERENCES badges(id)  ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ─────────────────────────────────────────────────────────────
-- 16. CONTRIBUTIONS (ANALYTICS)
-- ─────────────────────────────────────────────────────────────
DROP TABLE IF EXISTS contributions;
CREATE TABLE contributions (
    id               INT       PRIMARY KEY AUTO_INCREMENT,
    user_id          INT       NOT NULL,
    project_id       INT       NOT NULL,
    edits            INT       DEFAULT 0,
    uploads          INT       DEFAULT 0,
    tasks_completed  INT       DEFAULT 0,
    comments         INT       DEFAULT 0,
    score            INT       DEFAULT 0,
    updated_at       TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    UNIQUE KEY uq_user_project (user_id, project_id),
    FOREIGN KEY (user_id)    REFERENCES users(id)    ON DELETE CASCADE,
    FOREIGN KEY (project_id) REFERENCES projects(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ─────────────────────────────────────────────────────────────
-- 17. LOGIN RATE LIMITING
-- ─────────────────────────────────────────────────────────────
DROP TABLE IF EXISTS login_attempts;
CREATE TABLE login_attempts (
    id           INT         PRIMARY KEY AUTO_INCREMENT,
    ip_address   VARCHAR(45) NOT NULL,
    email        VARCHAR(150) DEFAULT NULL,
    attempted_at TIMESTAMP   DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_ip_time (ip_address, attempted_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

SET FOREIGN_KEY_CHECKS = 1;

-- ═════════════════════════════════════════════════════════════
--  SEED DATA — mirrors the DATA object from data.js
-- ═════════════════════════════════════════════════════════════

-- ── BADGES ──────────────────────────────────────────────────
INSERT INTO badges (name, icon, color, description, threshold_type, threshold_value) VALUES
('Active Researcher',  'AR', 'accent',  'Contributed to 5+ projects',          'projects',    5),
('Top Contributor',    'TC', 'orange',  'Ranked top 10 in contributions',       'rank',       10),
('Knowledge Sharer',   'KS', 'purple',  'Shared 3+ quality resources',          'resources',   3),
('Idea Innovator',     'II', 'teal',    'Posted an idea with 50+ upvotes',      'idea_upvotes',50),
('Team Player',        'TP', 'green',   'Completed 3 team projects',            'team_projects',3),
('Research Pioneer',   'RP', 'accent',  'Published a research paper',           'papers',      1),
('Data Champion',      'DC', 'purple',  'Shared 5+ datasets',                  'datasets',    5),
('Community Leader',   'CL', 'orange',  'Reach top 3 on leaderboard',          'leaderboard_rank',3);

-- ── USERS (password = "password123" hashed with bcrypt) ─────
-- Hash generated: password_hash('password123', PASSWORD_BCRYPT)
INSERT INTO users (id, name, email, password_hash, department, academic_year, role, bio, initials, color, reputation_points, online_status) VALUES
(1, 'Rafsan Ahmed',    'rafsan.ahmed@uiu.ac.bd',    '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'Computer Science & Engineering', '3rd Year', 'Graduate Student',     'Passionate about AI, machine learning, and healthcare applications.', 'RA', 'accent',  0, 'offline'),
(2, 'Alice Carter',    'acarter@uiu.ac.bd',         '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'EEE', '4th Year', 'Undergraduate Student',  'Focusing on embedded systems and IoT.', 'AC', 'purple', 120, 'online'),
(3, 'Bob Williams',    'bwilliams@uiu.ac.bd',       '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'CSE', '2nd Year', 'Undergraduate Student',  'Web developer and UI/UX enthusiast.', 'BW', 'green', 50, 'away'),
(4, 'Charlie Davis',   'cdavis@uiu.ac.bd',          '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'BBA', '3rd Year', 'Undergraduate Student',  'Researching tech startups and market trends.', 'CD', 'orange', 80, 'offline');

-- ── USER SKILLS ──────────────────────────────────────────────
INSERT INTO user_skills (user_id, skill) VALUES
(1,'Python'),(1,'Machine Learning'),(1,'React');

-- ── USER INTERESTS ───────────────────────────────────────────
INSERT INTO user_interests (user_id, interest) VALUES
(1,'AI in Healthcare'),(1,'Computer Vision');

-- ════════════════════════════════════════════════════════════
-- Done! Your uiu_portal database is ready.
-- Default password for seed user: password123
-- ════════════════════════════════════════════════════════════
