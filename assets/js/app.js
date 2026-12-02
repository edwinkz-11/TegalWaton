document.addEventListener('DOMContentLoaded', () => {
    const menuToggle = document.getElementById('menuToggle');
    const mobileMenu = document.getElementById('mobileMenu');
    if (menuToggle && mobileMenu) {
        menuToggle.addEventListener('click', () => {
            const isOpen = !mobileMenu.classList.toggle('hidden');
            menuToggle.setAttribute('aria-expanded', String(isOpen));
            menuToggle.textContent = isOpen ? menuToggle.dataset.close : menuToggle.dataset.open;
        });
    }

    document.querySelectorAll('.toggle-desc').forEach(button => {
        button.addEventListener('click', () => {
            const description = button.closest('article').querySelector('.event-desc');
            const expanded = description.classList.toggle('expanded');
            button.textContent = expanded ? button.dataset.less : button.dataset.more;
            button.setAttribute('aria-expanded', String(expanded));
        });
    });

    const scrollKey = 'tegalwaton-scroll';
    document.querySelectorAll('[data-keep-scroll]').forEach(link => {
        link.addEventListener('click', () => {
            try { sessionStorage.setItem(scrollKey, String(window.scrollY)); } catch (error) { /* penyimpanan dinonaktifkan */ }
        });
    });
    try {
        const savedScroll = sessionStorage.getItem(scrollKey);
        if (savedScroll !== null) {
            sessionStorage.removeItem(scrollKey);
            window.scrollTo(0, Number(savedScroll));
        }
    } catch (error) { /* penyimpanan dinonaktifkan */ }

    document.querySelectorAll('form[data-confirm]').forEach(form => {
        form.addEventListener('submit', event => {
            if (!window.confirm(form.dataset.confirm)) event.preventDefault();
        });
    });
});
