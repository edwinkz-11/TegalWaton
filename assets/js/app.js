document.addEventListener('DOMContentLoaded', () => {
    const navbar = document.getElementById('navbar');
    if (navbar) {
        const updateNavbar = () => navbar.classList.toggle('nav-scrolled', window.scrollY > 30);
        window.addEventListener('scroll', updateNavbar, { passive: true });
        updateNavbar();
    }

    const menuToggle = document.getElementById('menuToggle');
    const mobileMenu = document.getElementById('mobileMenu');
    if (menuToggle && mobileMenu) {
        menuToggle.addEventListener('click', () => {
            const isOpen = !mobileMenu.classList.toggle('hidden');
            menuToggle.setAttribute('aria-expanded', String(isOpen));
        });
    }

    const counters = document.querySelectorAll('.stat-counter');
    const statsSection = document.querySelector('.stats-section');
    if (counters.length && statsSection && 'IntersectionObserver' in window) {
        const animate = () => counters.forEach(counter => {
            const target = Number(counter.dataset.target) || 0;
            const suffix = counter.dataset.plus ? '+' : '';
            const start = performance.now();
            const step = now => {
                const progress = Math.min((now - start) / 1600, 1);
                counter.textContent = Math.round(target * (1 - Math.pow(1 - progress, 3))).toLocaleString('en-US') + suffix;
                if (progress < 1) requestAnimationFrame(step);
            };
            requestAnimationFrame(step);
        });
        const observer = new IntersectionObserver(entries => {
            if (entries[0].isIntersecting) {
                animate();
                observer.disconnect();
            }
        }, { threshold: 0.4 });
        observer.observe(statsSection);
    }

    document.querySelectorAll('.toggle-desc').forEach(button => {
        button.addEventListener('click', () => {
            const description = button.closest('article').querySelector('.event-desc');
            const expanded = description.classList.toggle('expanded');
            button.textContent = expanded ? button.dataset.less : button.dataset.more;
        });
    });

    const revealItems = document.querySelectorAll('.reveal');
    if ('IntersectionObserver' in window) {
        const observer = new IntersectionObserver(entries => entries.forEach(entry => {
            if (entry.isIntersecting) {
                entry.target.classList.add('is-visible');
                observer.unobserve(entry.target);
            }
        }), { rootMargin: '0px 0px -40px 0px' });
        revealItems.forEach((item, index) => {
            item.style.transitionDelay = `${(index % 4) * 60}ms`;
            observer.observe(item);
        });
    } else {
        revealItems.forEach(item => item.classList.add('is-visible'));
    }

    const scrollKey = 'tegalwaton-scroll';
    document.querySelectorAll('[data-keep-scroll]').forEach(link => {
        link.addEventListener('click', () => sessionStorage.setItem(scrollKey, String(window.scrollY)));
    });
    const savedScroll = sessionStorage.getItem(scrollKey);
    if (savedScroll !== null) {
        sessionStorage.removeItem(scrollKey);
        window.scrollTo(0, Number(savedScroll));
    }

    document.querySelectorAll('form[data-confirm]').forEach(form => {
        form.addEventListener('submit', event => {
            if (!window.confirm(form.dataset.confirm)) event.preventDefault();
        });
    });
});
