type FlySource = {
    x: number;
    y: number;
};

function resolveSource(from: HTMLElement | EventTarget | null | undefined): FlySource {
    const el = from instanceof HTMLElement ? from : null;
    const rect = el?.getBoundingClientRect();

    if (rect && rect.width > 0 && rect.height > 0) {
        return {
            x: rect.left + rect.width / 2,
            y: rect.top + rect.height / 2,
        };
    }

    return {
        x: window.innerWidth / 2,
        y: Math.min(window.innerHeight * 0.72, window.innerHeight - 120),
    };
}

export function triggerFlyToCart(
    from: HTMLElement | EventTarget | null | undefined,
    _image?: string | null,
): void {
    playFlyToCart(resolveSource(from));
}

export function playFlyToCart(source?: FlySource): void {
    const start = source ?? {
        x: window.innerWidth / 2,
        y: Math.min(window.innerHeight * 0.72, window.innerHeight - 120),
    };

    const target = document.querySelector<HTMLElement>('[data-cart-target]');
    const targetRect = target?.getBoundingClientRect();
    const endX = targetRect
        ? targetRect.left + targetRect.width / 2
        : window.innerWidth - 36;
    const endY = targetRect
        ? targetRect.top + targetRect.height / 2
        : 28;

    const flyer = document.createElement('div');
    flyer.setAttribute('aria-hidden', 'true');
    flyer.className = 'fly-to-cart';
    flyer.innerHTML = '<i class="fa-solid fa-bag-shopping"></i>';

    const startSize = 42;
    const dx = endX - start.x;
    const dy = endY - start.y;

    flyer.style.width = `${startSize}px`;
    flyer.style.height = `${startSize}px`;
    flyer.style.left = `${start.x - startSize / 2}px`;
    flyer.style.top = `${start.y - startSize / 2}px`;
    flyer.style.setProperty('--dx', `${dx}px`);
    flyer.style.setProperty('--dy', `${dy}px`);

    document.body.appendChild(flyer);
    void flyer.offsetWidth;
    flyer.classList.add('is-flying');

    const badge = target?.querySelector('.cart-badge');
    window.setTimeout(() => {
        badge?.classList.remove('is-bump');
        void (badge as HTMLElement | undefined)?.offsetWidth;
        badge?.classList.add('is-bump');
        window.setTimeout(() => badge?.classList.remove('is-bump'), 280);
    }, 480);

    window.setTimeout(() => {
        flyer.remove();
    }, 750);
}
