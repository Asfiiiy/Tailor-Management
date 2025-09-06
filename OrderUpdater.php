<?php
class OrderUpdater {
    private $conn;
    private $store_id;
    private $user_id;

    public function __construct($db_connection, $store_id, $user_id) {
        $this->conn = $db_connection;
        $this->store_id = $store_id;
        $this->user_id = $user_id;
    }

    public function fetchOrderDetails($order_id) {
        $stmt = $this->conn->prepare("
            SELECT o.subtotal, o.discount AS previous_discount, o.total, o.paid AS advance_payment, 
                   o.remaining, c.id AS customer_id, c.name AS customer_name
            FROM orders o 
            JOIN customers c ON o.customer_id = c.id 
            WHERE o.id = ? AND o.store_id = ?
        ");
        if (!$stmt) {
            error_log("OrderUpdater::fetchOrderDetails - Prepare failed: " . $this->conn->error);
            return ['error' => "Database preparation error."];
        }
        $stmt->bind_param("ii", $order_id, $this->store_id);
        if (!$stmt->execute()) {
            error_log("OrderUpdater::fetchOrderDetails - Execute failed: " . $stmt->error);
            return ['error' => "Database execution error."];
        }
        $result = $stmt->get_result();
        $order = $result->fetch_assoc();
        $stmt->close();
        return $order ? $order : false;
    }

    public function recordPayment($order_id, $discount, $payment, $details) {
        $response = ['success' => false, 'message' => ''];

        if ($order_id <= 0 || $discount < 0 || $payment < 0) {
            $response['message'] = "Invalid input values.";
            return $response;
        }

        $order = $this->fetchOrderDetails($order_id);
        if (!$order || isset($order['error'])) {
            $response['message'] = $order['error'] ?? "Order not found.";
            return $response;
        }

        $subtotal = floatval($order['subtotal']);
        $previous_discount = floatval($order['previous_discount']);
        $advance_payment = floatval($order['advance_payment']);
        $remaining = floatval($order['remaining']);

        $new_discount = $previous_discount + $discount;
        $new_paid = $advance_payment + $payment;
        $new_remaining = $subtotal - $new_discount - $new_paid;

        if ($new_remaining < 0) {
            $response['message'] = "Payment exceeds the remaining balance.";
            return $response;
        }

        $payment_date = date('Y-m-d');
        $due = $new_remaining;

        $this->conn->begin_transaction();

        try {
            $insert_stmt = $this->conn->prepare("
                INSERT INTO customer_payments 
                (store_id, order_id, customer_id, payment_date, subtotal, previous_discount, discount, total, 
                 advance_payment, remaining, payment, due, details) 
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
            ");
            if (!$insert_stmt) {
                throw new Exception("Prepare failed for customer_payments: " . $this->conn->error);
            }
            $insert_stmt->bind_param(
                "iiisdddddddds",
                $this->store_id,
                $order_id,
                $order['customer_id'],
                $payment_date,
                $subtotal,
                $previous_discount,
                $discount,
                $order['total'],
                $advance_payment,
                $new_remaining,
                $payment,
                $due,
                $details
            );
            if (!$insert_stmt->execute()) {
                throw new Exception("Execute failed for customer_payments: " . $insert_stmt->error);
            }
            $insert_stmt->close();

            $update_stmt = $this->conn->prepare("
                UPDATE orders 
                SET discount = ?, paid = ?, remaining = ? 
                WHERE id = ? AND store_id = ?
            ");
            if (!$update_stmt) {
                throw new Exception("Prepare failed for orders update: " . $this->conn->error);
            }
            $update_stmt->bind_param("ddiii", $new_discount, $new_paid, $new_remaining, $order_id, $this->store_id);
            if (!$update_stmt->execute()) {
                throw new Exception("Execute failed for orders update: " . $update_stmt->error);
            }
            $update_stmt->close();

            $this->conn->commit();
            $response['success'] = true;
            $response['message'] = "Payment recorded successfully!";
        } catch (Exception $e) {
            $this->conn->rollback();
            error_log("OrderUpdater::recordPayment - " . $e->getMessage());
            $response['message'] = "An error occurred: " . $e->getMessage();
        }

        return $response;
    }

    public function fetchAllOrders() { 
        // Modify the query to exclude orders where the remaining balance is 0 (fully paid)
        $stmt = $this->conn->prepare("
            SELECT id 
            FROM orders 
            WHERE store_id = ? 
            AND remaining > 0  -- Only include orders with a remaining balance greater than 0
            ORDER BY id DESC
        ");
        
        if (!$stmt) {
            error_log("OrderUpdater::fetchAllOrders - Prepare failed: " . $this->conn->error);
            return false;
        }
    
        $stmt->bind_param("i", $this->store_id);
    
        if (!$stmt->execute()) {
            error_log("OrderUpdater::fetchAllOrders - Execute failed: " . $stmt->error);
            return false;
        }
    
        $result = $stmt->get_result();
        $stmt->close();
    
        return $result;
    }
    
    
    
}
?>
