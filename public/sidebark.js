// Sidebar Logic — semua dibungkus DOMContentLoaded agar elemen pasti ada
document.addEventListener('DOMContentLoaded', () => {
    const sidebar    = document.getElementById('sidebar');
    const toggleBtn  = document.getElementById('sidebarToggleBtn');
    const toggleIcon = document.getElementById('toggleIcon');
    const mobileToggle = document.getElementById('mobileMenuToggle');
    const overlay    = document.getElementById('sidebarOverlay');

    if (!sidebar || !toggleBtn || !mobileToggle || !overlay) {
        console.warn('[sidebark] Elemen sidebar tidak ditemukan, skip init.');
        return;
    }

    let isExpanded = false;

    // Toggle expand/collapse sidebar (desktop)
    toggleBtn.addEventListener('click', () => {
        isExpanded = !isExpanded;
        sidebar.classList.toggle('expanded', isExpanded);
        toggleIcon.classList.toggle('fa-chevron-right', !isExpanded);
        toggleIcon.classList.toggle('fa-chevron-left', isExpanded);
    });

    // Buka sidebar di mobile
    mobileToggle.addEventListener('click', () => {
        sidebar.classList.add('mobile-open');
        overlay.classList.add('active');
    });

    // Tutup sidebar saat overlay diklik
    overlay.addEventListener('click', () => {
        sidebar.classList.remove('mobile-open');
        overlay.classList.remove('active');
    });

    // Tutup sidebar saat resize ke desktop
    window.addEventListener('resize', () => {
        if (window.innerWidth > 768) {
            sidebar.classList.remove('mobile-open');
            overlay.classList.remove('active');
        }
    });
});