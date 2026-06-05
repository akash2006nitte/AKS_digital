    </main>

    <!-- Mobile Bottom Navigation -->
    <nav class="mobile-bottom-nav">
        <a href="<?php echo BASE_URL; ?>/index.php" class="nav-item <?php echo is_active('/index.php') ? 'active' : ''; ?>">
            <i class="fas fa-home"></i>
            <span>Home</span>
        </a>
        <a href="<?php echo BASE_URL; ?>/products.php" class="nav-item <?php echo is_active('/products.php') ? 'active' : ''; ?>">
            <i class="fas fa-th-large"></i>
            <span>Products</span>
        </a>
        <a href="<?php echo BASE_URL; ?>/cart.php" class="nav-item <?php echo is_active('/cart.php') ? 'active' : ''; ?>">
            <i class="fas fa-shopping-cart"></i>
            <span>Cart<?php echo $cart_count > 0 ? " ({$cart_count})" : ''; ?></span>
        </a>
        <a href="<?php echo BASE_URL; ?>/<?php echo is_logged_in() ? 'profile.php' : 'login.php'; ?>" class="nav-item <?php echo is_active('/profile.php') || is_active('/login.php') ? 'active' : ''; ?>">
            <i class="fas fa-user"></i>
            <span><?php echo is_logged_in() ? 'Profile' : 'Login'; ?></span>
        </a>
    </nav>

    <!-- Footer (Desktop) -->
    <footer class="desktop-navbar bg-light mt-5 py-5">
        <div class="container">
            <div class="row">
                <div class="col-lg-4 mb-4">
                    <h5 class="fw-bold mb-3">
                        <i class="fas fa-cube text-primary me-2"></i><?php echo $settings['site_name'] ?? 'AKS Digital'; ?>
                    </h5>
                    <p class="text-muted">Premium digital products marketplace. Quality templates, themes, and resources for your next project.</p>
                    <div class="social-links">
                        <a href="#" class="text-dark me-3"><i class="fab fa-facebook-f"></i></a>
                        <a href="#" class="text-dark me-3"><i class="fab fa-twitter"></i></a>
                        <a href="#" class="text-dark me-3"><i class="fab fa-instagram"></i></a>
                        <a href="#" class="text-dark"><i class="fab fa-linkedin-in"></i></a>
                    </div>
                </div>
                <div class="col-lg-2 col-md-6 mb-4">
                    <h6 class="fw-bold mb-3">Quick Links</h6>
                    <ul class="list-unstyled">
                        <li><a href="<?php echo BASE_URL; ?>/products.php" class="text-muted text-decoration-none">Products</a></li>
                        <li><a href="<?php echo BASE_URL; ?>/about.php" class="text-muted text-decoration-none">About Us</a></li>
                        <li><a href="<?php echo BASE_URL; ?>/contact.php" class="text-muted text-decoration-none">Contact</a></li>
                        <li><a href="<?php echo BASE_URL; ?>/faq.php" class="text-muted text-decoration-none">FAQ</a></li>
                    </ul>
                </div>
                <div class="col-lg-2 col-md-6 mb-4">
                    <h6 class="fw-bold mb-3">Legal</h6>
                    <ul class="list-unstyled">
                        <li><a href="<?php echo BASE_URL; ?>/terms.php" class="text-muted text-decoration-none">Terms of Service</a></li>
                        <li><a href="<?php echo BASE_URL; ?>/privacy.php" class="text-muted text-decoration-none">Privacy Policy</a></li>
                        <li><a href="<?php echo BASE_URL; ?>/refund.php" class="text-muted text-decoration-none">Refund Policy</a></li>
                    </ul>
                </div>
                <div class="col-lg-4 mb-4">
                    <h6 class="fw-bold mb-3">Newsletter</h6>
                    <p class="text-muted small">Subscribe for updates and exclusive offers.</p>
                    <form class="d-flex" onsubmit="return subscribeNewsletter(event)">
                        <input type="email" class="form-control me-2" placeholder="Enter email" required>
                        <button type="submit" class="btn btn-primary">Subscribe</button>
                    </form>
                </div>
            </div>
            <hr>
            <div class="text-center text-muted">
                <p class="mb-0"><?php echo $settings['footer_text'] ?? '© 2024 AKS Digital. All rights reserved.'; ?></p>
            </div>
        </div>
    </footer>

    <!-- Toast Container -->
    <div class="toast-container" id="toastContainer"></div>

    <!-- Loading Spinner -->
    <div class="spinner-overlay" id="loadingSpinner">
        <div class="spinner-border text-primary" role="status" style="width: 3rem; height: 3rem;">
            <span class="visually-hidden">Loading...</span>
        </div>
    </div>

    <!-- MDB JS -->
    <script src="https://cdnjs.cloudflare.com/ajax/libs/mdb-ui-kit/7.1.0/mdb.umd.min.js"></script>
    
    <script>
        // Theme Toggle
        function toggleTheme() {
            const html = document.documentElement;
            const currentTheme = html.getAttribute('data-mdb-theme');
            const newTheme = currentTheme === 'dark' ? 'light' : 'dark';
            
            html.setAttribute('data-mdb-theme', newTheme);
            document.cookie = 'dark_mode=' + (newTheme === 'dark' ? '1' : '0') + '; path=/; max-age=31536000';
            
            // Update icon
            const icon = document.getElementById('themeIcon');
            if (icon) {
                icon.className = newTheme === 'dark' ? 'fas fa-sun' : 'fas fa-moon';
            }
        }

        // Show Toast Notification
        function showToast(message, type = 'success') {
            const container = document.getElementById('toastContainer');
            const toastId = 'toast-' + Date.now();
            
            const icons = {
                success: 'check-circle',
                error: 'exclamation-circle',
                warning: 'exclamation-triangle',
                info: 'info-circle'
            };
            
            const colors = {
                success: 'success',
                error: 'danger',
                warning: 'warning',
                info: 'info'
            };
            
            const toastHtml = `
                <div class="toast align-items-center text-white bg-${colors[type]} border-0" id="${toastId}" role="alert">
                    <div class="d-flex">
                        <div class="toast-body">
                            <i class="fas fa-${icons[type]} me-2"></i>${message}
                        </div>
                        <button type="button" class="btn-close btn-close-white me-2 m-auto" data-mdb-dismiss="toast"></button>
                    </div>
                </div>
            `;
            
            container.insertAdjacentHTML('beforeend', toastHtml);
            const toastElement = document.getElementById(toastId);
            const toast = new mdb.Toast(toastElement);
            toast.show();
            
            // Remove after hide
            toastElement.addEventListener('hidden.mdb.toast', () => {
                toastElement.remove();
            });
        }

        // Show/Hide Loading Spinner
        function showLoading() {
            document.getElementById('loadingSpinner').style.display = 'flex';
        }

        function hideLoading() {
            document.getElementById('loadingSpinner').style.display = 'none';
        }

        // AJAX Helper
        function ajaxRequest(url, method = 'GET', data = null) {
            return new Promise((resolve, reject) => {
                showLoading();
                
                const options = {
                    method: method,
                    headers: {
                        'X-Requested-With': 'XMLHttpRequest'
                    }
                };
                
                if (data && method !== 'GET') {
                    if (data instanceof FormData) {
                        // FormData already includes CSRF token if added
                    } else if (typeof data === 'object') {
                        data.csrf_token = '<?php echo generate_csrf_token(); ?>';
                        options.headers['Content-Type'] = 'application/json';
                        options.body = JSON.stringify(data);
                    }
                }
                
                if (data instanceof FormData) {
                    data.append('csrf_token', '<?php echo generate_csrf_token(); ?>');
                    options.body = data;
                }
                
                fetch(url, options)
                    .then(response => response.json())
                    .then(data => {
                        hideLoading();
                        resolve(data);
                    })
                    .catch(error => {
                        hideLoading();
                        reject(error);
                    });
            });
        }

        // Add to Cart
        function addToCart(productId) {
            ajaxRequest('<?php echo BASE_URL; ?>/ajax/add-to-cart.php', 'POST', { product_id: productId })
                .then(response => {
                    if (response.success) {
                        showToast('Product added to cart!', 'success');
                        // Update cart badge
                        updateCartBadge(response.cart_count);
                    } else {
                        showToast(response.error || 'Failed to add to cart', 'error');
                    }
                })
                .catch(error => {
                    showToast('Error adding to cart', 'error');
                });
        }

        // Update Cart Badge
        function updateCartBadge(count) {
            const badges = document.querySelectorAll('.cart-badge');
            badges.forEach(badge => {
                if (count > 0) {
                    badge.textContent = count;
                    badge.style.display = 'flex';
                } else {
                    badge.style.display = 'none';
                }
            });
        }

        // Newsletter Subscribe
        function subscribeNewsletter(e) {
            e.preventDefault();
            showToast('Thank you for subscribing!', 'success');
            e.target.reset();
            return false;
        }

        // Initialize tooltips and other MDB components
        document.addEventListener('DOMContentLoaded', function() {
            // Initialize theme icon
            const currentTheme = document.documentElement.getAttribute('data-mdb-theme');
            const icon = document.getElementById('themeIcon');
            if (icon) {
                icon.className = currentTheme === 'dark' ? 'fas fa-sun' : 'fas fa-moon';
            }
            
            // Initialize dropdowns manually if needed
            const dropdownElements = document.querySelectorAll('.dropdown-toggle');
            dropdownElements.forEach(element => {
                element.addEventListener('click', function(e) {
                    e.preventDefault();
                    e.stopPropagation();
                    const dropdown = new mdb.Dropdown(this);
                    dropdown.toggle();
                });
            });
            
            // Ensure dropdown menu links work properly
            document.querySelectorAll('.dropdown-menu .dropdown-item').forEach(link => {
                link.addEventListener('click', function(e) {
                    // Let the link navigate normally
                    const href = this.getAttribute('href');
                    if (href && href !== '#') {
                        window.location.href = href;
                    }
                });
            });
        });
    </script>
</body>
</html>
