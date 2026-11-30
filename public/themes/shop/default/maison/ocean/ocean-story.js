const clips = Object.fromEntries([...document.querySelectorAll('.backdrop video')].map(video => [video.id, video]));
const surface = document.querySelector('#surface');
const gem = document.querySelector('#gem');
const statusText = document.querySelector('.status');
const reducedMotion = matchMedia('(prefers-reduced-motion: reduce)');
const chapters = ['profondo', 'bleu', 'santal'].map(id => document.getElementById(id));
let boundaries = [];
let destination = 0;
let level = 0;
let trip = null;
let opened = false;
let revealComplete = false;
let current = clips.idle;
let requested = null;
let revision = 0;
let queued = false;
current.classList.add('current');

function shouldPlay(clip) {
    return !document.hidden && (!reducedMotion.matches || clip === clips.reveal);
}

function restingClip() {
    if (level === 0 && opened) return revealComplete ? clips.bottle : clips.reveal;
    return [clips.idle, clips.shallow, clips.rift, clips.floor][level];
}

function settle(clip) {
    current = clip;
    for (const item of Object.values(clips)) {
        item.classList.toggle('current', item === clip);
        item.classList.remove('incoming');
        if (item !== clip || !shouldPlay(item)) item.pause();
    }
}

async function present(clip, startTime = null) {
    if (clip === requested && startTime === null) return;
    const ticket = ++revision;
    requested = clip;
    settle(current);
    try {
        if (startTime !== null) clip.currentTime = startTime;
        if (shouldPlay(clip)) await clip.play();
        else if (clip.readyState < 2) {
            clip.preload = 'auto';
            await new Promise(resolve => clip.addEventListener('loadeddata', resolve, { once: true }));
        }
        if (ticket !== revision || document.hidden || clip === current) return;
        clip.classList.add('incoming');
        const effect = clip.getAnimations()[0];
        if (effect) await effect.finished;
        if (ticket === revision) settle(clip);
    } catch {
        if (ticket !== revision) return;
        settle(current);
        requested = null;
        if (trip?.clip === clip) arrive();
        else if (clip === clips.reveal) {
            opened = false;
            gem.hidden = false;
            statusText.textContent = 'Chạm vào ngọc để thử lại.';
        }
    }
}

function begin(from, to, progress = 0) {
    const edge = Math.min(from, to);
    const down = [opened ? clips.diveBottle : clips.dive, clips.approachRift, clips.approachFloor];
    const up = [opened ? clips.riseBottle : clips.riseSurface, clips.riseRift, clips.riseFloor];
    const clip = (to > from ? down : up)[edge];
    const length = [3.8, 3.35, 2.85][edge];
    trip = { from, to, clip, length };
    clip.playbackRate = destination === to ? 1 : 1.8;
    present(clip, Math.max(0, Math.min(length - 0.045, progress * length)));
}

function arrive() {
    if (!trip) return;
    level = trip.to;
    trip = null;
    navigate();
}

function navigate() {
    if (reducedMotion.matches) {
        trip = null;
        level = destination;
    }
    gem.hidden = opened || destination !== 0 || level !== 0 || Boolean(trip);
    if (trip) {
        const direction = Math.sign(trip.to - trip.from);
        if ((destination - trip.from) * direction <= 0) {
            const progress = Math.min(1, trip.clip.currentTime / trip.length);
            begin(trip.to, trip.from, 1 - progress);
        } else {
            trip.clip.playbackRate = destination === trip.to ? 1 : 1.8;
            present(trip.clip);
        }
    } else if (destination !== level) {
        begin(level, level + Math.sign(destination - level));
    } else {
        present(restingClip());
    }
}

function updateZone() {
    queued = false;
    const position = Math.max(0, window.scrollY);
    const margin = Math.min(46, surface.clientHeight * 0.065);
    while (destination < boundaries.length && position > boundaries[destination] + margin) destination++;
    while (destination > 0 && position < boundaries[destination - 1] - margin) destination--;
    if (destination !== 0 && opened) revealComplete = true;
    if (!document.hidden) navigate();
}

function onScroll() {
    if (queued) return;
    queued = true;
    requestAnimationFrame(updateZone);
}

function measure() {
    const height = surface.clientHeight;
    boundaries = [height * 0.21, chapters[1].offsetTop - height * 0.50, chapters[2].offsetTop - height * 0.50];
    updateZone();
}

gem.addEventListener('click', () => {
    opened = true;
    gem.hidden = true;
    statusText.textContent = '';
    present(clips.reveal);
});

function holdBottle() {
    if (destination !== 0 || requested !== clips.reveal) return;
    revealComplete = true;
    statusText.textContent = 'Acqua di Giò Profondo';
    present(clips.bottle);
}

clips.reveal.addEventListener('timeupdate', () => {
    if (clips.reveal.currentTime >= 5.5) holdBottle();
});
clips.reveal.addEventListener('ended', holdBottle);
clips.dive.addEventListener('timeupdate', () => {
    if (trip?.clip === clips.dive && clips.dive.currentTime >= trip.length) arrive();
});
for (const clip of [clips.dive, clips.diveBottle, clips.approachRift, clips.approachFloor, clips.riseFloor, clips.riseRift, clips.riseBottle, clips.riseSurface]) {
    clip.addEventListener('ended', () => { if (trip?.clip === clip) arrive(); });
    clip.addEventListener('error', () => { if (trip?.clip === clip) arrive(); });
}

function refreshPlayback() {
    revision++;
    requested = null;
    settle(current);
    if (!document.hidden) updateZone();
}
window.addEventListener('scroll', onScroll, { passive: true });
window.addEventListener('resize', measure);
window.addEventListener('pageshow', measure);
document.addEventListener('visibilitychange', refreshPlayback);
reducedMotion.addEventListener('change', refreshPlayback);
measure();
