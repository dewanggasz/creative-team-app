/**
 * Creativly — efek kartu misi (miring + kilau hologram)
 *
 * Memakai event delegation di document, jadi tetap jalan walaupun
 * Livewire mengganti isi halaman (filter, paginasi, dll).
 * Hanya aktif di perangkat dengan kursor, dan mati otomatis untuk
 * pengguna yang memilih "kurangi animasi".
 */
const finePointer = window.matchMedia('(hover: hover) and (pointer: fine)');
const reducedMotion = window.matchMedia('(prefers-reduced-motion: reduce)');

let activeCard = null;

function resetCard(card) {
    card.classList.remove('is-tilting');
    card.style.setProperty('--rx', '0deg');
    card.style.setProperty('--ry', '0deg');
    card.style.setProperty('--holo', '0');
}

document.addEventListener('pointermove', (event) => {
    if (!finePointer.matches || reducedMotion.matches) return;

    const card = event.target instanceof Element ? event.target.closest('[data-tilt]') : null;

    if (activeCard && activeCard !== card) {
        resetCard(activeCard);
        activeCard = null;
    }
    if (!card) return;

    activeCard = card;
    const rect = card.getBoundingClientRect();
    const x = (event.clientX - rect.left) / rect.width;
    const y = (event.clientY - rect.top) / rect.height;

    card.classList.add('is-tilting');
    card.style.setProperty('--ry', `${((x - 0.5) * 8).toFixed(2)}deg`);
    card.style.setProperty('--rx', `${((0.5 - y) * 6).toFixed(2)}deg`);
    card.style.setProperty('--px', `${(x * 100).toFixed(1)}%`);
    card.style.setProperty('--py', `${(y * 100).toFixed(1)}%`);
    card.style.setProperty('--holo', '1');
}, { passive: true });

document.addEventListener('pointerleave', () => {
    if (activeCard) {
        resetCard(activeCard);
        activeCard = null;
    }
});