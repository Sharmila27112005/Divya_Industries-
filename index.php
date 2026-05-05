<?php
// ================================================================
//  DIVYA INDUSTRIES — API Router
//  File: api/index.php
//  Base URL: /api/
// ================================================================

// ─── CORS Headers ────────────────────────────────────────────────
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, PUT, DELETE, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, Authorization');
header('Content-Type: application/json; charset=utf-8');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') { http_response_code(204); exit; }

// ─── Bootstrap ───────────────────────────────────────────────────
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../config/auth.php';

// ─── Route Parsing ───────────────────────────────────────────────
$uri    = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
$uri    = preg_replace('#^/api/?#', '', $uri);
$parts  = array_values(array_filter(explode('/', $uri)));
$method = $_SERVER['REQUEST_METHOD'];

$resource = $parts[0] ?? '';
$id       = $parts[1] ?? null;
$action   = $parts[2] ?? null;

// ─── Route Dispatch ───────────────────────────────────────────────
switch ($resource) {

    // ── AUTH ──────────────────────────────────────────────────────
    case 'login':
        requireMethod('POST');
        $role     = input('role', 'customer');
        $username = input('username') ?? input('email');
        $password = input('password');

        if (!$username || !$password) jsonError('Username and password required');

        if ($role === 'admin') {
            $result = Auth::loginAdmin($username, $password);
        } else {
            $result = Auth::loginCustomer($username, $password);
        }
        jsonResponse($result, $result['success'] ? 200 : 401);
        break;

    case 'register':
        requireMethod('POST');
        $required = ['first_name','last_name','email','phone','password'];
        foreach ($required as $f) {
            if (!input($f)) jsonError("Field '$f' is required");
        }
        if (strlen(input('password')) < 6) jsonError('Password must be at least 6 characters');
        $result = Auth::register([
            'first_name' => trim(input('first_name')),
            'last_name'  => trim(input('last_name')),
            'email'      => strtolower(trim(input('email'))),
            'phone'      => trim(input('phone')),
            'password'   => input('password'),
            'company'    => trim(input('company', '')),
            'biz_type'   => trim(input('biz_type', '')),
            'city'       => trim(input('city', '')),
        ]);
        jsonResponse($result, $result['success'] ? 201 : 409);
        break;

    case 'logout':
        requireMethod('POST');
        $token = input('token') ?? (explode(' ', $_SERVER['HTTP_AUTHORIZATION'] ?? ' ')[1] ?? '');
        Auth::logout($token);
        jsonSuccess([], 'Logged out');
        break;

    // ── ORDERS ────────────────────────────────────────────────────
    case 'orders':
        require_once __DIR__ . '/orders.php';
        handleOrders($method, $id, $action);
        break;

    // ── CUSTOMERS (Admin) ──────────────────────────────────────────
    case 'customers':
        require_once __DIR__ . '/customers.php';
        handleCustomers($method, $id);
        break;

    // ── NOTIFICATIONS ─────────────────────────────────────────────
    case 'notifications':
        require_once __DIR__ . '/notifications.php';
        handleNotifications($method, $id);
        break;

    // ── DASHBOARD STATS (Admin) ───────────────────────────────────
    case 'stats':
        $session = Auth::verify('admin');
        $row = db()->query("SELECT * FROM v_revenue_summary")->fetch();
        $customers = db()->query("SELECT COUNT(*) AS cnt FROM customers")->fetch()['cnt'];
        jsonSuccess([
            'total_orders'     => (int)($row['total_orders'] ?? 0),
            'pending_orders'   => (int)($row['pending_orders'] ?? 0),
            'total_revenue'    => (float)($row['total_revenue'] ?? 0),
            'delivered_orders' => (int)($row['delivered_orders'] ?? 0),
            'avg_rating'       => round((float)($row['avg_rating'] ?? 0), 1),
            'total_customers'  => (int)$customers,
        ]);
        break;

    // ── FEEDBACK ─────────────────────────────────────────────────
    case 'feedback':
        require_once __DIR__ . '/feedback.php';
        handleFeedback($method, $id);
        break;

    // ── PAYMENT ───────────────────────────────────────────────────
    case 'payment':
        require_once __DIR__ . '/payment.php';
        handlePayment($method, $id, $action);
        break;

    // ── ME (current session user info) ────────────────────────────
    case 'me':
        $session = Auth::verify();
        if ($session['user_role'] === 'admin') {
            $user = db()->prepare("SELECT id,username,name,email FROM admins WHERE id=?")->execute([$session['user_id']]);
            jsonSuccess(['user' => ['id'=>$session['user_id'],'name'=>$session['user_name'],'role'=>'admin']]);
        } else {
            $stmt = db()->prepare("SELECT id,first_name,last_name,email,phone,company,biz_type,city FROM customers WHERE id=?");
            $stmt->execute([$session['user_id']]);
            $user = $stmt->fetch();
            jsonSuccess(['user' => array_merge($user, ['role'=>'customer','name'=>$user['first_name'].' '.$user['last_name']])]);
        }
        break;

    default:
        jsonError('Endpoint not found', 404);
}