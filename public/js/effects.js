// Efek spotlight & tilt pada card. Hanya untuk mouse, satu listener untuk semua card.
(() => {
    if (!matchMedia('(hover: hover) and (pointer: fine)').matches || matchMedia('(prefers-reduced-motion: reduce)').matches) return;
    let frame = 0;
    document.addEventListener('pointermove', (e) => {
        const card = e.target.closest?.('.card');
        if (!card || frame) return;
        frame = requestAnimationFrame(() => {
            frame = 0;
            const box = card.getBoundingClientRect();
            const x = e.clientX - box.left, y = e.clientY - box.top;
            card.style.setProperty('--x', `${x}px`);
            card.style.setProperty('--y', `${y}px`);
            if ('tilt' in card.dataset) {
                card.style.setProperty('--rx', `${(0.5 - y / box.height) * 6}deg`);
                card.style.setProperty('--ry', `${(x / box.width - 0.5) * 6}deg`);
            }
        });
    }, { passive: true });
})();
