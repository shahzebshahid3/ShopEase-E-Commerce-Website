<?php
// ============================================================
// ShopEase — Admin Panel Footer & Scripts
// ============================================================
?>
        </main>
    </div>
</div>

<!-- Toast notifications container -->
<div class="toast-container" id="toastContainer"></div>

<!-- Chart.js and scripts -->
<?php if (in_array($activePage ?? '', ['index.php', 'analytics.php'])): ?>
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.0/dist/chart.umd.min.js"></script>
<?php endif; ?>
<script src="../assets/js/main.js"></script>

<script>
// Sidebar Toggle Logic
document.addEventListener('DOMContentLoaded', () => {
    const sidebar = document.getElementById('adminSidebar');
    const toggle  = document.getElementById('sidebarToggle');
    
    toggle?.addEventListener('click', () => {
        sidebar.classList.toggle('collapsed');
        // Save collapsed state
        localStorage.setItem('shopease_admin_sidebar', sidebar.classList.contains('collapsed') ? '1' : '0');
    });

    // Restore state
    if (localStorage.getItem('shopease_admin_sidebar') === '1') {
        sidebar?.classList.add('collapsed');
    }

    // Connect to Server-Sent Events (SSE) for Real-Time Admin Alerts
    if (!!window.EventSource) {
        const source = new EventSource('../api/notify.php');

        source.onmessage = function(event) {
            const data = JSON.parse(event.data);
            if (data.notifications) {
                data.notifications.forEach(notif => {
                    // 1. Show dynamic Toast notification
                    let type = 'info';
                    if (notif.type === 'fraud_alert') type = 'error';
                    else if (notif.type === 'low_stock') type = 'warning';
                    else if (notif.type === 'new_order') type = 'success';
                    
                    Toast.show(`🔔 ${notif.title}: ${notif.message}`, type, 5000);

                    // 2. Play subtle sound (audio synthesis API so we don't need external audio files)
                    playAlertSound(notif.type);

                    // 3. Increment badge count dynamically
                    const badge = document.getElementById('adminNotifBadge');
                    if (badge) {
                        let count = parseInt(badge.textContent) || 0;
                        badge.textContent = count + 1;
                        badge.style.display = 'inline-block';
                    } else {
                        // Create badge if not present
                        const navLink = document.querySelector('a[href="notifications.php"]');
                        if (navLink) {
                            const newBadge = document.createElement('span');
                            newBadge.className = 'sidebar-badge';
                            newBadge.id = 'adminNotifBadge';
                            newBadge.textContent = '1';
                            navLink.appendChild(newBadge);
                        }
                    }

                    // 4. If we are currently viewing notifications page, prepend to list
                    const listContainer = document.getElementById('adminLiveNotifList');
                    if (listContainer) {
                        const itemHtml = `
                            <div class="notif-item unread notif-${notif.type}" id="notif-row-${notif.id}">
                                <div class="notif-icon">
                                    <i class="fas ${getIconForType(notif.type)}"></i>
                                </div>
                                <div style="flex-grow:1">
                                    <div class="notif-title">${notif.title} <span class="badge badge-primary" style="font-size:0.6rem;padding:2px 6px">NEW</span></div>
                                    <div class="notif-msg">${notif.message}</div>
                                    <div class="notif-time">Just now</div>
                                </div>
                                <button class="btn btn-outline btn-xs" onclick="markRead(${notif.id})">Mark Read</button>
                            </div>
                        `;
                        const noNotifMsg = document.getElementById('noNotifMessage');
                        if (noNotifMsg) noNotifMsg.remove();
                        listContainer.insertAdjacentHTML('afterbegin', itemHtml);
                    }
                });
            }
        };

        source.onerror = function() {
            // Reconnects automatically. We can silence errors.
        };
    }
});

// Sound Generator using Web Audio API
function playAlertSound(type) {
    try {
        const ctx = new (window.AudioContext || window.webkitAudioContext)();
        const osc = ctx.createOscillator();
        const gain = ctx.createGain();
        
        osc.connect(gain);
        gain.connect(ctx.destination);
        
        if (type === 'fraud_alert') {
            // Double low alarm beep
            osc.frequency.setValueAtTime(300, ctx.currentTime);
            gain.gain.setValueAtTime(0.15, ctx.currentTime);
            osc.start();
            osc.stop(ctx.currentTime + 0.15);
            
            setTimeout(() => {
                const osc2 = ctx.createOscillator();
                const gain2 = ctx.createGain();
                osc2.connect(gain2);
                gain2.connect(ctx.destination);
                osc2.frequency.setValueAtTime(250, ctx.currentTime);
                gain2.gain.setValueAtTime(0.15, ctx.currentTime);
                osc2.start();
                osc2.stop(ctx.currentTime + 0.2);
            }, 250);
        } else if (type === 'new_order') {
            // High double ding
            osc.frequency.setValueAtTime(880, ctx.currentTime); // A5
            gain.gain.setValueAtTime(0.1, ctx.currentTime);
            osc.start();
            osc.stop(ctx.currentTime + 0.1);
            
            setTimeout(() => {
                const osc2 = ctx.createOscillator();
                const gain2 = ctx.createGain();
                osc2.connect(gain2);
                gain2.connect(ctx.destination);
                osc2.frequency.setValueAtTime(1046.5, ctx.currentTime); // C6
                gain2.gain.setValueAtTime(0.1, ctx.currentTime);
                osc2.start();
                osc2.stop(ctx.currentTime + 0.2);
            }, 120);
        } else {
            // Regular notification tone
            osc.frequency.setValueAtTime(523.25, ctx.currentTime); // C5
            gain.gain.setValueAtTime(0.08, ctx.currentTime);
            osc.start();
            osc.stop(ctx.currentTime + 0.15);
        }
    } catch(e) {}
}

function getIconForType(type) {
    const map = {
        'new_order': 'fa-shopping-bag',
        'low_stock': 'fa-warehouse',
        'new_user': 'fa-users',
        'new_review': 'fa-star',
        'fraud_alert': 'fa-shield-halved'
    };
    return map[type] || 'fa-bell';
}
</script>
</body>
</html>
