<?php
// ============================================================
// ShopEase — Checkout Page
// ============================================================
require_once 'includes/db.php';
require_once 'includes/auth.php';
require_once 'includes/functions.php';
require_once 'includes/mailer.php';

requireLogin('/login.php');

$userId = $_SESSION['user_id'];
$cartItems = getCartItems($userId);
$subtotal  = getCartTotal($userId);

if (empty($cartItems)) {
    header('Location: ' . SITE_URL . '/cart.php');
    exit;
}

$user = getCurrentUser();

$error = '';
$success = '';

// Pre-fill coupon from query parameter if present
$couponCode = sanitize($_GET['coupon_code'] ?? '');
$couponDiscount = 0;
$couponId = null;
if (!empty($couponCode)) {
    $couponRes = validateCoupon($couponCode, $subtotal, $userId);
    if ($couponRes['valid']) {
        $couponDiscount = $couponRes['discount'];
        $couponId = $couponRes['coupon']['id'];
    } else {
        $couponCode = ''; // Reset invalid coupon
    }
}

// Handle Order Placement POST
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $shippingName    = sanitize($_POST['name'] ?? '');
    $shippingPhone   = sanitize($_POST['phone'] ?? '');
    $shippingAddress = sanitize($_POST['address'] ?? '');
    $shippingCity    = sanitize($_POST['city'] ?? '');
    $paymentMethod   = sanitize($_POST['payment_method'] ?? 'cod');
    $redeemPoints    = isset($_POST['redeem_points']) ? 1 : 0;
    $submittedCoupon = sanitize($_POST['coupon_code'] ?? '');
    $token           = $_POST['csrf_token'] ?? '';

    // Server-side validation
    if (!verifyCsrf($token)) {
        $error = 'CSRF validation failed.';
    } elseif (empty($shippingName) || empty($shippingPhone) || empty($shippingAddress) || empty($shippingCity)) {
        $error = 'Please fill in all shipping details.';
    } else {
        try {
            $pdo->beginTransaction();

            // 1. Recalculate Coupon Discount
            $discount = 0;
            $finalCouponId = null;
            if (!empty($submittedCoupon)) {
                $couponRes = validateCoupon($submittedCoupon, $subtotal, $userId);
                if ($couponRes['valid']) {
                    $discount = $couponRes['discount'];
                    $finalCouponId = $couponRes['coupon']['id'];
                }
            }

            // 2. Recalculate Shipping Fee
            $deliveryInfo = estimateDelivery('Karachi', $shippingCity);
            // Free delivery on orders > 2000
            $shippingFee = ($subtotal >= 2000) ? 0 : $deliveryInfo['fee'];

            // 3. Recalculate Loyalty Points Discount
            $pointsDiscount = 0;
            $pointsToRedeem = 0;
            if ($redeemPoints && ($user['loyalty_points'] ?? 0) > 0) {
                // Max redemption: up to 50% of the subtotal minus coupon discount
                $maxRedemptionAmount = ($subtotal - $discount) * 0.5;
                $pointsToRedeem = min($user['loyalty_points'] ?? 0, (int)$maxRedemptionAmount);
                $pointsDiscount = $pointsToRedeem; // 1 point = Rs. 1
            }

            // Total Discount
            $totalDiscount = $discount + $pointsDiscount;
            
            // Grand Total
            $total = $subtotal - $totalDiscount + $shippingFee;
            if ($total < 0) $total = 0;

            // 4. Verify Product Stock availability
            foreach ($cartItems as $item) {
                if ($item['stock'] < $item['quantity']) {
                    throw new Exception("Product '{$item['name']}' has insufficient stock. Available: {$item['stock']}.");
                }
            }

            // 5. Create Order Header
            $orderNumber   = generateOrderNumber();
            $trackingId    = generateTrackingId();
            $latitude      = sanitize($_POST['latitude'] ?? '');
            $longitude     = sanitize($_POST['longitude'] ?? '');
            $estimatedDate = date('Y-m-d', strtotime('+' . $deliveryInfo['max'] . ' days'));
            
            $stmt = $pdo->prepare("
                INSERT INTO orders (
                    user_id, order_number, tracking_id, subtotal, discount, delivery_fee, tax, total, 
                    coupon_id, status, payment_method, payment_status, 
                    shipping_name, shipping_phone, shipping_address, shipping_city, 
                    notes, estimated_delivery, latitude, longitude
                ) VALUES (?, ?, ?, ?, ?, ?, 0, ?, ?, 'pending', ?, 'pending', ?, ?, ?, ?, ?, ?, ?, ?)
            ");
            
            $stmt->execute([
                $userId, $orderNumber, $trackingId, $subtotal, $totalDiscount, $shippingFee, $total,
                $finalCouponId, $paymentMethod,
                $shippingName, $shippingPhone, $shippingAddress, $shippingCity,
                sanitize($_POST['notes'] ?? ''), $estimatedDate, $latitude, $longitude
            ]);
            $orderId = $pdo->lastInsertId();

            // 6. Create Order Items & Decrement Stock
            $stmtItem = $pdo->prepare("
                INSERT INTO order_items (order_id, product_id, product_name, product_price, quantity, total)
                VALUES (?, ?, ?, ?, ?, ?)
            ");
            
            foreach ($cartItems as $item) {
                $itemPrice = $item['sale_price'] ? $item['sale_price'] : $item['price'];
                $itemTotal = $itemPrice * $item['quantity'];
                
                $stmtItem->execute([
                    $orderId, $item['product_id'], $item['name'], $itemPrice, $item['quantity'], $itemTotal
                ]);

                // Decrement Stock
                $pdo->prepare("UPDATE products SET stock = stock - ? WHERE id = ?")
                    ->execute([$item['quantity'], $item['product_id']]);

                // Check and trigger Low Stock Alerts
                checkLowStock($item['product_id']);
            }

            // 7. Record Coupon Usage
            if ($finalCouponId) {
                $pdo->prepare("INSERT INTO coupon_usage (coupon_id, user_id, order_id) VALUES (?, ?, ?)")
                    ->execute([$finalCouponId, $userId, $orderId]);
                $pdo->prepare("UPDATE coupons SET used_count = used_count + 1 WHERE id = ?")
                    ->execute([$finalCouponId]);
            }

            // 8. Handle Loyalty Points Transaction
            // Deduct redeemed points
            if ($pointsToRedeem > 0) {
                addLoyaltyPoints($userId, $pointsToRedeem, 'redeem', "Redeemed points on order {$orderNumber}", $orderId);
            }
            // Earn points: 1 point for every Rs. 100 spent (rounded down)
            $pointsEarned = floor($total / 100);
            if ($pointsEarned > 0) {
                addLoyaltyPoints($userId, $pointsEarned, 'earn', "Points earned from order {$orderNumber}", $orderId);
            }

            // 9. Add Initial order tracking status (both tables)
            addOrderTracking($orderId, 'Order Placed', 'Your order has been placed successfully and is awaiting review.', 'Online');
            
            $stmtTrackMain = $pdo->prepare("
                INSERT INTO tracking (order_id, tracking_id, status, description, location) 
                VALUES (?, ?, ?, ?, ?)
            ");
            $stmtTrackMain->execute([$orderId, $trackingId, 'Order Placed', 'Your order has been placed successfully and is awaiting review.', 'Online']);

            // 10. Perform Fraud Checks
            checkFraud($userId, $total, $_SERVER['REMOTE_ADDR'] ?? '');

            // 11. Add Admin Notification
            addAdminNotification('new_order', 'New Order Placed', "Order #{$orderNumber} worth Rs. " . number_format($total) . " placed by {$shippingName}.", ['order_id' => $orderId]);

            // 12. Clear user cart
            $pdo->prepare("DELETE FROM cart WHERE user_id = ?")->execute([$userId]);

            // Commit transaction
            $pdo->commit();
            
            // Track event
            trackBehavior('purchase', $userId);

            // 13. Send Customer Email Notification
            $customerEmail = $user['email'];
            $custSubject = "Order Confirmation - ShopEase AI";
            
            $productsListHtml = "";
            foreach ($cartItems as $item) {
                $itemPrice = $item['sale_price'] ? $item['sale_price'] : $item['price'];
                $productsListHtml .= "
                <tr style='border-bottom: 1px solid #eee;'>
                    <td style='padding: 10px; text-align: left; color: #555;'>" . htmlspecialchars($item['name']) . "</td>
                    <td style='padding: 10px; text-align: center; color: #555;'>" . $item['quantity'] . "</td>
                    <td style='padding: 10px; text-align: right; color: #555;'>" . price($itemPrice) . "</td>
                    <td style='padding: 10px; text-align: right; color: #6C63FF; font-weight: bold;'>" . price($itemPrice * $item['quantity']) . "</td>
                </tr>";
            }
            
            $estDateText = date('M j, Y', strtotime($estimatedDate));
            $orderDateText = date('Y-m-d H:i:s');

            $custBody = "
            <div style='font-family: Arial, sans-serif; line-height: 1.6; color: #333; max-width: 600px; margin: 0 auto; padding: 20px; border: 1px solid #e1e8ed; border-radius: 8px; background: #ffffff;'>
                <div style='text-align: center; border-bottom: 2px solid #6C63FF; padding-bottom: 20px; margin-bottom: 20px;'>
                    <span style='font-size: 3rem;'>🤖</span>
                    <h2 style='color: #6C63FF; margin: 10px 0 0 0;'>Thank You for Shopping with Us</h2>
                </div>
                <p>Dear <strong>" . htmlspecialchars($shippingName) . "</strong>,</p>
                <p>Thank you for choosing ShopEase AI! Your order has been placed successfully. Details are as follows:</p>
                
                <div style='background: #f8f9fa; border-left: 4px solid #6C63FF; padding: 15px; margin: 20px 0; border-radius: 4px;'>
                    <div style='margin-bottom: 8px;'><strong>Order ID:</strong> " . $orderId . " (Order Number: " . htmlspecialchars($orderNumber) . ")</div>
                    <div style='margin-bottom: 8px;'><strong>Tracking ID:</strong> <span style='font-family: monospace; font-size: 1.1rem; color: #6C63FF; font-weight: bold;'>#" . htmlspecialchars($trackingId) . "</span></div>
                    <div style='margin-bottom: 8px;'><strong>Order Date:</strong> " . htmlspecialchars($orderDateText) . "</div>
                    <div style='margin-bottom: 8px;'><strong>Estimated Delivery Date:</strong> " . htmlspecialchars($estDateText) . " (within 2-5 business days)</div>
                    <div><strong>Shipping Address:</strong> " . htmlspecialchars($shippingAddress) . ", " . htmlspecialchars($shippingCity) . ", Pakistan</div>
                </div>
                
                <h3 style='border-bottom: 1px solid #eee; padding-bottom: 8px; color: #6C63FF;'>Order Summary</h3>
                <table style='width: 100%; border-collapse: collapse;'>
                    <thead>
                        <tr style='background: #f8f9fa;'>
                            <th style='padding: 10px; text-align: left; color: #333;'>Product</th>
                            <th style='padding: 10px; text-align: center; color: #333;'>Qty</th>
                            <th style='padding: 10px; text-align: right; color: #333;'>Price</th>
                            <th style='padding: 10px; text-align: right; color: #333;'>Total</th>
                        </tr>
                    </thead>
                    <tbody>
                        " . $productsListHtml . "
                    </tbody>
                </table>
                
                <div style='margin-top: 20px; text-align: right; font-size: 1.1rem; border-top: 1px solid #eee; padding-top: 15px;'>
                    <strong>Total Amount:</strong> <span style='color: #6C63FF; font-weight: bold; font-size: 1.3rem;'>" . price($total) . "</span>
                </div>
                
                <div style='margin-top: 30px; background: #eef2ff; padding: 20px; border-radius: 6px; font-size: 0.95rem; border: 1px solid rgba(108,99,255,0.15); text-align: center; color: #2c3e50;'>
                    <p style='margin: 0; font-weight: bold; font-size: 1.05rem; color: #6C63FF; margin-bottom: 8px;'>Thank You for Shopping with ShopEase AI!</p>
                    <p style='margin: 0; margin-bottom: 6px;'>Your order has been successfully placed.</p>
                    <p style='margin: 0; font-family: monospace; font-weight: bold; margin-bottom: 10px;'>Tracking ID: #" . htmlspecialchars($trackingId) . "</p>
                    <p style='margin: 0; font-style: italic; font-weight: 500;'>We appreciate your purchase and look forward to serving you again. 🚚📦💙</p>
                </div>
                
                <hr style='border: none; border-top: 1px solid #eee; margin: 30px 0;'>
                <p style='font-size: 0.85rem; color: #7f8c8d; text-align: center; margin: 0;'>Helpline: +92-21-111-SHOP | Support: support@shopease.com</p>
            </div>";

            // 14. Send Admin Email Notification
            $adminEmail = "shopeasesep@gmail.com";
            $adminSubject = "New Order Notification - ShopEase AI";
            
            $locationInfo = "";
            if (!empty($latitude) && !empty($longitude)) {
                $locationInfo = "
                <div style='margin-top: 20px; background: #fffde7; border: 1px solid #fff59d; padding: 15px; border-radius: 6px;'>
                    <h4 style='margin: 0 0 8px 0; color: #f57f17;'>📍 Customer Geolocation (Permission Granted)</h4>
                    <p style='margin: 0 0 4px 0;'><strong>City:</strong> " . htmlspecialchars($shippingCity) . "</p>
                    <p style='margin: 0 0 4px 0;'><strong>Country:</strong> Pakistan</p>
                    <p style='margin: 0 0 8px 0;'><strong>Coordinates:</strong> " . htmlspecialchars($latitude) . ", " . htmlspecialchars($longitude) . "</p>
                    <p style='margin: 0;'><a href='https://maps.google.com/?q=" . $latitude . "," . $longitude . "' target='_blank' style='display: inline-block; padding: 8px 16px; background: #6C63FF; color: #fff; text-decoration: none; border-radius: 4px; font-size: 0.85rem; font-weight: bold;'>View on Google Maps</a></p>
                </div>";
            } else {
                $locationInfo = "
                <div style='margin-top: 20px; background: #f8f9fa; border: 1px solid #e1e8ed; padding: 15px; border-radius: 6px; color: #7f8c8d;'>
                    <p style='margin: 0;'>📍 Customer Location: Not shared (permission denied).</p>
                </div>";
            }

            $adminBody = "
            <div style='font-family: Arial, sans-serif; line-height: 1.6; color: #333; max-width: 600px; margin: 0 auto; padding: 20px; border: 1px solid #e1e8ed; border-radius: 8px; background: #ffffff;'>
                <div style='text-align: center; border-bottom: 2px solid #e74c3c; padding-bottom: 20px; margin-bottom: 20px;'>
                    <span style='font-size: 3rem;'>🔔</span>
                    <h2 style='color: #e74c3c; margin: 10px 0 0 0;'>New Order Placed - Admin Alert</h2>
                </div>
                
                <p>Hello Admin,</p>
                <p>A new order has been received on ShopEase AI. Details are as follows:</p>
                
                <h3 style='border-bottom: 1px solid #eee; padding-bottom: 8px; color: #e74c3c;'>Customer Details</h3>
                <table style='width: 100%; border-collapse: collapse; font-size: 0.9rem;'>
                    <tr><td style='padding: 6px 0; width: 150px;'><strong>Customer Name:</strong></td><td>" . htmlspecialchars($shippingName) . "</td></tr>
                    <tr><td style='padding: 6px 0;'><strong>Customer Email:</strong></td><td>" . htmlspecialchars($user['email']) . "</td></tr>
                    <tr><td style='padding: 6px 0;'><strong>Phone Number:</strong></td><td>" . htmlspecialchars($shippingPhone) . "</td></tr>
                    <tr><td style='padding: 6px 0;'><strong>Shipping Address:</strong></td><td>" . htmlspecialchars($shippingAddress) . ", " . htmlspecialchars($shippingCity) . ", Pakistan</td></tr>
                    <tr><td style='padding: 6px 0;'><strong>Order Date:</strong></td><td>" . date('Y-m-d H:i:s') . "</td></tr>
                    <tr><td style='padding: 6px 0;'><strong>Tracking ID:</strong></td><td><span style='font-family: monospace; font-weight: bold; color: #6C63FF;'>" . htmlspecialchars($trackingId) . "</span></td></tr>
                </table>
                
                " . $locationInfo . "
                
                <h3 style='border-bottom: 1px solid #eee; padding-bottom: 8px; margin-top: 30px; color: #e74c3c;'>Ordered Products</h3>
                <table style='width: 100%; border-collapse: collapse;'>
                    <thead>
                        <tr style='background: #f8f9fa;'>
                            <th style='padding: 10px; text-align: left; color: #333;'>Product</th>
                            <th style='padding: 10px; text-align: center; color: #333;'>Qty</th>
                            <th style='padding: 10px; text-align: right; color: #333;'>Price</th>
                            <th style='padding: 10px; text-align: right; color: #333;'>Total</th>
                        </tr>
                    </thead>
                    <tbody>
                        " . $productsListHtml . "
                    </tbody>
                </table>
                
                <div style='margin-top: 20px; text-align: right; font-size: 1.1rem; border-top: 1px solid #eee; padding-top: 15px;'>
                    <strong>Total Amount:</strong> <span style='color: #e74c3c; font-weight: bold; font-size: 1.3rem;'>" . price($total) . "</span>
                </div>
            </div>";

            // Send order emails (non-blocking — order is placed even if mail fails)
            try {
                ShopEaseMailer::send($customerEmail, $custSubject, $custBody);
                ShopEaseMailer::send($adminEmail, $adminSubject, $adminBody);
            } catch (Exception $mailEx) {
                error_log("Order email failed for order $trackingId: " . $mailEx->getMessage());
            }

            // Redirect to tracking page
            header('Location: ' . SITE_URL . '/order-tracking.php?order=' . $trackingId);
            exit;

        } catch (Exception $e) {
            $pdo->rollBack();
            $error = $e->getMessage();
        }
    }
}

$pageTitle = 'Checkout – ShopEase AI';
include 'includes/header.php';
?>

<div class="container" style="padding: 40px 20px;">
    <h2 style="font-family: var(--font-heading); font-weight: 800; font-size: 2rem; margin-bottom: 30px;">
        <i class="fas fa-cash-register" style="color: var(--primary); margin-right: 8px;"></i> Checkout Details
    </h2>

    <?php if (!empty($error)): ?>
        <div class="badge badge-danger" style="display: block; width: 100%; padding: 12px; margin-bottom: 24px; border-radius: var(--radius); text-align: left; font-size: 0.85rem; font-weight: normal; line-height: 1.5;">
            <i class="fas fa-exclamation-circle" style="margin-right: 6px;"></i> <?= $error ?>
        </div>
    <?php endif; ?>

    <form action="checkout.php" method="POST" id="checkoutForm" style="display: grid; grid-template-columns: 1fr 380px; gap: 40px; align-items: start;">
        <input type="hidden" name="csrf_token" value="<?= csrfToken() ?>">
        <input type="hidden" name="latitude" id="latitudeInput" value="">
        <input type="hidden" name="longitude" id="longitudeInput" value="">
        
        <!-- LEFT: SHIPPING & BILLING DETAILS -->
        <div class="glass-card" style="padding: 30px; border: 1px solid var(--border); display: grid; gap: 24px;">
            <h3 style="font-family: var(--font-heading); font-weight: 800; font-size: 1.25rem; border-bottom: 1px solid var(--border); padding-bottom: 12px; margin: 0;">
                <i class="fas fa-truck" style="color: var(--primary); margin-right: 6px;"></i> Shipping Details
            </h3>

            <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 20px;">
                <div>
                    <label for="name" style="display: block; font-size: 0.85rem; font-weight: 600; margin-bottom: 8px;">Recipient Name <span style="color: var(--danger)">*</span></label>
                    <input type="text" name="name" id="name" required value="<?= htmlspecialchars($user['name']) ?>" 
                           style="width: 100%; padding: 11px 14px; background: rgba(255,255,255,0.03); border: 1px solid var(--border); border-radius: var(--radius); color: var(--text-primary);">
                </div>
                <div>
                    <label for="phone" style="display: block; font-size: 0.85rem; font-weight: 600; margin-bottom: 8px;">Phone Number <span style="color: var(--danger)">*</span></label>
                    <input type="tel" name="phone" id="phone" required value="<?= htmlspecialchars($user['phone'] ?? '') ?>" placeholder="e.g. 0300-1234567"
                           style="width: 100%; padding: 11px 14px; background: rgba(255,255,255,0.03); border: 1px solid var(--border); border-radius: var(--radius); color: var(--text-primary);">
                </div>
            </div>

            <div style="display: grid; grid-template-columns: 200px 1fr; gap: 20px;">
                <div>
                    <label for="city" style="display: block; font-size: 0.85rem; font-weight: 600; margin-bottom: 8px;">Destination City <span style="color: var(--danger)">*</span></label>
                    <select name="city" id="shippingCity" required onchange="updateShippingCost(this.value);"
                            style="width: 100%; padding: 11px 14px; background: rgba(255,255,255,0.03); border: 1px solid var(--border); border-radius: var(--radius); color: var(--text-primary); appearance: none;">
                        <option value="" style="background: var(--bg-secondary);">Select City</option>
                        <?php foreach (['Karachi','Lahore','Islamabad','Rawalpindi','Peshawar','Quetta','Multan','Faisalabad'] as $c): ?>
                            <option value="<?= $c ?>" <?= (($user['city'] ?? '') === $c) ? 'selected' : '' ?> style="background: var(--bg-secondary);"><?= $c ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div>
                    <label for="address" style="display: block; font-size: 0.85rem; font-weight: 600; margin-bottom: 8px;">Complete Delivery Address <span style="color: var(--danger)">*</span></label>
                    <input type="text" name="address" id="address" required value="<?= htmlspecialchars($user['address'] ?? '') ?>" placeholder="House #, Street name, Block / Area..."
                           style="width: 100%; padding: 11px 14px; background: rgba(255,255,255,0.03); border: 1px solid var(--border); border-radius: var(--radius); color: var(--text-primary);">
                </div>
            </div>

            <div>
                <label for="notes" style="display: block; font-size: 0.85rem; font-weight: 600; margin-bottom: 8px;">Delivery Notes (Optional)</label>
                <textarea name="notes" id="notes" rows="2" placeholder="Instructions for courier (e.g. deliver after 4 PM, ring bell twice)..."
                          style="width: 100%; padding: 11px 14px; background: rgba(255,255,255,0.03); border: 1px solid var(--border); border-radius: var(--radius); color: var(--text-primary); font-family: inherit; resize: vertical;"></textarea>
            </div>

            <!-- PAYMENT METHOD Selection -->
            <div style="margin-top: 10px;">
                <h3 style="font-family: var(--font-heading); font-weight: 800; font-size: 1.25rem; border-bottom: 1px solid var(--border); padding-bottom: 12px; margin-bottom: 16px;">
                    <i class="fas fa-credit-card" style="color: var(--primary); margin-right: 6px;"></i> Payment Method
                </h3>
                <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 14px;">
                    <?php foreach ([
                        ['cod', 'Cash on Delivery (COD)', 'fa-money-bill-wave'],
                        ['card', 'Credit/Debit Card', 'fa-credit-card'],
                        ['easypaisa', 'Easypaisa Mobile Wallet', 'fa-wallet'],
                        ['jazzcash', 'JazzCash Mobile Wallet', 'fa-mobile-alt']
                    ] as $pm): ?>
                        <label style="display: flex; align-items: center; gap: 12px; padding: 14px 20px; border: 1px solid var(--border); border-radius: var(--radius); cursor: pointer; transition: all 0.3s; background: rgba(255,255,255,0.01);"
                               onmouseover="this.style.borderColor='var(--primary)'" onmouseout="this.style.borderColor='var(--border)'"
                               class="payment-option">
                            <input type="radio" name="payment_method" value="<?= $pm[0] ?>" <?= ($pm[0] === 'cod') ? 'checked' : '' ?> style="accent-color: var(--primary);">
                            <i class="fas <?= $pm[2] ?>" style="color: var(--primary); font-size: 1.1rem; width: 20px;"></i>
                            <span style="font-size: 0.85rem; font-weight: 600; color: var(--text-primary);"><?= $pm[1] ?></span>
                        </label>
                    <?php endforeach; ?>
                </div>
            </div>

            <!-- LOYALTY CLUB REDEMPTION BOX -->
            <?php if ($user['loyalty_points'] > 0): ?>
                <div style="background: rgba(108,99,255,0.05); border: 1px solid rgba(108,99,255,0.2); border-radius: var(--radius); padding: 20px; display: flex; align-items: center; justify-content: space-between; gap: 20px;">
                    <div style="display: flex; align-items: center; gap: 14px;">
                        <span style="font-size: 2.2rem;">💎</span>
                        <div>
                            <div style="font-weight: 800; font-size: 0.95rem; color: var(--text-primary);">Loyalty Point Redemption</div>
                            <div style="font-size: 0.8rem; color: var(--text-secondary);">You have <strong><?= $user['loyalty_points'] ?> points</strong> available. Redeem to save up to 50% on your bill (1 Point = Rs. 1).</div>
                        </div>
                    </div>
                    <label style="position: relative; display: inline-flex; align-items: center; cursor: pointer;">
                        <input type="checkbox" name="redeem_points" id="redeemCheckbox" onchange="toggleLoyaltyRedeem();" style="width: 20px; height: 20px; accent-color: var(--primary);">
                    </label>
                </div>
            <?php endif; ?>
        </div>

        <!-- RIGHT: ORDER SUMMARY BAR -->
        <div class="glass-card" style="padding: 24px; border: 1px solid var(--border); display: grid; gap: 16px;">
            <h3 style="font-family: var(--font-heading); font-weight: 800; font-size: 1.1rem; margin: 0; border-bottom: 1px solid var(--border); padding-bottom: 10px;">Order Summary</h3>
            
            <div style="display: grid; gap: 14px; max-height: 180px; overflow-y: auto; padding-right: 5px; border-bottom: 1px solid var(--border); padding-bottom: 14px;">
                <?php foreach ($cartItems as $item): ?>
                    <?php $itemPrice = $item['sale_price'] ? $item['sale_price'] : $item['price']; ?>
                    <div style="display: flex; justify-content: space-between; align-items: center; font-size: 0.8rem;">
                        <span style="max-width: 200px; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; color: var(--text-secondary);">
                            <?= htmlspecialchars($item['name']) ?> <strong style="color: var(--text-muted);">x<?= $item['quantity'] ?></strong>
                        </span>
                        <span style="font-weight: 700; color: var(--text-primary);"><?= price($itemPrice * $item['quantity']) ?></span>
                    </div>
                <?php endforeach; ?>
            </div>

            <!-- Price Breakdown Calculation -->
            <div style="display: grid; gap: 10px; font-size: 0.85rem; border-bottom: 1px solid var(--border); padding-bottom: 14px;">
                <div style="display: flex; justify-content: space-between; color: var(--text-secondary);">
                    <span>Subtotal</span>
                    <span style="font-weight: 700; color: var(--text-primary);"><?= price($subtotal) ?></span>
                </div>
                
                <!-- Coupon Applied -->
                <div id="couponDiscountRow" style="display: <?= ($couponDiscount > 0) ? 'flex' : 'none' ?>; justify-content: space-between; color: var(--success);">
                    <span>Coupon (<?= htmlspecialchars($couponCode) ?>)</span>
                    <span id="couponDiscountAmt" style="font-weight: 700;">-<?= price($couponDiscount) ?></span>
                </div>
                <!-- Hidden Coupon Input to submit with form -->
                <input type="hidden" name="coupon_code" id="hiddenCouponCode" value="<?= htmlspecialchars($couponCode) ?>">

                <!-- Loyalty Discount -->
                <div id="loyaltyDiscountRow" style="display: none; justify-content: space-between; color: var(--success);">
                    <span>Loyalty Discount</span>
                    <span id="loyaltyDiscountAmt" style="font-weight: 700;">-Rs. 0</span>
                </div>

                <div style="display: flex; justify-content: space-between; color: var(--text-secondary);">
                    <span>Shipping Fee</span>
                    <span id="shippingFeeLabel" style="font-weight: 700; color: var(--text-primary);">Calculating...</span>
                </div>
            </div>

            <!-- Final Grand Total -->
            <div style="display: flex; justify-content: space-between; align-items: baseline;">
                <span style="font-size: 1rem; font-weight: 800; color: var(--text-primary);">Grand Total</span>
                <span id="grandTotalLabel" style="font-size: 1.6rem; font-weight: 900; color: var(--primary);"><?= price($subtotal) ?></span>
            </div>

            <button type="submit" class="btn btn-primary" style="width: 100%; padding: 14px; font-weight: 700; font-size: 0.95rem; text-align: center; margin-top: 10px;">
                <i class="fas fa-check-circle" style="margin-right: 6px;"></i> Place Order
            </button>
        </div>
    </form>
</div>

<script>
// Price values for calculation
const subtotal = <?= $subtotal ?>;
let couponDiscount = <?= $couponDiscount ?>;
let loyaltyPointsAvailable = <?= $user['loyalty_points'] ?? 0 ?>;
let shippingFee = 0;
let loyaltyDiscount = 0;

function updateShippingCost(city) {
    const feeLabel = document.getElementById('shippingFeeLabel');
    if (!city) {
        feeLabel.textContent = 'Select City';
        calculateTotals();
        return;
    }
    
    feeLabel.textContent = 'Calculating...';
    
    // Free delivery on orders > 2000
    if (subtotal >= 2000) {
        shippingFee = 0;
        feeLabel.textContent = 'Free Delivery';
        calculateTotals();
        return;
    }

    fetch(`api/delivery.php?city=${encodeURIComponent(city)}`)
        .then(res => res.json())
        .then(data => {
            if (data.success) {
                shippingFee = parseFloat(data.fee);
                feeLabel.textContent = 'Rs. ' + shippingFee.toLocaleString();
            } else {
                shippingFee = 300; // fallback
                feeLabel.textContent = 'Rs. 300';
            }
            calculateTotals();
        })
        .catch(() => {
            shippingFee = 300;
            feeLabel.textContent = 'Rs. 300';
            calculateTotals();
        });
}

function toggleLoyaltyRedeem() {
    const checkbox = document.getElementById('redeemCheckbox');
    const discountRow = document.getElementById('loyaltyDiscountRow');
    const discountAmt = document.getElementById('loyaltyDiscountAmt');
    
    if (checkbox && checkbox.checked) {
        // Calculate max points allowed to redeem: 50% of subtotal minus coupon discount
        const maxRedemptionLimit = (subtotal - couponDiscount) * 0.5;
        loyaltyDiscount = Math.min(loyaltyPointsAvailable, Math.floor(maxRedemptionLimit));
        
        discountAmt.textContent = '-Rs. ' + loyaltyDiscount.toLocaleString();
        discountRow.style.display = 'flex';
    } else {
        loyaltyDiscount = 0;
        discountRow.style.display = 'none';
    }
    calculateTotals();
}

function calculateTotals() {
    const totalLabel = document.getElementById('grandTotalLabel');
    const grandTotal = subtotal - couponDiscount - loyaltyDiscount + shippingFee;
    
    totalLabel.textContent = 'Rs. ' + Math.max(0, grandTotal).toLocaleString('en-PK', { maximumFractionDigits: 0 });
}

// Initial Call
document.addEventListener('DOMContentLoaded', () => {
    // Request geolocation permission
    if (navigator.geolocation) {
        navigator.geolocation.getCurrentPosition(position => {
            document.getElementById('latitudeInput').value = position.coords.latitude;
            document.getElementById('longitudeInput').value = position.coords.longitude;
        }, error => {
            console.warn("Geolocation permission not granted:", error.message);
        });
    }

    const citySelect = document.getElementById('shippingCity');
    if (citySelect && citySelect.value) {
        updateShippingCost(citySelect.value);
    } else {
        document.getElementById('shippingFeeLabel').textContent = 'Select City';
        calculateTotals();
    }
});
</script>

<?php include 'includes/footer.php'; ?>
