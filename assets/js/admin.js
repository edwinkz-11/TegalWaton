document.addEventListener('DOMContentLoaded', () => {
    const sidebar = document.getElementById('sidebar');
    const backdrop = document.getElementById('sidebarBackdrop');
    const toggle = document.getElementById('sidebarToggle');
    if (sidebar && backdrop && toggle) {
        const toggleSidebar = () => {
            sidebar.classList.toggle('-translate-x-full');
            backdrop.classList.toggle('hidden');
        };
        toggle.addEventListener('click', toggleSidebar);
        backdrop.addEventListener('click', toggleSidebar);
    }

    document.querySelectorAll('form[data-confirm]').forEach(form => {
        form.addEventListener('submit', event => {
            if (!window.confirm(form.dataset.confirm)) event.preventDefault();
        });
    });

    document.querySelectorAll('[data-auto-submit]').forEach(field => {
        field.addEventListener('change', () => field.form.submit());
    });

    document.querySelectorAll('input[type="file"][data-preview]').forEach(input => {
        const target = document.getElementById(input.dataset.preview);
        if (!target) return;
        input.addEventListener('change', () => {
            target.replaceChildren(...[...input.files].map(file => {
                const item = document.createElement(file.type.startsWith('image/') ? 'img' : 'div');
                item.className = 'w-full aspect-square rounded-lg object-cover bg-gray-100 text-[10px] flex items-center justify-center text-gray-500 p-1 text-center';
                if (item.tagName === 'IMG') item.src = URL.createObjectURL(file);
                else item.textContent = file.name;
                return item;
            }));
        });
    });

    document.querySelectorAll('[data-toggle-target]').forEach(select => {
        const target = document.getElementById(select.dataset.toggleTarget);
        const update = () => target.classList.toggle('hidden', select.value !== select.dataset.toggleValue);
        select.addEventListener('change', update);
        update();
    });

    document.querySelectorAll('form[data-dirty-check]').forEach(form => {
        let dirty = false;
        form.addEventListener('input', () => { dirty = true; });
        form.addEventListener('submit', () => { dirty = false; });
        window.addEventListener('beforeunload', event => {
            if (dirty) event.preventDefault();
        });
    });
});
