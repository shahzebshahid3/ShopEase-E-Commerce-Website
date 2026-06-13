<?php
// ============================================================
// ShopEase — Shopping Cart Page
// ============================================================
require_once 'includes/db.php';
require_once 'includes/auth.php';
require_once 'includes/functions.php';

requireLogin('/login.php');

$userId = $_SESSION['user_id'];
$cartItems = getCartItems($userId);
$subtotal  = getCartTotal($userId);

$pageTitle = 'Shopping Cart – ShopEase';
include 'includes/header.php';
?>

<div class="container" style="padding: 40px 20px;">
    <h2 style="font-family: var(--font-heading); font-weight: 800; font-size: 2rem; margin-bottom: 30px;">
        <i class="fas fa-shopping-cart" style="color: var(--primary); margin-right: 8px;"></i> Shopping Cart
    </h2>

    <?php if (empty($cartItems)): ?>
        <div class="glass-card" style="padding: 60px; text-align: center; border: 1px solid var(--border);">
            <div style="font-size: 4rem; margin-bottom: 20px;">🛒</div>
            <h3 style="font-family: var(--font-heading); font-weight: 700; font-size: 1.5rem; margin-bottom: 10px;">Your Cart is Empty</h3>
            <p style="color: var(--text-secondary); max-width: 400px; margin: 0 auto 20px;">Looks like you haven't added anything to your cart yet. Explore our top categories and find great deals!</p>
            <a href="shop.php" class="btn btn-primary"><i class="fas fa-store"></i> Shop Our Products</a>
        </div>
    <?php else: ?>
        <div style="display: grid; grid-template-columns: 1fr 350px; gap: 40px; align-items: start;">
            
            <!-- LEFT: CART ITEMS LIST -->
            <div class="glass-card" style="padding: 30px; border: 1px solid var(--border); display: grid; gap: 20px;">
                <div style="overflow-x: auto;">
                    <table style="width: 100%; border-collapse: collapse; text-align: left; font-size: 0.9rem;">
                        <thead>
                            <tr style="border-bottom: 1px solid var(--border); color: var(--text-secondary);">
                                <th style="padding: 12px 8px; font-weight: 600;">Product</th>
                                <th style="padding: 12px 8px; font-weight: 600;">Price</th>
                                <th style="padding: 12px 8px; font-weight: 600; text-align: center;">Quantity</th>
                                <th style="padding: 12px 8px; font-weight: 600;">Total</th>
                                <th style="padding: 12px 8px; font-weight: 600; text-align: right;">Action</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($cartItems as $item): ?>
                                <?php 
                                $itemPrice = $item['sale_price'] ? $item['sale_price'] : $item['price'];
                                $rowTotal  = $itemPrice * $item['quantity'];
                                ?>
                                <tr id="cart-row-<?= $item['product_id'] ?>" style="border-bottom: 1px solid var(--border);">
                                    <td style="padding: 16px 8px; display: flex; align-items: center; gap: 14px;">
                                        <img src="<?= htmlspecialchars($item['thumbnail']) ?>" alt="<?= htmlspecialchars($item['name']) ?>" 
                                             style="width: 60px; height: 60px; object-fit: contain; border-radius: var(--radius); background: var(--bg-secondary); padding: 4px; border: 1px solid var(--border);">
                                        <div>
                                            <a href="product.php?id=<?= $item['product_id'] ?>" style="font-weight: 700; color: var(--text-primary); text-decoration: none; font-size: 0.9rem; display: block; max-width: 250px; overflow: hidden; text-overflow: ellipsis; white-space: nowrap;">
                                                <?= htmlspecialchars($item['name']) ?>
                                            </a>
                                            <span style="font-size: 0.75rem; color: var(--text-muted);">Stock available: <?= $item['stock'] ?></span>
                                        </div>
                                    </td>
                                    <td style="padding: 16px 8px; font-weight: 600; color: var(--text-secondary);">
                                        <?= price($itemPrice) ?>
                                    </td>
                                    <td style="padding: 16px 8px; text-align: center;">
                                        <!-- Qty control -->
                                        <div style="display: inline-flex; align-items: center; border: 1px solid var(--border); border-radius: var(--radius); overflow: hidden; background: rgba(255,255,255,0.02);">
                                            <button type="button" onclick="updateQty(<?= $item['product_id'] ?>, -1);" 
                                                    style="border: none; background: transparent; color: var(--text-primary); width: 30px; height: 34px; font-weight: 700; cursor: pointer; font-size: 0.95rem;">-</button>
                                            <input type="text" id="qty-<?= $item['product_id'] ?>" value="<?= $item['quantity'] ?>" readonly 
                                                   data-price="<?= $itemPrice ?>"
                                                   style="width: 34px; height: 34px; border: none; background: transparent; text-align: center; color: var(--text-primary); font-weight: 700; font-size: 0.85rem;">
                                            <button type="button" onclick="updateQty(<?= $item['product_id'] ?>, 1);" 
                                                    style="border: none; background: transparent; color: var(--text-primary); width: 30px; height: 34px; font-weight: 700; cursor: pointer; font-size: 0.95rem;">+</button>
                                        </div>
                                    </td>
                                    <td id="row-total-<?= $item['product_id'] ?>" style="padding: 16px 8px; font-weight: 700; color: var(--primary);">
                                        <?= price($rowTotal) ?>
                                    </td>
                                    <td style="padding: 16px 8px; text-align: right;">
                                        <button type="button" onclick="removeFromCart(<?= $item['product_id'] ?>);" 
                                                style="background: transparent; border: none; color: var(--danger); font-size: 1.1rem; cursor: pointer; padding: 6px 12px; transition: transform 0.2s;"
                                                onmouseover="this.style.transform='scale(1.2)';" onmouseout="this.style.transform='scale(1)';">
                                            <i class="fas fa-trash-alt"></i>
                                        </button>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>

                <div style="display: flex; justify-content: space-between; align-items: center; margin-top: 10px;">
                    <a href="shop.php" class="btn btn-outline btn-sm"><i class="fas fa-arrow-left"></i> Continue Shopping</a>
                </div>
            </div>

            <!-- RIGHT: ORDER SUMMARY -->
            <div style="display: grid; gap: 24px;">
                <!-- Coupon Apply Box -->
                <div class="glass-card" style="padding: 24px; border: 1px solid var(--border); display: grid; gap: 14px;">
                    <h4 style="font-family: var(--font-heading); font-weight: 700; font-size: 1rem; margin: 0;">Have a Coupon?</h4>
                    <div style="display: flex; gap: 10px;">
                        <input type="text" id="couponInput" placeholder="Coupon Code" style="flex-grow: 1; padding: 10px 14px; background: rgba(255,255,255,0.05); border: 1px solid var(--border); border-radius: var(--radius); color: var(--text-primary); font-size: 0.85rem; text-transform: uppercase;">
                        <button type="button" onclick="applyCoupon();" class="btn btn-primary btn-sm" style="padding: 10px 16px; font-weight: 700; font-size: 0.8rem;">Apply</button>
                    </div>
                </div>

                <!-- Pricing Breakdown -->
                <div class="glass-card" style="padding: 24px; border: 1px solid var(--border); display: grid; gap: 16px;">
                    <h4 style="font-family: var(--font-heading); font-weight: 800; font-size: 1.1rem; margin: 0; border-bottom: 1px solid var(--border); padding-bottom: 10px;">Order Summary</h4>
                    
                    <!-- Hidden inputs for form submit tracking -->
                    <input type="hidden" id="cartSubtotalRaw" value="<?= $subtotal ?>">
                    <input type="hidden" id="couponIdInput" name="coupon_id" value="">
                    <input type="hidden" id="cartTotalRaw" name="cart_total_raw" value="<?= $subtotal ?>">

                    <div style="display: grid; gap: 12px; font-size: 0.85rem;">
                        <div style="display: flex; justify-content: space-between; color: var(--text-secondary);">
                            <span>Subtotal</span>
                            <span id="cartSubtotal" style="font-weight: 700; color: var(--text-primary);"><?= price($subtotal) ?></span>
                        </div>
                        
                        <div id="discountRow" style="display: none; justify-content: space-between; color: var(--success);">
                            <span>Discount</span>
                            <span id="discountAmt" style="font-weight: 700;">-Rs. 0</span>
                        </div>

                        <div style="display: flex; justify-content: space-between; color: var(--text-secondary);">
                            <span>Shipping Fee</span>
                            <span style="font-weight: 700; color: var(--text-primary);">Calculated at Checkout</span>
                        </div>
                    </div>

                    <div style="border-top: 1px solid var(--border); padding-top: 16px; display: flex; justify-content: space-between; align-items: baseline;">
                        <span style="font-size: 1rem; font-weight: 800; color: var(--text-primary);">Estimated Total</span>
                        <span id="cartTotal" style="font-size: 1.6rem; font-weight: 900; color: var(--primary);"><?= price($subtotal) ?></span>
                    </div>

                    <form action="checkout.php" method="GET">
                        <!-- We pass the coupon and total through query params to checkout -->
                        <input type="hidden" name="coupon_code" id="checkoutCouponCode" value="">
                        <script>
                            // Sync coupon input with checkout form
                            document.addEventListener('click', () => {
                                const codeInput = document.getElementById('couponInput');
                                const checkoutCoupon = document.getElementById('checkoutCouponCode');
                                if (codeInput && checkoutCoupon) {
                                    checkoutCoupon.value = codeInput.value.trim();
                                }
                            });
                        </script>
                        <button type="submit" class="btn btn-primary" style="width: 100%; padding: 14px; font-weight: 700; font-size: 0.95rem; text-align: center;">
                            Proceed to Checkout <i class="fas fa-arrow-right" style="margin-left: 6px;"></i>
                        </button>
                    </form>
                </div>
            </div>

        </div>
    <?php endif; ?>
</div>

<?php include 'includes/footer.php'; ?>
