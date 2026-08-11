<?php
/**
 * AJAX cart actions: add / update / remove / buy_now / totals / apply_coupon / remove_coupon
 * Guests -> PHP session, logged in -> database.
 */

require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';

header('Content-Type: application/json');

if (!isPost()) {
    http_response_code(405);
    echo json_encode(['ok' => false, 'message' => 'Method not allowed']);
    exit;
}

requireCsrf();

$action = post('action');
$productId = (int)post('product_id', 0);
$qty = max(1, (int)post('qty', 1));

$pdo = getDB();
$response = ['ok' => false, 'message' => 'Invalid action'];

function cartResponse(bool $ok, string $message): array
{
    return ['ok' => $ok, 'message' => $message, 'count' => cartCount()];
}

switch ($action) {
    case 'add':
    case 'buy_now':
        if ($productId <= 0) {
            echo json_encode(cartResponse(false, 'Invalid product.'));
            exit;
        }
        $stmt = $pdo->prepare('SELECT * FROM products WHERE id = ? AND status = 1');
        $stmt->execute([$productId]);
        $product = $stmt->fetch();
        if (!$product) {
            echo json_encode(cartResponse(false, 'Product not found.'));
            exit;
        }
        if ((int)$product['stock'] < $qty) {
            echo json_encode(cartResponse(false, 'Only ' . (int)$product['stock'] . ' items available.'));
            exit;
        }

        if (isLoggedIn()) {
            $stmt = $pdo->prepare('SELECT id, quantity FROM cart WHERE user_id = ? AND product_id = ?');
            $stmt->execute([$_SESSION['user_id'], $productId]);
            $existing = $stmt->fetch();
            if ($existing) {
                $newQty = min((int)$product['stock'], (int)$existing['quantity'] + $qty);
                $pdo->prepare('UPDATE cart SET quantity = ? WHERE id = ?')->execute([$newQty, $existing['id']]);
            } else {
                $pdo->prepare('INSERT INTO cart (user_id, product_id, quantity) VALUES (?, ?, ?)')
                    ->execute([$_SESSION['user_id'], $productId, $qty]);
            }
        } else {
            $cart = $_SESSION['cart'] ?? [];
            $key = (string)$productId;
            if (isset($cart[$key])) {
                $cart[$key]['qty'] = min((int)$product['stock'], (int)$cart[$key]['qty'] + $qty);
            } else {
                $cart[$key] = ['product_id' => $productId, 'qty' => $qty];
            }
            // trim after adding
            $cart = array_slice($cart, 0, 100, true);
            $_SESSION['cart'] = $cart;
        }

        if ($action === 'buy_now') {
            // Persist a one-time buy-now cart state, then redirect to checkout
            $_SESSION['buy_now'] = ['product_id' => $productId, 'qty' => $qty];
            $response = ['ok' => true, 'message' => 'Ready', 'count' => cartCount(), 'redirect' => url('checkout.php?buynow=1')];
        } else {
            $response = cartResponse(true, 'Added to cart');
        }
        break;

    case 'update':
        if ($productId <= 0 || $qty < 1) {
            echo json_encode(cartResponse(false, 'Invalid quantity.'));
            exit;
        }
        $stmt = $pdo->prepare('SELECT stock FROM products WHERE id = ?');
        $stmt->execute([$productId]);
        $stock = (int)$stmt->fetchColumn();
        if ($qty > $stock) {
            echo json_encode(cartResponse(false, 'Only ' . $stock . ' items available.'));
            exit;
        }
        if (isLoggedIn()) {
            $pdo->prepare('UPDATE cart SET quantity = ? WHERE user_id = ? AND product_id = ?')
                ->execute([$qty, $_SESSION['user_id'], $productId]);
        } else {
            $cart = $_SESSION['cart'] ?? [];
            if (isset($cart[(string)$productId])) {
                $cart[(string)$productId]['qty'] = $qty;
                $_SESSION['cart'] = $cart;
            }
        }
        $response = cartResponse(true, 'Cart updated');
        break;

    case 'remove':
        if (isLoggedIn()) {
            $pdo->prepare('DELETE FROM cart WHERE user_id = ? AND product_id = ?')
                ->execute([$_SESSION['user_id'], $productId]);
        } else {
            $cart = $_SESSION['cart'] ?? [];
            unset($cart[(string)$productId]);
            $_SESSION['cart'] = $cart;
        }
        $response = cartResponse(true, 'Removed from cart');
        break;

    case 'apply_coupon':
        $code = strtoupper(trim(post('code')));
        if ($code === '') {
            echo json_encode(cartResponse(false, 'Please enter a coupon code.'));
            exit;
        }
        $now = date('Y-m-d H:i:s');
        $stmt = $pdo->prepare('SELECT * FROM coupons WHERE code = ? AND status = 1 AND (start_date IS NULL OR start_date <= ?) AND (end_date IS NULL OR end_date >= ?)');
        $stmt->execute([$code, $now, $now]);
        $coupon = $stmt->fetch();
        if (!$coupon) {
            echo json_encode(cartResponse(false, 'Invalid or expired coupon.'));
            exit;
        }
        if ($coupon['usage_limit'] !== null && (int)$coupon['usage_count'] >= (int)$coupon['usage_limit']) {
            echo json_encode(cartResponse(false, 'This coupon has reached its usage limit.'));
            exit;
        }
        $subtotal = cartSubtotal();
        if ((float)$coupon['min_order'] > 0 && $subtotal < (float)$coupon['min_order']) {
            echo json_encode(cartResponse(false, 'Minimum order of ' . money($coupon['min_order']) . ' required for this coupon.'));
            exit;
        }
        // Compute discount
        if ($coupon['discount_type'] === 'percentage') {
            $discount = $subtotal * ((float)$coupon['discount_value'] / 100);
            if ($coupon['max_discount'] !== null && $discount > (float)$coupon['max_discount']) {
                $discount = (float)$coupon['max_discount'];
            }
        } else {
            $discount = min((float)$coupon['discount_value'], $subtotal);
        }
        $_SESSION['coupon'] = ['code' => $code, 'id' => (int)$coupon['id'], 'value' => round($discount, 2), 'type' => $coupon['discount_type']];
        $response = ['ok' => true, 'message' => 'Coupon applied', 'count' => cartCount(), 'subtotal' => money($subtotal), 'discount' => money($discount), 'discountRaw' => $discount, 'grand' => money($subtotal - $discount), 'shipping' => money(0)];
        break;

    case 'remove_coupon':
        unset($_SESSION['coupon']);
        $subtotal = cartSubtotal();
        $response = ['ok' => true, 'message' => 'Coupon removed', 'count' => cartCount(), 'subtotal' => money($subtotal), 'discount' => money(0), 'discountRaw' => 0, 'grand' => money($subtotal), 'shipping' => money(0)];
        break;

    case 'totals':
        $items = cartItems();
        $subtotal = cartSubtotal();
        $shipping = 0;
        $threshold = (float)getSetting('free_shipping_threshold', 499);
        if ($subtotal > 0 && $subtotal < $threshold) {
            $shipping = (float)getSetting('flat_shipping_cost', 49);
        }
        $discount = 0;
        if (!empty($_SESSION['coupon'])) {
            $discount = (float)$_SESSION['coupon']['value'];
            $discount = min($discount, $subtotal);
        }
        $grand = max(0, $subtotal - $discount) + $shipping;
        $response = ['ok' => true, 'count' => cartCount(), 'subtotal' => money($subtotal), 'shipping' => money($shipping), 'discount' => money($discount), 'discountRaw' => $discount, 'grand' => money($grand)];
        break;
}

echo json_encode($response);