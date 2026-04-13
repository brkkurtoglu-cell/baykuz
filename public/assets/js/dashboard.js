// Dashboard JavaScript
document.addEventListener('DOMContentLoaded', function() {
    
    // Initialize Pusher
    const pusher = new Pusher(window.PUSHER_KEY || '', {
        cluster: window.PUSHER_CLUSTER || 'eu',
        encrypted: true
    });
    
    const companyId = window.COMPANY_ID || '';
    const userId = window.USER_ID || '';
    
    // Subscribe to channels
    const companyChannel = pusher.subscribe(`private-company-${companyId}`);
    const userChannel = pusher.subscribe(`private-user-${userId}`);
    
    // Listen for new messages
    companyChannel.bind('new_message', function(data) {
        updateStats();
        showNotification('Yeni Mesaj', data.message.content);
    });
    
    // Listen for conversation assigned
    userChannel.bind('conversation_assigned', function(data) {
        updateStats();
        showNotification('Yeni Atama', 'Size bir konuşma atandı');
    });
    
    // Initialize Chart
    const channelChartCtx = document.getElementById('channelChart');
    if (channelChartCtx) {
        const channelChart = new Chart(channelChartCtx, {
            type: 'doughnut',
            data: {
                labels: ['WhatsApp', 'Facebook', 'Instagram', 'Twitter'],
                datasets: [{
                    data: window.CHANNEL_STATS || [0, 0, 0, 0],
                    backgroundColor: [
                        'rgba(37, 211, 102, 0.8)',
                        'rgba(24, 119, 242, 0.8)',
                        'rgba(225, 48, 108, 0.8)',
                        'rgba(29, 161, 242, 0.8)'
                    ],
                    borderColor: [
                        'rgba(37, 211, 102, 1)',
                        'rgba(24, 119, 242, 1)',
                        'rgba(225, 48, 108, 1)',
                        'rgba(29, 161, 242, 1)'
                    ],
                    borderWidth: 2
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: {
                        position: 'bottom',
                        labels: {
                            color: '#e8e8e8',
                            padding: 20,
                            font: {
                                size: 14
                            }
                        }
                    }
                }
            }
        });
    }
    
    // Update stats periodically
    function updateStats() {
        fetch('/api/dashboard/stats')
            .then(res => res.json())
            .then(data => {
                // Update stat cards
                document.querySelectorAll('.stat-value').forEach((el, index) => {
                    if (data.stats && data.stats[index] !== undefined) {
                        el.textContent = data.stats[index];
                    }
                });
            })
            .catch(err => console.error('Stats update error:', err));
    }
    
    // Show notification
    function showNotification(title, message) {
        if (!("Notification" in window)) {
            return;
        }
        
        if (Notification.permission === "granted") {
            new Notification(title, {
                body: message,
                icon: '/uploads/baykuz-favicon.png',
                badge: '/uploads/baykuz-favicon.png'
            });
        } else if (Notification.permission !== "denied") {
            Notification.requestPermission().then(function (permission) {
                if (permission === "granted") {
                    new Notification(title, {
                        body: message,
                        icon: '/uploads/baykuz-favicon.png'
                    });
                }
            });
        }
    }
    
    // Mobile menu toggle
    const menuBtn = document.getElementById('mobileMenuBtn');
    const sidebar = document.querySelector('.sidebar');
    
    if (menuBtn && sidebar) {
        menuBtn.addEventListener('click', () => {
            sidebar.classList.toggle('open');
        });
    }
    
    // Request notification permission on load
    if ("Notification" in window && Notification.permission === "default") {
        Notification.requestPermission();
    }
});
