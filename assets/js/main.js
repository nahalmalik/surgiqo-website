
document.addEventListener('DOMContentLoaded', () => {
    const menuToggle = document.getElementById('menuToggle');
    const mainNav = document.getElementById('mainNav');
    const dropdown = document.querySelector('.nav-dropdown');
    const dropdownTrigger = document.querySelector('.dropdown-trigger');

    if (menuToggle && mainNav) {
        menuToggle.addEventListener('click', () => {
            const isOpen = mainNav.classList.toggle('open');

            menuToggle.setAttribute('aria-expanded', String(isOpen));
            menuToggle.setAttribute('aria-label', isOpen ? 'Close navigation' : 'Open navigation');
        });
    }

    if (dropdown && dropdownTrigger) {
        dropdownTrigger.addEventListener('click', (event) => {
            if (window.innerWidth <= 900) {
                event.preventDefault();
                dropdown.classList.toggle('mobile-expanded');
            }
        });
    }

    document.addEventListener('click', (event) => {
        if (
            mainNav &&
            menuToggle &&
            !mainNav.contains(event.target) &&
            !menuToggle.contains(event.target)
        ) {
            mainNav.classList.remove('open');
            menuToggle.setAttribute('aria-expanded', 'false');
        }
    });
});
