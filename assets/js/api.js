/* ============================================================
   UIU Research Portal — Centralized API Client (api.js)
   Replaces direct DATA object reads with real fetch() calls.
   ============================================================ */

const API_BASE = '/uiu-portal/api';

/* ── Core fetch wrapper ──────────────────────────────────── */
async function apiFetch(endpoint, options = {}) {
  const url = endpoint.startsWith('http') ? endpoint : `${API_BASE}${endpoint}`;
  const defaults = {
    credentials: 'include',           // send session cookie
    headers: { 'Content-Type': 'application/json', ...options.headers },
  };
  const res = await fetch(url, { ...defaults, ...options });
  const json = await res.json().catch(() => ({ success: false, message: 'Invalid JSON response' }));
  if (!res.ok && res.status === 401) {
    // Session expired — redirect to login
    window.location.href = '/uiu-portal/auth/login.html';
    return null;
  }
  return json;
}

/* ── GET helper ─────────────────────────────────────────── */
async function apiGet(endpoint, params = {}) {
  const qs = Object.keys(params).length
    ? '?' + new URLSearchParams(params).toString()
    : '';
  return apiFetch(endpoint + qs, { method: 'GET' });
}

/* ── POST helper ─────────────────────────────────────────── */
async function apiPost(endpoint, body = {}) {
  return apiFetch(endpoint, {
    method: 'POST',
    body: JSON.stringify(body),
  });
}

/* ── PUT helper ──────────────────────────────────────────── */
async function apiPut(endpoint, body = {}) {
  return apiFetch(endpoint, {
    method: 'PUT',
    body: JSON.stringify(body),
  });
}

/* ── DELETE helper ───────────────────────────────────────── */
async function apiDelete(endpoint) {
  return apiFetch(endpoint, { method: 'DELETE' });
}

/* ═══════════════════════════════════════════════════════════
   AUTH
   ═══════════════════════════════════════════════════════════ */

const Auth = {
  /** Returns current user or null */
  async me() {
    const res = await apiGet('/auth/me.php');
    return res?.success ? res.data : null;
  },

  /** Login — email + password */
  async login(email, password) {
    return apiPost('/auth/login.php', { email, password });
  },

  /** Register */
  async register(payload) {
    return apiPost('/auth/register.php', payload);
  },

  /** Logout */
  async logout() {
    await apiPost('/auth/logout.php');
    window.location.href = '/uiu-portal/auth/login.html';
  },

  /**
   * Call this at the top of every protected page.
   * Loads current user, populates window.CURRENT_USER.
   * Redirects to login if not authenticated.
   */
  async requireAuth() {
    const user = await this.me();
    if (!user) {
      window.location.href = '/uiu-portal/auth/login.html';
      return null;
    }
    window.CURRENT_USER = user;
    return user;
  },
};

/* ═══════════════════════════════════════════════════════════
   USERS
   ═══════════════════════════════════════════════════════════ */
const Users = {
  async list(params = {})   { return apiGet('/users/index.php', params); },
  async profile(id)          { return apiGet(`/users/profile.php?id=${id}`); },
};

/* ═══════════════════════════════════════════════════════════
   PROJECTS
   ═══════════════════════════════════════════════════════════ */
const Projects = {
  async list(params = {})          { return apiGet('/projects/index.php', params); },
  async get(id)                    { return apiGet(`/projects/single.php?id=${id}`); },
  async create(data)               { return apiPost('/projects/index.php', data); },
  async update(id, data)           { return apiPut(`/projects/single.php?id=${id}`, data); },
  async remove(id)                 { return apiDelete(`/projects/single.php?id=${id}`); },
};

/* ═══════════════════════════════════════════════════════════
   TASKS
   ═══════════════════════════════════════════════════════════ */
const Tasks = {
  async list(projectId)            { return apiGet('/tasks/index.php', { project_id: projectId }); },
  async create(data)               { return apiPost('/tasks/index.php', data); },
  async updateStatus(id, status)   { return apiPut('/tasks/update.php', { id, status }); },
};

/* ═══════════════════════════════════════════════════════════
   RESOURCES
   ═══════════════════════════════════════════════════════════ */
const Resources = {
  async list(params = {})          { return apiGet('/resources/index.php', params); },
  async upload(formData)           {
    return apiFetch('/resources/index.php', { method: 'POST', body: formData, headers: {} });
  },
};

/* ═══════════════════════════════════════════════════════════
   DATASETS
   ═══════════════════════════════════════════════════════════ */
const Datasets = {
  async list(params = {})          { return apiGet('/datasets/index.php', params); },
  async star(id)                   { return apiPost('/datasets/star.php', { id }); },
};

/* ═══════════════════════════════════════════════════════════
   BLOGS
   ═══════════════════════════════════════════════════════════ */
const Blogs = {
  async list(params = {})          { return apiGet('/blogs/index.php', params); },
  async get(id)                    { return apiGet(`/blogs/single.php?id=${id}`); },
  async create(data)               { return apiPost('/blogs/index.php', data); },
  async like(id)                   { return apiPost('/blogs/like.php', { id }); },
};

/* ═══════════════════════════════════════════════════════════
   IDEAS
   ═══════════════════════════════════════════════════════════ */
const Ideas = {
  async list(params = {})          { return apiGet('/ideas/index.php', params); },
  async create(data)               { return apiPost('/ideas/index.php', data); },
  async upvote(id)                 { return apiPost('/ideas/upvote.php', { id }); },
};

/* ═══════════════════════════════════════════════════════════
   EVENTS
   ═══════════════════════════════════════════════════════════ */
const EventsAPI = {
  async list(params = {})          { return apiGet('/events/index.php', params); },
  async register(id)               { return apiPost('/events/register.php', { id }); },
};

/* ═══════════════════════════════════════════════════════════
   MESSAGES
   ═══════════════════════════════════════════════════════════ */
const Messages = {
  async conversations()            { return apiGet('/messages/conversations.php'); },
  async getMessages(convId)        { return apiGet('/messages/messages.php', { conversation_id: convId }); },
  async send(convId, content)      { return apiPost('/messages/send.php', { conversation_id: convId, content }); },
};

/* ═══════════════════════════════════════════════════════════
   NOTIFICATIONS
   ═══════════════════════════════════════════════════════════ */
const Notifications = {
  async list()                     { return apiGet('/notifications/index.php'); },
  async markRead(id)               { return apiPost('/notifications/read.php', { id }); },
  async markAllRead()              { return apiPost('/notifications/read.php', { all: true }); },
};

/* ═══════════════════════════════════════════════════════════
   CONTRIBUTIONS & REPUTATION
   ═══════════════════════════════════════════════════════════ */
const Contributions = {
  async get(projectId)             { return apiGet('/contributions/index.php', { project_id: projectId }); },
};
const Reputation = {
  async leaderboard()              { return apiGet('/reputation/index.php'); },
};
