(() => {
    const hero = document.querySelector('.hero');
    const faces = [...hero.querySelectorAll('.face')];
    const collections = [...document.querySelectorAll('[data-season]')];
    const headings = [...hero.querySelectorAll('[data-season-heading]')];
    let active = 0;
    let moving = false;
    const reduced = matchMedia('(prefers-reduced-motion: reduce)');

    let start = null;
    function syncVideo() {
        faces.forEach((face, index) => {
            const video = face.querySelector('video');
            if ((index === active || (moving && !face.hidden)) && !document.hidden && !reduced.matches) video.play().catch(() => {});
            else video.pause();
        });
    }
    async function rotate(direction) {
        if (moving) return;
        moving = true;
        const index = (active + direction + faces.length) % faces.length;
        const previous = faces[active];
        const next = faces[index];
        active = index;
        next.hidden = false;
        next.style.zIndex = '1';
        syncVideo();
        if (!reduced.matches) {
            const timing = {duration: 920, easing: 'cubic-bezier(.4,0,.18,1)', fill: 'both'};
            const pan = (offset) => 'scale(1.25) translateX(' + offset + '%)';
            const outgoing = previous.animate([{transform:'none'}, {transform:pan(-9 * direction),filter:'blur(3px)'}], timing);
            const incoming = next.animate([{transform:pan(9 * direction),opacity:0,filter:'blur(3px)'},{transform:'none',opacity:1,filter:'blur(0)'}], timing);
            await Promise.allSettled([incoming.finished,outgoing.finished]);
            previous.hidden = true;
            incoming.cancel();
            outgoing.cancel();
        }
        previous.hidden = true;
        next.style.zIndex = '';
        moving = false;
        collections.forEach((section, i) => {
            section.hidden = i !== index;
            headings[i].hidden = i !== index;
        });
        document.querySelector('#position').textContent = String(index + 1).padStart(2, '0') + ' / 04';
        syncVideo();
    }
    hero.querySelectorAll('[data-step]').forEach(button => button.addEventListener('click', () => rotate(Number(button.dataset.step))));
    hero.addEventListener('keydown', event => {
        if (!['ArrowLeft','ArrowRight'].includes(event.key)) return;
        event.preventDefault();
        rotate(event.key === 'ArrowLeft' ? -1 : 1);
    });
    hero.addEventListener('pointerdown', event => {
        if (event.target.closest('button') || !event.isPrimary) return;
        start = [event.clientX,event.clientY];
        hero.setPointerCapture(event.pointerId);
    });
    hero.addEventListener('pointerup', event => {
        if (!start) return;
        const dx = event.clientX - start[0];
        if (Math.abs(dx) > 50 && Math.abs(dx) > Math.abs(event.clientY - start[1])) rotate(dx < 0 ? 1 : -1);
        start = null;
    });
    hero.addEventListener('pointercancel', () => { start = null; });
    document.querySelectorAll('[data-sku]').forEach(img => {
        const source = window.MAISON_CUTOUTS?.[img.dataset.sku];
        if (source) img.src = source;
    });
    reduced.addEventListener('change',syncVideo);
    document.addEventListener('visibilitychange',syncVideo);
    syncVideo();
})();
