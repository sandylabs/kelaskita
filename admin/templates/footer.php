</main>
</div>
<script>
    const sidebarToggle = document.getElementById('sidebar-toggle');
    const adminBody = document.querySelector('.admin-body');

    function toggleSidebar() {
        adminBody.classList.toggle('sidebar-collapsed');
        if (adminBody.classList.contains('sidebar-collapsed')) {
            localStorage.setItem('sidebarState', 'collapsed');
        } else {
            localStorage.setItem('sidebarState', 'expanded');
        }
    }

    sidebarToggle.addEventListener('click', toggleSidebar);

    document.addEventListener('DOMContentLoaded', () => {
        if (localStorage.getItem('sidebarState') === 'collapsed') {
            adminBody.classList.add('sidebar-collapsed');
        }
    });

    // Script untuk menutup notifikasi pesan
    document.addEventListener('DOMContentLoaded', () => {
        // ... (kode untuk sidebar state tetap di sini) ...

        const closeAlertButtons = document.querySelectorAll('.close-alert');
        closeAlertButtons.forEach(button => {
            button.addEventListener('click', function () {
                this.parentElement.style.display = 'none';
            });
        });
    });
</script>
</body>

</html>