'use strict';
(() => {
  const canvas = document.querySelector('.prompt-sky canvas');
  const ctx = canvas?.getContext('2d');
  if (!ctx) return;

  const motion = matchMedia('(prefers-reduced-motion: reduce)');
  const sky = canvas.parentElement;
  let palette = [];
  let elapsed = 0;
  let lastTime = 0;
  let visible = false;
  let frame = 0;
  let width, height;
  // Keep the same fan when the preview is resized or reopened.
  let seed = 0x4f1a9d;
  function random() {
    seed = (Math.imul(seed, 1664525) + 1013904223) >>> 0;
    return seed / 4294967296;
  }
  const rays = Array.from({length: 340}, (_, index) => {
    const position = index / 339 * 2 - 1;
    const angle = Math.sign(position) * Math.abs(position) ** 1.13 * 1.55;
    return {
      angle: angle + (random() - .5) * .025,
      length: .32 + random() ** .72 * .65,
      phase: random() * Math.PI * 2,
      speed: .3 + random() * .55,
      weight: random(),
      role: index % 3,
      color: 'hsl(' + (288 - Math.abs(angle) * 35) + ' 88% 54%)'
    };
  });

  function draw(ms) {
    ctx.clearRect(0, 0, width, height);
    const playing = !motion.matches && sky.dataset.motion !== 'off';
    if (playing && lastTime) elapsed += Math.min(ms - lastTime, 100);
    lastTime = ms;
    const time = elapsed / 1000;
    for (const ray of rays) {
      const phase = time * ray.speed + ray.phase;
      const angle = ray.angle + Math.sin(phase * .7) * .018;
      const length = ray.length * (1 + Math.sin(phase) * .06);
      const x = width * (.5 + Math.sin(angle) * length * .49);
      const y = height * (1.03 - Math.cos(angle) * length);
      ctx.strokeStyle = ctx.fillStyle = palette[ray.role] || ray.color;
      ctx.globalAlpha = .12 + ray.weight ** 2 * .69;
      ctx.lineWidth = .35 + ray.weight * .55;
      ctx.beginPath();
      ctx.moveTo(width / 2, height * 1.03);
      ctx.lineTo(x, y);
      ctx.stroke();
      if (ray.weight > .38) {
        ctx.beginPath();
        ctx.arc(x, y, .65 + ray.weight * 1.4, 0, Math.PI * 2);
        ctx.fill();
      }
    }
    if (playing) frame = requestAnimationFrame(draw);
  }

  function refresh() {
    cancelAnimationFrame(frame);
    lastTime = 0;
    width = canvas.clientWidth;
    height = canvas.clientHeight;
    if (!visible || !width || !height) return;
    const styles = getComputedStyle(sky);
    palette = sky.dataset.themeColors === 'on'
      ? ['--accent', '--secondary', '--highlight'].map(key => styles.getPropertyValue(key).trim())
      : [];
    const ratio = Math.min(devicePixelRatio, 2);
    canvas.width = Math.round(width * ratio);
    canvas.height = Math.round(height * ratio);
    ctx.setTransform(ratio, 0, 0, ratio, 0, 0);
    draw(performance.now());
  }
  new IntersectionObserver(([entry]) => {
    visible = entry.isIntersecting;
    refresh();
  }).observe(canvas);
  new ResizeObserver(refresh).observe(canvas);
  const observer = new MutationObserver(refresh);
  observer.observe(sky, {attributeFilter: ['data-motion', 'data-theme-colors']});
  observer.observe(document.documentElement, {attributeFilter: ['style']});
  motion.addEventListener('change', refresh);
})();
