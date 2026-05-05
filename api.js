// ================================================================
//  DIVYA INDUSTRIES — api.js (FULLY FIXED)
// ================================================================

// ⚠️  CHANGE THIS to match your XAMPP folder name exactly
// Check: C:\xampp\htdocs\ — what is your folder called?
// Example: if folder is "divya_industries"  → use that
//          if folder is "divya-industries"  → use that
const API_BASE = 'http://localhost/divya_industries/api';

console.log('✅ api.js loaded. API_BASE =', API_BASE);

// ================================================================
//  SESSION — saves login data to browser localStorage
// ================================================================
const Session = {
    get() {
        try { return JSON.parse(localStorage.getItem('di_session') || 'null'); }
        catch(e) { return null; }
    },
    set(data) {
        try { localStorage.setItem('di_session', JSON.stringify(data)); }
        catch(e) { console.error('Session save failed:', e); }
    },
    clear() {
        try { localStorage.removeItem('di_session'); }
        catch(e) {}
    },
    getToken() { const s = this.get(); return (s && s.token) ? s.token : null; },
    getUser()  { const s = this.get(); return (s && s.user)  ? s.user  : null; },
    isLoggedIn()  { return !!this.getToken(); },
    isAdmin()     { const u = this.getUser(); return !!(u && u.role === 'admin'); },
    isCustomer()  { const u = this.getUser(); return !!(u && u.role === 'customer'); },
};

// ================================================================
//  CORE FETCH — sends JSON to PHP, reads JSON back
// ================================================================
async function apiCall(phpFile, getParams = {}, postBody = null) {

    // Build URL
    const qs  = Object.keys(getParams).length
        ? '?' + new URLSearchParams(getParams).toString()
        : '';
    const url = API_BASE + '/' + phpFile + qs;

    // Build headers
    const headers = { 'Content-Type': 'application/json' };
    const token   = Session.getToken();
    if (token) headers['Authorization'] = 'Bearer ' + token;

    // Build request options
    const options = {
        method:  (postBody !== null) ? 'POST' : 'GET',
        headers: headers,
    };
    if (postBody !== null) {
        options.body = JSON.stringify(postBody);
    }

    console.log('📡 API Call:', options.method, url, postBody || '');

    try {
        const response = await fetch(url, options);
        const rawText  = await response.text();

        console.log('📥 Raw Response (' + response.status + '):', rawText);

        // Parse JSON
        let data;
        try {
            data = JSON.parse(rawText);
        } catch(e) {
            console.error('❌ JSON parse error. Raw response was:', rawText);
            return {
                success: false,
                error: 'Server did not return valid JSON. Check PHP errors. Raw: ' + rawText.substring(0, 200)
            };
        }

        // Handle 401 — session expired
        if (response.status === 401) {
            Session.clear();
            if (!window.location.pathname.includes('login.html')) {
                window.location.href = 'login.html';
            }
        }

        return data;

    } catch(networkErr) {
        console.error('❌ Network error:', networkErr);
        return {
            success: false,
            error: 'Cannot reach server. Make sure XAMPP Apache + MySQL are running.\nURL tried: ' + url
        };
    }
}

// ================================================================
//  AUTH
// ================================================================
const API = {

    async loginAdmin(username, password) {
        const r = await apiCall('auth.php', { action: 'login' }, {
            role: 'admin',
            username: username,
            password: password
        });
        if (r && r.success && r.token) {
            Session.set({ token: r.token, user: r.user });
            console.log('✅ Admin session saved:', r.user);
        }
        return r;
    },

    async loginCustomer(email, password) {
        const r = await apiCall('auth.php', { action: 'login' }, {
            role: 'customer',
            username: email,
            password: password
        });
        if (r && r.success && r.token) {
            Session.set({ token: r.token, user: r.user });
            console.log('✅ Customer session saved:', r.user);
        }
        return r;
    },

    async register(data) {
        return await apiCall('auth.php', { action: 'register' }, data);
    },

    async logout() {
        await apiCall('auth.php', { action: 'logout' }, {});
        Session.clear();
    },

    async me() {
        return await apiCall('auth.php', { action: 'me' });
    },

    // ORDERS
    async getOrders(status = 'all') {
        const params = {};
        if (status && status !== 'all') params.status = status;
        return await apiCall('orders.php', params);
    },

    async getOrder(id) {
        return await apiCall('orders.php', { id: id });
    },

    async placeOrder(data) {
        return await apiCall('orders.php', {}, data);
    },

    async confirmOrder(id)       { return await apiCall('orders.php', { action: 'confirm',          id: id }, {}); },
    async startProduction(id)    { return await apiCall('orders.php', { action: 'start_production',  id: id }, {}); },
    async enablePayment(id)      { return await apiCall('orders.php', { action: 'enable_payment',    id: id }, {}); },
    async deliverOrder(id)       { return await apiCall('orders.php', { action: 'deliver',           id: id }, {}); },

    async addTracking(id, stage, note) {
        return await apiCall('orders.php', { action: 'add_tracking', id: id }, {
            stage: stage,
            note:  note || ''
        });
    },

    // PAYMENT
    async getPayment(orderId) {
        return await apiCall('payment.php', { id: orderId });
    },

    async confirmPayment(orderId, upiRef) {
        return await apiCall('payment.php', {}, {
            order_id: orderId,
            upi_ref:  upiRef || ''
        });
    },

    // NOTIFICATIONS
    async getNotifications() {
        return await apiCall('notifications.php', {});
    },

    async markAllRead() {
        return await apiCall('notifications.php', { action: 'read_all' }, {});
    },

    // FEEDBACK
    async getFeedback() {
        return await apiCall('feedback.php', {});
    },

    async submitFeedback(orderId, rating, comment) {
        return await apiCall('feedback.php', {}, {
            order_id: orderId,
            rating:   rating,
            comment:  comment || ''
        });
    },

    // CUSTOMERS (admin)
    async getCustomers()   { return await apiCall('customers.php', {}); },
    async getCustomer(id)  { return await apiCall('customers.php', { id: id }); },

    // STATS (admin)
    async getStats()       { return await apiCall('stats.php', {}); },
};

window.API     = API;
window.Session = Session;