        </div>
    </div>
    
    <!-- Overlay for mobile -->
    <div class="position-fixed top-0 start-0 w-100 h-100 bg-dark bg-opacity-50 d-none d-lg-none" id="sidebarOverlay" 
         style="z-index: 999;" onclick="document.getElementById('adminSidebar').classList.remove('show'); this.classList.add('d-none');"></div>
    
    <!-- MDB JS -->
    <script src="https://cdnjs.cloudflare.com/ajax/libs/mdb-ui-kit/7.1.0/mdb.umd.min.js"></script>
    
    <script>
        // Admin Theme Toggle
        function toggleAdminTheme() {
            const html = document.documentElement;
            const currentTheme = html.getAttribute('data-mdb-theme');
            const newTheme = currentTheme === 'dark' ? 'light' : 'dark';
            
            html.setAttribute('data-mdb-theme', newTheme);
            document.cookie = 'admin_dark_mode=' + (newTheme === 'dark' ? '1' : '0') + '; path=/admin; max-age=31536000';
            
            const icon = document.getElementById('adminThemeIcon');
            if (icon) {
                icon.className = newTheme === 'dark' ? 'fas fa-sun' : 'fas fa-moon';
            }
        }
        
        // Initialize theme
        document.addEventListener('DOMContentLoaded', function() {
            const currentTheme = document.documentElement.getAttribute('data-mdb-theme');
            const icon = document.getElementById('adminThemeIcon');
            if (icon) {
                icon.className = currentTheme === 'dark' ? 'fas fa-sun' : 'fas fa-moon';
            }
        });
        
        // Mobile sidebar toggle
        document.querySelector('[onclick*="adminSidebar"]').addEventListener('click', function() {
            document.getElementById('sidebarOverlay').classList.toggle('d-none');
        });
        
        // Show alert/toast
        function showAdminToast(message, type = 'success') {
            const toastContainer = document.createElement('div');
            toastContainer.className = 'position-fixed top-0 end-0 p-3';
            toastContainer.style.zIndex = '1060';
            
            const icons = {
                success: 'check-circle',
                error: 'exclamation-circle',
                warning: 'exclamation-triangle',
                info: 'info-circle'
            };
            
            toastContainer.innerHTML = `
                <div class="toast align-items-center text-white bg-${type === 'error' ? 'danger' : type} border-0" role="alert">
                    <div class="d-flex">
                        <div class="toast-body">
                            <i class="fas fa-${icons[type]} me-2"></i>${message}
                        </div>
                        <button type="button" class="btn-close btn-close-white me-2 m-auto" data-mdb-dismiss="toast"></button>
                    </div>
                </div>
            `;
            
            document.body.appendChild(toastContainer);
            const toast = new mdb.Toast(toastContainer.querySelector('.toast'));
            toast.show();
            
            setTimeout(() => toastContainer.remove(), 5000);
        }
    </script>
</body>
</html>
