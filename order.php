<?php
declare(strict_types=1);

require __DIR__ . '/../backend/cors.php';
require __DIR__ . '/../backend/pdo_conn.php';

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['ok' => false, 'error' => 'Method Not Allowed']);
    exit;
}

$data = json_decode(file_get_contents('php://input'), true);

if (!is_array($data)) {
    http_response_code(400);
    echo json_encode(['ok' => false, 'error' => 'Invalid JSON']);
    exit;
}

$userId = $_SESSION['user_id'] ?? null;
$restaurantId = $data['restaurant_id'] ?? null;
$restaurantName = trim((string)($data['restaurant_name'] ?? 'FoodHub Restaurant'));
$items = $data['items'] ?? [];
$customerName = trim((string)($data['customer_name'] ?? ''));
$customerPhone = trim((string)($data['customer_phone'] ?? ''));
$deliveryAddress = trim((string)($data['delivery_address'] ?? ''));
$deliveryCity = trim((string)($data['delivery_city'] ?? ''));
$paymentMethod = (string)($data['payment_method'] ?? 'cash');
$specialInstructions = trim((string)($data['special_instructions'] ?? ''));

if (!in_array($paymentMethod, ['cash', 'card', 'online'], true)) {
    $paymentMethod = 'online';
}

if (empty($items) || !is_array($items)) {
    http_response_code(400);
    echo json_encode(['ok' => false, 'error' => 'Invalid items']);
    exit;
}

if ($customerName === '' || $customerPhone === '' || $deliveryAddress === '') {
    http_response_code(400);
    echo json_encode(['ok' => false, 'error' => 'Missing delivery information']);
    exit;
}

