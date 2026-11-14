(() => {
    const overlay = document.createElement('div');
    overlay.className = 'lightbox';
    overlay.setAttribute('role', 'dialog');
    overlay.setAttribute('aria-modal', 'true');
    overlay.style.cssText = 'position:fixed;inset:0;z-index:90;display:none;align-items:center;justify-content:center;padding:56px 16px;background:rgba(0,0,0,.92)';
    overlay.innerHTML = `
        <button type="button" data-action="close" aria-label="Close" style="position:absolute;top:12px;right:20px;color:#fff;font-size:40px;line-height:1;background:none;border:0;cursor:pointer">&times;</button>
        <button type="button" data-action="prev" aria-label="Previous" style="position:absolute;left:12px;top:50%;transform:translateY(-50%);width:48px;height:48px;border-radius:999px;border:0;background:rgba(255,255,255,.15);color:#fff;font-size:26px;cursor:pointer">&#8249;</button>
        <button type="button" data-action="next" aria-label="Next" style="position:absolute;right:12px;top:50%;transform:translateY(-50%);width:48px;height:48px;border-radius:999px;border:0;background:rgba(255,255,255,.15);color:#fff;font-size:26px;cursor:pointer">&#8250;</button>
        <figure style="margin:0;width:100%;max-width:1100px;display:flex;flex-direction:column;align-items:center">
            <div data-slot="media" style="width:100%;display:flex;justify-content:center"></div>
            <figcaption data-slot="caption" style="margin-top:12px;color:rgba(255,255,255,.9);font:14px/1.4 sans-serif;text-align:center"></figcaption>
        </figure>`;

    const part = name => overlay.querySelector(`[data-slot="${name}"], [data-action="${name}"]`);
    let items = [];
    let index = 0;
    let touchStartX = null;
    let lastFocus = null;

    const sourceOf = element => element.dataset.src || element.getAttribute('src') || element.querySelector('img')?.getAttribute('src') || '';
    const captionOf = element => element.dataset.caption || element.getAttribute('alt') || element.querySelector('img')?.getAttribute('alt') || '';
    const isVisible = element => element.offsetParent !== null;

    function createMedia(element) {
        const kind = element.dataset.kind || 'image';
        const source = sourceOf(element);
        if (kind === 'youtube') {
            const frame = document.createElement('iframe');
            Object.assign(frame, { src: source, allow: 'autoplay; encrypted-media; fullscreen', allowFullscreen: true });
            frame.style.cssText = 'width:100%;aspect-ratio:16/9;border:0;border-radius:10px';
            return frame;
        }
        if (kind === 'video') {
            const video = document.createElement('video');
            Object.assign(video, { src: source, controls: true, autoplay: true, playsInline: true });
            video.style.cssText = 'max-width:100%;max-height:78vh;border-radius:10px;background:#000';
            return video;
        }
        const image = document.createElement('img');
        Object.assign(image, { src: source, alt: captionOf(element) });
        image.style.cssText = 'max-width:100%;max-height:78vh;border-radius:10px;object-fit:contain';
        return image;
    }

    function render() {
        const element = items[index];
        part('media').replaceChildren(createMedia(element));
        const caption = captionOf(element);
        const counter = items.length > 1 ? `${index + 1} / ${items.length}` : '';
        part('caption').textContent = [counter, caption].filter(Boolean).join('  ·  ');
        part('prev').style.display = part('next').style.display = items.length > 1 ? '' : 'none';
    }

    function open(element) {
        const group = element.dataset.group;
        items = group ? [...document.querySelectorAll(`[data-zoom][data-group="${CSS.escape(group)}"]`)].filter(isVisible) : [element];
        if (!items.includes(element)) items = [element];
        index = items.indexOf(element);
        lastFocus = document.activeElement;
        render();
        overlay.style.display = 'flex';
        document.documentElement.style.overflow = 'hidden';
        part('close').focus();
    }

    function close() {
        overlay.style.display = 'none';
        part('media').replaceChildren();
        document.documentElement.style.overflow = '';
        lastFocus?.focus?.();
    }

    function move(step) {
        if (items.length < 2) return;
        index = (index + step + items.length) % items.length;
        render();
    }

    document.addEventListener('DOMContentLoaded', () => {
        document.body.appendChild(overlay);
        document.querySelectorAll('[data-zoom]').forEach(element => {
            if (!element.hasAttribute('tabindex') && !/^(A|BUTTON)$/.test(element.tagName)) element.tabIndex = 0;
        });
    });

    document.addEventListener('click', event => {
        const opener = event.target.closest('[data-open-group]');
        if (opener) {
            const first = document.querySelector(`[data-zoom][data-group="${CSS.escape(opener.dataset.openGroup)}"]`);
            if (first) open(first);
            return;
        }
        const trigger = event.target.closest('[data-zoom]');
        if (trigger && !overlay.contains(trigger)) {
            event.preventDefault();
            open(trigger);
            return;
        }
        if (!overlay.contains(event.target)) return;
        const action = event.target.closest('[data-action]')?.dataset.action;
        if (action === 'close' || event.target === overlay) close();
        if (action === 'prev') move(-1);
        if (action === 'next') move(1);
    });

    document.addEventListener('keydown', event => {
        if (overlay.style.display !== 'flex') {
            if (event.key === 'Enter' && event.target.matches?.('[data-zoom]')) open(event.target);
            return;
        }
        if (event.key === 'Escape') close();
        if (event.key === 'ArrowLeft') move(-1);
        if (event.key === 'ArrowRight') move(1);
    });

    overlay.addEventListener('touchstart', event => { touchStartX = event.touches[0].clientX; }, { passive: true });
    overlay.addEventListener('touchend', event => {
        if (touchStartX === null) return;
        const distance = event.changedTouches[0].clientX - touchStartX;
        if (Math.abs(distance) > 50) move(distance < 0 ? 1 : -1);
        touchStartX = null;
    });
})();
