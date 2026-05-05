<?php
// ================================================================
//  DIVYA INDUSTRIES — Orders API
//  File: api/orders.php
//  Routes handled by index.php → handleOrders()
// ================================================================

function handleOrders(string $method, ?string $id, ?string $action): void {

    // ── GET /api/orders  (Admin: all | Customer: own) ─────────────
    if ($method === 'GET' && !$id) {
        $session = Auth::verify();

        if ($session['user_role'] === 'admin') {
            $status = $_GET['status'] ?? null;
            if ($status && $status !== 'all') {
                $stmt = db()->prepare("SELECT * FROM v_orders_full WHERE status = ? ORDER BY created_at DESC");
                $stmt->execute([$status]);
            } else {
                $stmt = db()->query("SELECT * FROM v_orders_full ORDER BY created_at DESC");
            }
        } else {
            $stmt = db()->prepare("SELECT * FROM v_orders_full WHERE customer_id = ? ORDER BY created_at DESC");
            $stmt->execute([$session['user_id']]);
        }

        $orders = $stmt->fetchAll();
        // Attach tracking to each order
        foreach ($orders as &$o) {
            $t = db()->prepare("SELECT stage, note, created_at AS time FROM order_tracking WHERE order_id = ? ORDER BY created_at ASC");
            $t->execute([$o['order_id']]);
            $o['tracking'] = $t->fetchAll();
        }
        jsonSuccess(['orders' => $orders]);
    }

    // ── GET /api/orders/{id} ──────────────────────────────────────
    elseif ($method === 'GET' && $id && !$action) {
        $session = Auth::verify();
        $stmt = db()->prepare("SELECT * FROM v_orders_full WHERE order_id = ?");
        $stmt->execute([$id]);
        $order = $stmt->fetch();
        if (!$order) jsonError('Order not found', 404);
        if ($session['user_role'] === 'customer' && $order['customer_id'] != $session['user_id']) {
            jsonError('Forbidden', 403);
        }
        $t = db()->prepare("SELECT stage, note, created_at AS time FROM order_tracking WHERE order_id = ? ORDER BY created_at ASC");
        $t->execute([$id]);
        $order['tracking'] = $t->fetchAll();
        jsonSuccess(['order' => $order]);
    }

    // ── POST /api/orders  (Customer: place order) ─────────────────
    elseif ($method === 'POST' && !$id) {
        $session = Auth::verify('customer');

        $required = ['part_type','material','component','qty','unit_price','total','priority','priority_days'];
        foreach ($required as $f) {
            if (input($f) === null) jsonError("Field '$f' is required");
        }

        $orderId = generateOrderId();

        try {
            $stmt = db()->prepare("CALL sp_place_order(?,?,?,?,?,?,?,?,?,?,?)");
            $stmt->execute([
                $orderId,
                $session['user_id'],
                input('part_type'),
                input('material'),
                input('component'),
                (int)input('qty'),
                (float)input('unit_price'),
                (float)input('total'),
                input('priority'),
                (int)input('priority_days'),
                input('notes', null),
            ]);
        } catch (PDOException $e) {
            jsonError('Failed to place order: ' . $e->getMessage(), 500);
        }

        $stmt = db()->prepare("SELECT * FROM v_orders_full WHERE order_id = ?");
        $stmt->execute([$orderId]);
        jsonSuccess(['order' => $stmt->fetch()], 'Order placed successfully');
    }

    // ── POST /api/orders/{id}/{action}  (Admin actions) ──────────
    elseif ($method === 'POST' && $id && $action) {
        $session = Auth::verify('admin');

        // Verify order exists
        $stmt = db()->prepare("SELECT id FROM orders WHERE id = ?");
        $stmt->execute([$id]);
        if (!$stmt->fetch()) jsonError('Order not found', 404);

        switch ($action) {
            case 'confirm':
                db()->prepare("CALL sp_confirm_order(?)")->execute([$id]);
                jsonSuccess([], 'Order confirmed');

            case 'start-production':
                db()->prepare("CALL sp_start_production(?)")->execute([$id]);
                jsonSuccess([], 'Production started');

            case 'enable-payment':
                db()->prepare("CALL sp_enable_payment(?)")->execute([$id]);
                jsonSuccess([], 'Payment enabled');

            case 'deliver':
                db()->prepare("CALL sp_deliver_order(?)")->execute([$id]);
                jsonSuccess([], 'Order marked as delivered');

            case 'add-tracking':
                $stage = input('stage');
                $note  = input('note', '');
                if (!$stage) jsonError('Stage name required');

                $stmt = db()->prepare("
                    INSERT INTO order_tracking (order_id, stage, note) VALUES (?, ?, ?)
                ");
                $stmt->execute([$id, $stage, $note]);

                // Get customer id for notification
                $cust = db()->prepare("SELECT customer_id FROM orders WHERE id = ?");
                $cust->execute([$id]);
                $custId = $cust->fetch()['customer_id'];

                $stmt = db()->prepare("
                    INSERT INTO notifications (to_user, message, type, ref_id)
                    VALUES (?, ?, 'tracking', ?)
                ");
                $stmt->execute([(string)$custId, "Order $id: $stage", $id]);

                jsonSuccess([], 'Tracking update added');

            default:
                jsonError('Unknown action', 404);
        }
    }

    else {
        jsonError('Method not allowed', 405);
    }
}