<?php
// ================================================================
//  DIVYA INDUSTRIES — Payment API
//  File: api/payment.php
// ================================================================

function handlePayment(string $method, ?string $id, ?string $action): void {

    // POST /api/payment/{orderId}/confirm  — Customer confirms payment
    if ($method === 'POST' && $id && $action === 'confirm') {
        $session = Auth::verify('customer');

        $stmt = db()->prepare("SELECT * FROM orders WHERE id = ? AND customer_id = ?");
        $stmt->execute([$id, $session['user_id']]);
        $order = $stmt->fetch();
        if (!$order) jsonError('Order not found or access denied', 404);
        if (!$order['payment_enabled']) jsonError('Payment not yet enabled for this order', 400);
        if ($order['payment_done'])    jsonError('Payment already confirmed', 409);

        $upiRef = input('upi_ref', 'CUST-' . strtoupper(uniqid()));
        db()->prepare("CALL sp_confirm_payment(?, ?)")->execute([$id, $upiRef]);
        jsonSuccess([], 'Payment confirmed successfully');
    }

    // GET /api/payment/{orderId} — Get payment info
    elseif ($method === 'GET' && $id) {
        $session = Auth::verify();
        $stmt = db()->prepare("SELECT p.*, o.total FROM payments p JOIN orders o ON o.id = p.order_id WHERE p.order_id = ?");
        $stmt->execute([$id]);
        $payment = $stmt->fetch();
        if (!$payment) jsonError('Payment record not found', 404);
        jsonSuccess(['payment' => $payment]);
    }

    else {
        jsonError('Method not allowed', 405);
    }
}


// ================================================================
//  DIVYA INDUSTRIES — Notifications API
//  File: api/notifications.php
// ================================================================

