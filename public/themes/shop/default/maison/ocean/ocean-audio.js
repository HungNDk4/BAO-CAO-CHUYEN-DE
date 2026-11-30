const soundButton = document.querySelector('.sound-toggle');
const oceanBed = document.querySelector('#surface-sound');
const waterBed = document.querySelector('#water-sound');
const breakingGem = document.querySelector('#reveal');
let soundOn = false;
let audioEpoch = 0;
let mixTimer = null;

function mixAmbience() {
    const shot = document.querySelector('.backdrop video.incoming, .backdrop video.current');
    const incoming = document.querySelector('.backdrop video.incoming') || shot;
    if (!incoming) return;
    const t = incoming.currentTime;
    let depth = 1;
    if (['idle', 'reveal', 'bottle'].includes(incoming.id)) depth = 0;
    if (['dive','diveBottle'].includes(incoming.id)) depth = Math.min(1, t / 3);
    if (['riseSurface','riseBottle'].includes(incoming.id)) depth = Math.max(0, 1 - t / 3.5);
    const gemAudible = incoming === breakingGem;
    breakingGem.muted = !gemAudible;
    breakingGem.volume = 0.72;
    const surfaceGain = gemAudible ? 0 : 0.85 * (1-depth);
    oceanBed.volume += (surfaceGain - oceanBed.volume) * 0.24;
    waterBed.volume += (0.76 * depth - waterBed.volume) * 0.24;
}

function silence() {
    audioEpoch++;
    clearInterval(mixTimer);
    breakingGem.muted = true;
    for (const track of [oceanBed, waterBed]) {
        track.pause();
        track.volume = 0;
    }
}

async function startAmbience() {
    const epoch = ++audioEpoch;
    oceanBed.volume = waterBed.volume = 0;
    try {
        await Promise.all([oceanBed.play(), waterBed.play()]);
        if (epoch !== audioEpoch) return;
        mixAmbience();
        clearInterval(mixTimer);
        mixTimer = setInterval(mixAmbience, 65);
    } catch {
        if (epoch === audioEpoch) setSound(false);
    }
}

function setSound(enabled) {
    soundOn = enabled;
    soundButton.textContent = enabled ? soundButton.dataset.off : soundButton.dataset.on;
    soundButton.setAttribute('aria-pressed', String(enabled));
    if (enabled && !document.hidden) startAmbience();
    else silence();
}
soundButton.addEventListener('click', () => setSound(!soundOn));
document.addEventListener('visibilitychange', () => {
    if (document.hidden) silence();
    else if (soundOn) startAmbience();
});