try {
    $conn->beginTransaction();

    if (!$userId) {
        $guestEmail = 'guest@foodhub.local';
        $guestStmt = $conn->prepare('SELECT user_id FROM users WHERE email_id = ? LIMIT 1');
        $guestStmt->execute([$guestEmail]);
        $guest = $guestStmt->fetch();

        if ($guest) {
            $userId = (int)$guest['user_id'];
        } else {
            $guestInsert = $conn->prepare('
                INSERT INTO users (name, email_id, phone, password, address, city)
                VALUES (?, ?, ?, ?, ?, ?)
            ');
            $guestInsert->execute([
                'Guest Customer',
                $guestEmail,
                '9800000000',
                password_hash(bin2hex(random_bytes(8)), PASSWORD_BCRYPT),
                'Guest checkout',
                'Butwal'
            ]);
            $userId = (int)$conn->lastInsertId();
        }
    }

    if (!$restaurantId) {
        $restaurantLookup = $conn->prepare('SELECT restaurant_id FROM restaurants WHERE name = ? LIMIT 1');
        $restaurantLookup->execute([$restaurantName]);
        $restaurant = $restaurantLookup->fetch();

        if ($restaurant) {
            $restaurantId = (int)$restaurant['restaurant_id'];
        } else {
            $restaurantInsert = $conn->prepare('
                INSERT INTO restaurants (name, description, phone, email, address, city, delivery_fee, rating)
                VALUES (?, ?, ?, ?, ?, ?, ?, ?)
            ');
            $restaurantInsert->execute([
                $restaurantName,
                'FoodHub Nepal restaurant',
                '9800000000',
                strtolower(preg_replace('/[^a-z0-9]+/i', '.', $restaurantName)) . '@foodhub.local',
                'Butwal',
                'Butwal',
                50,
                5.0
            ]);
            $restaurantId = (int)$conn->lastInsertId();
        }
    }

    $orderNumber = 'ORD-' . date('YmdHis') . '-' . random_int(1000, 9999);
    $subtotal = 0.0;
    $taxRate = 0.13;
    $resolvedItems = [];

    $restStmt = $conn->prepare('SELECT delivery_fee FROM restaurants WHERE restaurant_id = ?');
    $restStmt->execute([$restaurantId]);
    $restaurant = $restStmt->fetch();
    $deliveryFee = (float)($restaurant['delivery_fee'] ?? 50);

    foreach ($items as $item) {
        $foodId = $item['food_id'] ?? null;
        $quantity = max(1, (int)($item['quantity'] ?? 1));
        $itemName = trim((string)($item['name'] ?? ''));
        $itemPrice = isset($item['price']) ? (float)$item['price'] : 0.0;

        if ($foodId) {
            $foodStmt = $conn->prepare('SELECT food_id, price FROM foods WHERE food_id = ? AND restaurant_id = ?');
            $foodStmt->execute([$foodId, $restaurantId]);
            $food = $foodStmt->fetch();
        } else {
            if ($itemName === '' || $itemPrice <= 0) {
                throw new RuntimeException('Invalid food item');
            }

            $foodStmt = $conn->prepare('SELECT food_id, price FROM foods WHERE restaurant_id = ? AND name = ? LIMIT 1');
            $foodStmt->execute([$restaurantId, $itemName]);
            $food = $foodStmt->fetch();

            if (!$food) {
                $foodInsert = $conn->prepare('
                    INSERT INTO foods (restaurant_id, name, description, price, availability, rating)
                    VALUES (?, ?, ?, ?, 1, 5.0)
                ');
                $foodInsert->execute([$restaurantId, $itemName, 'Added from FoodHub order page', $itemPrice]);
                $food = ['food_id' => (int)$conn->lastInsertId(), 'price' => $itemPrice];
            }
        }

        if (!$food) {
            throw new RuntimeException('Invalid food item');
        }

        $unitPrice = (float)$food['price'];
        $subtotal += $unitPrice * $quantity;
        $resolvedItems[] = [
            'food_id' => (int)$food['food_id'],
            'quantity' => $quantity,
            'unit_price' => $unitPrice
        ];
    }

    if (empty($resolvedItems)) {
        throw new RuntimeException('No valid order items');
    }

    $tax = round($subtotal * $taxRate, 2);
    $totalAmount = $subtotal + $deliveryFee + $tax;

    $orderStmt = $conn->prepare('
        INSERT INTO orders (
            user_id, restaurant_id, order_number, customer_name, customer_phone,
            delivery_address, delivery_city, subtotal, delivery_fee, tax, total_amount,
            payment_method, payment_status, order_status, special_instructions, estimated_delivery_time
        ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
    ');

    $paymentStatus = ($paymentMethod === 'cash') ? 'pending' : 'completed';
    $orderStmt->execute([
        $userId,
        $restaurantId,
        $orderNumber,
        $customerName,
        $customerPhone,
        $deliveryAddress,
        $deliveryCity,
        $subtotal,
        $deliveryFee,
        $tax,
        $totalAmount,
        $paymentMethod,
        $paymentStatus,
        'pending',
        $specialInstructions,
        45
    ]);

    $orderId = (int)$conn->lastInsertId();

    $itemStmt = $conn->prepare('
        INSERT INTO order_items (order_id, food_id, quantity, unit_price)
        VALUES (?, ?, ?, ?)
    ');

    foreach ($resolvedItems as $item) {
        $itemStmt->execute([$orderId, $item['food_id'], $item['quantity'], $item['unit_price']]);
    }

    $paymentStmt = $conn->prepare('
        INSERT INTO payments (order_id, user_id, amount, payment_method, payment_status)
        VALUES (?, ?, ?, ?, ?)
    ');
    $paymentStmt->execute([$orderId, $userId, $totalAmount, $paymentMethod, $paymentStatus]);

    $cartClear = $conn->prepare('DELETE FROM cart WHERE user_id = ? AND restaurant_id = ?');
    $cartClear->execute([$userId, $restaurantId]);

    $conn->commit();

    http_response_code(201);
    echo json_encode([
        'ok' => true,
        'message' => 'Order placed successfully',
        'order_id' => $orderId,
        'order_number' => $orderNumber,
        'total_amount' => (float)$totalAmount
    ]);
} catch (Throwable $e) {
    if ($conn->inTransaction()) {
        $conn->rollBack();
    }

    http_response_code(500);
    echo json_encode(['ok' => false, 'error' => 'Order processing failed']);
}