function handleNotifications(string $method, ?string $id): void {

    // GET /api/notifications — Get notifications for current user
    if ($method === 'GET') {
        $session = Auth::verify();
        $userId  = $session['user_role'] === 'admin' ? 'admin' : (string)$session['user_id'];

        $stmt = db()->prepare("
            SELECT * FROM notifications
            WHERE to_user = ?
            ORDER BY created_at DESC
            LIMIT 100
        ");
        $stmt->execute([$userId]);
        $notifs = $stmt->fetchAll();

        $unread = (int)db()->prepare("SELECT COUNT(*) FROM notifications WHERE to_user = ? AND is_read = 0")
                           ->execute([$userId]) ? db()->prepare("SELECT COUNT(*) FROM notifications WHERE to_user = ? AND is_read = 0")->execute([$userId]) : 0;

        // Count unread separately
        $stmt2 = db()->prepare("SELECT COUNT(*) AS cnt FROM notifications WHERE to_user = ? AND is_read = 0");
        $stmt2->execute([$userId]);
        $unreadCount = (int)$stmt2->fetch()['cnt'];

        jsonSuccess(['notifications' => $notifs, 'unread_count' => $unreadCount]);
    }

    // POST /api/notifications/read-all — Mark all as read
    elseif ($method === 'POST' && $id === 'read-all') {
        $session = Auth::verify();
        $userId  = $session['user_role'] === 'admin' ? 'admin' : (string)$session['user_id'];
        db()->prepare("UPDATE notifications SET is_read = 1 WHERE to_user = ?")->execute([$userId]);
        jsonSuccess([], 'All notifications marked as read');
    }

    // POST /api/notifications/{id}/read — Mark single notification read
    elseif ($method === 'POST' && $id) {
        $session = Auth::verify();
        $userId  = $session['user_role'] === 'admin' ? 'admin' : (string)$session['user_id'];
        db()->prepare("UPDATE notifications SET is_read = 1 WHERE id = ? AND to_user = ?")->execute([$id, $userId]);
        jsonSuccess([], 'Notification marked as read');
    }

    else {
        jsonError('Method not allowed', 405);
    }
}


// ================================================================
//  DIVYA INDUSTRIES — Customers API (Admin only)
//  File: api/customers.php
// ================================================================

function handleCustomers(string $method, ?string $id): void {

    // GET /api/customers — List all customers
    if ($method === 'GET' && !$id) {
        Auth::verify('admin');
        $stmt = db()->query("
            SELECT
              c.id, c.first_name, c.last_name,
              CONCAT(c.first_name,' ',c.last_name) AS name,
              c.email, c.phone, c.company, c.biz_type, c.city,
              c.is_active, c.created_at,
              COUNT(o.id) AS order_count,
              IFNULL(SUM(CASE WHEN o.payment_done=1 THEN o.total ELSE 0 END),0) AS total_spent
            FROM customers c
            LEFT JOIN orders o ON o.customer_id = c.id
            GROUP BY c.id
            ORDER BY c.created_at DESC
        ");
        jsonSuccess(['customers' => $stmt->fetchAll()]);
    }

    // GET /api/customers/{id} — Single customer with orders
    elseif ($method === 'GET' && $id) {
        Auth::verify('admin');
        $stmt = db()->prepare("SELECT * FROM customers WHERE id = ?");
        $stmt->execute([$id]);
        $customer = $stmt->fetch();
        if (!$customer) jsonError('Customer not found', 404);

        $orders = db()->prepare("SELECT * FROM v_orders_full WHERE customer_id = ? ORDER BY created_at DESC");
        $orders->execute([$id]);
        $customer['orders'] = $orders->fetchAll();

        jsonSuccess(['customer' => $customer]);
    }

    // PUT /api/customers/{id}/toggle — Enable/disable customer
    elseif ($method === 'PUT' && $id) {
        Auth::verify('admin');
        $stmt = db()->prepare("UPDATE customers SET is_active = NOT is_active WHERE id = ?");
        $stmt->execute([$id]);
        jsonSuccess([], 'Customer status updated');
    }

    else {
        jsonError('Method not allowed', 405);
    }
}


// ================================================================
//  DIVYA INDUSTRIES — Feedback API
//  File: api/feedback.php
// ================================================================

function handleFeedback(string $method, ?string $id): void {

    // GET /api/feedback — All feedback (Admin)
    if ($method === 'GET' && !$id) {
        Auth::verify('admin');
        $stmt = db()->query("
            SELECT f.*, o.part_type, o.component, o.material,
                   CONCAT(c.first_name,' ',c.last_name) AS customer_name, c.email
            FROM feedback f
            JOIN orders o ON o.id = f.order_id
            JOIN customers c ON c.id = f.customer_id
            ORDER BY f.created_at DESC
        ");
        jsonSuccess(['feedback' => $stmt->fetchAll()]);
    }

    // POST /api/feedback — Submit feedback (Customer)
    elseif ($method === 'POST') {
        $session = Auth::verify('customer');
        $orderId = input('order_id');
        $rating  = (int)input('rating');
        $comment = input('comment', '');

        if (!$orderId || $rating < 1 || $rating > 5) jsonError('order_id and rating (1-5) required');

        // Verify order belongs to customer and is delivered
        $stmt = db()->prepare("SELECT * FROM orders WHERE id = ? AND customer_id = ?");
        $stmt->execute([$orderId, $session['user_id']]);
        $order = $stmt->fetch();
        if (!$order) jsonError('Order not found', 404);
        if ($order['status'] !== 'delivered') jsonError('Order not yet delivered', 400);
        if ($order['feedback_given']) jsonError('Feedback already submitted', 409);

        db()->prepare("CALL sp_submit_feedback(?, ?, ?)")->execute([$orderId, $rating, $comment]);
        jsonSuccess([], 'Feedback submitted successfully');
    }

    // GET /api/feedback/{orderId} — Single order feedback
    elseif ($method === 'GET' && $id) {
        Auth::verify();
        $stmt = db()->prepare("SELECT * FROM feedback WHERE order_id = ?");
        $stmt->execute([$id]);
        $fb = $stmt->fetch();
        if (!$fb) jsonError('No feedback found for this order', 404);
        jsonSuccess(['feedback' => $fb]);
    }

    else {
        jsonError('Method not allowed', 405);
    }
}