<?php
// ============================================================
// ShopEase AI — Global Footer
// ============================================================
?>
</div><!-- /.page-wrapper -->

<!-- Footer -->
<footer class="footer">
    <div class="container">
        <div class="footer-main">
            <!-- Brand -->
            <div>
                <div class="navbar-logo" style="margin-bottom:12px">
                    <i class="fas fa-shopping-cart"></i> ShopEase AI
                </div>
                <p class="footer-brand-desc">
                    Pakistan's next-generation AI-powered e-commerce platform. Shop smarter with personalized recommendations, secure payments, and lightning-fast delivery.
                </p>
                <div class="footer-social">
                    <a href="#" class="social-btn" title="Facebook"><i class="fab fa-facebook-f"></i></a>
                    <a href="#" class="social-btn" title="Instagram"><i class="fab fa-instagram"></i></a>
                    <a href="#" class="social-btn" title="Twitter"><i class="fab fa-twitter"></i></a>
                    <a href="#" class="social-btn" title="LinkedIn"><i class="fab fa-linkedin-in"></i></a>
                    <a href="#" class="social-btn" title="YouTube"><i class="fab fa-youtube"></i></a>
                </div>
            </div>

            <!-- Quick Links -->
            <div>
                <h4 class="footer-heading">Quick Links</h4>
                <ul class="footer-links">
                    <li><a href="<?= SITE_URL ?>/index.php">Home</a></li>
                    <li><a href="<?= SITE_URL ?>/shop.php">Shop</a></li>
                    <li><a href="<?= SITE_URL ?>/cart.php">Cart</a></li>
                    <li><a href="<?= SITE_URL ?>/wishlist.php">Wishlist</a></li>
                    <li><a href="<?= SITE_URL ?>/order-tracking.php">Track Order</a></li>
                    <li><a href="<?= SITE_URL ?>/presentation.php">About Project</a></li>
                </ul>
            </div>

            <!-- Customer Service -->
            <div>
                <h4 class="footer-heading">Customer Service</h4>
                <ul class="footer-links">
                    <li><a href="#">Help Center</a></li>
                    <li><a href="#">Returns & Refunds</a></li>
                    <li><a href="#">Shipping Policy</a></li>
                    <li><a href="#">Privacy Policy</a></li>
                    <li><a href="#">Terms of Service</a></li>
                    <li><a href="#">Contact Us</a></li>
                </ul>
            </div>

            <!-- Contact -->
            <div>
                <h4 class="footer-heading">Contact</h4>
                <ul class="footer-links">
                    <li><a href="tel:+923001234567"><i class="fas fa-phone" style="margin-right:6px;color:var(--primary)"></i>+92 300 1234567</a></li>
                    <li><a href="mailto:support@shopease.com"><i class="fas fa-envelope" style="margin-right:6px;color:var(--primary)"></i>support@shopease.com</a></li>
                    <li style="color:var(--text-muted);font-size:.875rem"><i class="fas fa-map-marker-alt" style="margin-right:6px;color:var(--primary)"></i>Karachi, Pakistan</li>
                </ul>
                <div style="margin-top:16px">
                    <div class="footer-heading" style="margin-bottom:10px">Newsletter</div>
                    <div style="display:flex;gap:8px">
                        <input type="email" placeholder="Your email" class="form-control" style="font-size:.8rem;padding:8px 12px">
                        <button class="btn btn-primary btn-sm">Go</button>
                    </div>
                </div>
            </div>
        </div>

        <div class="footer-bottom">
            <div>&copy; <?= date('Y') ?> ShopEase AI. Made with <span style="color:var(--danger)">❤</span> by Team ShopEase</div>
            <div style="display:flex;align-items:center;gap:16px">
                <span style="font-size:.75rem">Team: Shahzeb · Moosa · Shaheer · Muzzammil</span>
                <div class="footer-payments">
                    <span class="payment-icon">💳 Visa</span>
                    <span class="payment-icon">🟢 EasyPaisa</span>
                    <span class="payment-icon">🔵 JazzCash</span>
                    <span class="payment-icon">💵 COD</span>
                </div>
            </div>
        </div>
    </div>
</footer>

<!-- AI Chatbot Widget -->
<div class="chatbot-widget" id="chatbotWidget">
    <div class="chatbot-window" id="chatbotWindow">
        <div class="chatbot-header">
            <div class="bot-avatar"><i class="fas fa-robot"></i></div>
            <div>
                <div class="bot-name">ShopEase AI Assistant</div>
                <div class="bot-status"><span class="live-dot"></span>Online — Always here to help</div>
            </div>
            <button onclick="closeChatbot()" style="background:rgba(255,255,255,.2);border:none;color:#fff;border-radius:50%;width:28px;height:28px;margin-left:auto;cursor:pointer"><i class="fas fa-times"></i></button>
        </div>
        <div class="chatbot-messages" id="chatMessages">
            <div class="chat-msg bot">
                <div class="chat-bubble">👋 Hi! I'm your ShopEase AI assistant. I can help you find products, track orders, apply coupons, and more! What are you looking for today?</div>
            </div>
            <div style="display:flex;gap:8px;flex-wrap:wrap;margin-top:8px">
                <button class="btn btn-ghost btn-sm" onclick="sendQuickReply('Find me a laptop')">💻 Laptops</button>
                <button class="btn btn-ghost btn-sm" onclick="sendQuickReply('Track my order')">📦 Track Order</button>
                <button class="btn btn-ghost btn-sm" onclick="sendQuickReply('Any discounts?')">🏷️ Offers</button>
            </div>
        </div>
        <div class="chatbot-input-area">
            <input type="text" id="chatInput" placeholder="Type your message..." onkeypress="if(event.key==='Enter')sendChat()">
            <button class="chatbot-send-btn" onclick="sendChat()"><i class="fas fa-paper-plane"></i></button>
        </div>
    </div>
    <button class="chatbot-toggle" id="chatbotToggle" onclick="toggleChatbot()">
        <i class="fas fa-robot" id="chatIcon"></i>
        <div class="chat-badge" id="chatBadge">1</div>
    </button>
</div>

<!-- ── Core Scripts ─────────────────────────────────────── -->
<script src="<?= SITE_URL ?>/assets/js/main.js"></script>
<script src="<?= SITE_URL ?>/assets/js/chatbot.js"></script>
<script src="<?= SITE_URL ?>/assets/js/voice.js"></script>

<?php
// ── Page-specific JS modules ─────────────────────────────
$page = basename($_SERVER['PHP_SELF'], '.php');
$pageScripts = [
    'shop'          => ['shop'],
    'index'         => ['shop'],
    'product'       => ['product', 'charts'],
    'checkout'      => ['checkout'],
    'cart'          => ['checkout'],
    'order-tracking'=> ['charts'],
    'order-history' => ['charts'],
    'profile'       => ['charts'],
    'compare'       => [],
    'wishlist'      => [],
];
$modules = $pageScripts[$page] ?? [];
foreach ($modules as $mod):
?>
<script src="<?= SITE_URL ?>/assets/js/<?= $mod ?>.js"></script>
<?php endforeach; ?>

<!-- ── Charts module (always available for widgets) ──────── -->
<?php if (!in_array('charts', $modules)): ?>
<script src="<?= SITE_URL ?>/assets/js/charts.js"></script>
<?php endif; ?>

<?= isset($extraScripts) ? $extraScripts : '' ?>

</body>
</html>
