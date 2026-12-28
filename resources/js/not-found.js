// 404 page: a torch follows the mouse or finger. Once all three wolves are found, the day breaks and they meet.

const scene = document.querySelector('[data-lost]');
const night = scene.querySelector('.lost-night');
const hint = scene.querySelector('[data-hint]');
const wolves = [...scene.querySelectorAll('[data-wolf]')];
const slots = [...scene.querySelectorAll('[data-den] span')];
const calm = matchMedia('(prefers-reduced-motion: reduce)').matches;

const light = { x: innerWidth / 2, y: scene.clientHeight - 170 };
let target = { ...light };
let running = false;
let touched = false;
const started = performance.now();

const middle = (element) => {
    const box = element.getBoundingClientRect();
    return { x: box.left + box.width / 2, y: box.top + box.height / 2, width: box.width };
};

/** Lets the wolves walk to their places, measured from where they sit without the move */
const gather = () => {
    const edge = scene.getBoundingClientRect();
    wolves.forEach((wolf, index) => {
        const to = middle(slots[index]);
        const x = wolf.offsetLeft + wolf.offsetWidth / 2;
        const y = wolf.offsetTop + wolf.offsetHeight / 2;
        wolf.style.setProperty('--dx', `${to.x - edge.left - x}px`);
        wolf.style.setProperty('--dy', `${to.y - edge.top - y}px`);
        wolf.style.setProperty('--grow', to.width / wolf.offsetWidth);
    });
};

const say = (text) => {
    document.getElementById('announcer').textContent = text;
};

const breakDay = () => {
    scene.classList.add('is-day');
    gather();
    addEventListener('resize', gather);
    say(scene.querySelector('.lost-message-found').innerText);
};

const find = (wolf) => {
    if (wolf.classList.contains('is-found')) return;
    wolf.classList.add('is-found');
    const bubble = wolf.querySelector('.lost-bubble');
    wolf.querySelector('button').setAttribute('aria-label', bubble.innerText.replace('\n', ': '));
    const found = wolves.filter((other) => other.classList.contains('is-found')).length;
    hint.textContent = scene.dataset.progress.replace(':found', found);
    say(`${bubble.innerText} ${hint.textContent}`);
    // Time to read the last bubble before everything moves
    if (found === wolves.length) setTimeout(breakDay, 2200);
};

const draw = (now) => {
    // One slow sweep shows that there is a torch, then it rests until someone takes it
    const sweep = Math.min((now - started) / 4500, 1);
    if (!touched && !calm) target = { x: innerWidth * (0.5 + 0.34 * Math.sin(sweep * Math.PI * 2)), y: light.y };
    light.x += (target.x - light.x) * (calm ? 1 : 0.18);
    light.y += (target.y - light.y) * (calm ? 1 : 0.18);
    night.style.setProperty('--x', `${light.x}px`);
    night.style.setProperty('--y', `${light.y}px`);
    running = !scene.classList.contains('is-day')
        && ((!touched && !calm && sweep < 1) || Math.hypot(target.x - light.x, target.y - light.y) > 0.5);
    if (running) requestAnimationFrame(draw);
};

const shine = (x, y) => {
    touched = true;
    target = { x, y };
    if (!running) {
        running = true;
        requestAnimationFrame(draw);
    }
};

const point = (event) => {
    const edge = scene.getBoundingClientRect();
    shine(event.clientX - edge.left, event.clientY - edge.top);
    wolves.forEach((wolf) => {
        const { x, y, width } = middle(wolf);
        if (Math.hypot(event.clientX - x, event.clientY - y) < width * 0.75) find(wolf);
    });
};

scene.addEventListener('pointermove', point);
scene.addEventListener('pointerdown', point);

// Keyboard and screen reader: focus moves the light, pressing the button finds the wolf
wolves.forEach((wolf) => {
    const button = wolf.querySelector('button');
    button.addEventListener('focus', () => shine(wolf.offsetLeft + wolf.offsetWidth / 2, wolf.offsetTop + wolf.offsetHeight / 2));
    button.addEventListener('click', () => find(wolf));
});

running = true;
requestAnimationFrame(draw);
