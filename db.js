// ================================================================
//  DIVYA INDUSTRIES — Frontend API Client (replaces localStorage db.js)
//  Connects all HTML pages to the PHP backend.
//  Set API_BASE to your server URL.
// ================================================================

const API_BASE = 'http://localhost/divya-industries/api'; // ← change to your server

const DB = {

  // ─── Token management ────────────────────────────────────────
  getToken()      { return localStorage.getItem('di_token'); },
  setToken(t)     { localStorage.setItem('di_token', t); },
  clearToken()    { localStorage.removeItem('di_token'); localStorage.removeItem('di_user'); },
  getUser()       { try { return JSON.parse(localStorage.getItem('di_user')); } catch { return null; } },
  setUser(u)      { localStorage.setItem('di_user', JSON.stringify(u)); },

  // ─── Core fetch wrapper ──────────────────────────────────────
  async _req(method, path, body = null) {
    const headers = { 'Content-Type': 'application/json' };
    const token = this.getToken();
    if (token) headers['Authorization'] = 'Bearer ' + token;
    const opts = { method, headers };
    if (body && method !== 'GET') opts.body = JSON.stringify(body);
    const res = await fetch(API_BASE + path, opts);
    const data = await res.json().catch(() => ({}));
    if (!res.ok && !data.success) throw new Error(data.error || 'Request failed');
    return data;
  },

  get(path)            { return this._req('GET', path); },
  post(path, body)     { return this._req('POST', path, body); },
  put(path, body)      { return this._req('PUT', path, body); },
  del(path)            { return this._req('DELETE', path); },

  // ─── SESSION ─────────────────────────────────────────────────
  getSession() { return this.getUser(); },
  clearSession() { this.clearToken(); },

  async setSession(data) {
    this.setToken(data.token);
    this.setUser(data.user);
  },

  // ─── AUTH ─────────────────────────────────────────────────────
  async loginAdmin(username, password) {
    const r = await this.post('/login', { role: 'admin', username, password });
    if (r.success) await this.setSession(r);
    return r;
  },

  async loginCustomer(email, password) {
    const r = await this.post('/login', { role: 'customer', email, password });
    if (r.success) await this.setSession(r);
    return r;
  },

  async register(data) {
    return await this.post('/register', data);
  },

  async logout() {
    try { await this.post('/logout', { token: this.getToken() }); } catch {}
    this.clearSession();
  },

  // ─── ORDERS ──────────────────────────────────────────────────
  async getOrders(status = null) {
    const qs = status && status !== 'all' ? `?status=${status}` : '';
    const r = await this.get('/orders' + qs);
    return r.orders || [];
  },

  async getOrdersByUser() {
    // Customer — backend filters by session automatically
    const r = await this.get('/orders');
    return r.orders || [];
  },

  async getOrderById(id) {
    const r = await this.get('/orders/' + id);
    return r.order || null;
  },

  async saveOrder(order) {
    const r = await this.post('/orders', order);
    return r.order;
  },

  // ─── ADMIN ORDER ACTIONS ──────────────────────────────────────
  async confirmOrder(id)      { return this.post(`/orders/${id}/confirm`); },
  async startProcessing(id)   { return this.post(`/orders/${id}/start-production`); },
  async markReadyForPayment(id) { return this.post(`/orders/${id}/enable-payment`); },
  async markDelivered(id)     { return this.post(`/orders/${id}/deliver`); },
  async addTracking(id, stage, note) {
    return this.post(`/orders/${id}/add-tracking`, { stage, note });
  },

  // ─── PAYMENT ─────────────────────────────────────────────────
  async submitPayment(orderId, upiRef = '') {
    return this.post(`/payment/${orderId}/confirm`, { upi_ref: upiRef });
  },

  // ─── FEEDBACK ────────────────────────────────────────────────
  async submitFeedback(orderId, rating, comment) {
    return this.post('/feedback', { order_id: orderId, rating, comment });
  },

  async getAllFeedback() {
    const r = await this.get('/feedback');
    return r.feedback || [];
  },

  // ─── NOTIFICATIONS ────────────────────────────────────────────
  async getNotifications() {
    const r = await this.get('/notifications');
    return r.notifications || [];
  },

  async getUnreadCount() {
    const r = await this.get('/notifications');
    return r.unread_count || 0;
  },

  async markNotifsRead() {
    return this.post('/notifications/read-all');
  },

  // ─── CUSTOMERS (Admin) ────────────────────────────────────────
  async getAllUsers() {
    const r = await this.get('/customers');
    return r.customers || [];
  },

  async getCustomerById(id) {
    const r = await this.get('/customers/' + id);
    return r.customer || null;
  },

  // ─── STATS (Admin) ────────────────────────────────────────────
  async getStats() {
    const r = await this.get('/stats');
    return r;
  },
};

// ─── Global error handler for unauthenticated responses ──────────
window.addEventListener('unhandledrejection', evt => {
  if (evt.reason?.message?.includes('Unauthorized')) {
    DB.clearSession();
    location.href = 'login.html';
  }
});ss