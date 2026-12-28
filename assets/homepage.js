(() => {
  const demo = document.querySelector('.lesson-demo');
  const carousel = demo.closest('.hero-carousel');
  const phrase = carousel.querySelector('.hero-phrase');
  const starter = document.querySelector('.lesson-starter');
  const panels = [carousel.querySelector('.hero-teacher'), phrase, demo];
  const switches = carousel.querySelector('.hero-switch');
  const [play, ...selectors] = switches.children;
  const reduce = matchMedia('(prefers-reduced-motion: reduce)');
  let paused = reduce.matches;
  let panel = 0;
  let timer;

  function schedule() {
    clearTimeout(timer);
    if (paused || document.hidden || starter.contains(document.activeElement) || panels[panel].contains(document.activeElement)) return;
    timer = setTimeout(() => showPanel((panel + 1) % panels.length), 8000);
  }
  function showPanel(next) {
    panel = next;
    starter.hidden = panels[panel] === phrase;
    panels.forEach((element, i) => {
      element.inert = i !== panel;
      selectors[i].setAttribute('aria-pressed', String(i === panel));
    });
    schedule();
  }
  function setPaused(value) {
    paused = value;
    play.dataset.paused = String(value);
    play.title = value ? play.dataset.play : play.dataset.pause;
    play.setAttribute('aria-label', play.title);
    schedule();
  }
  selectors.forEach((button, i) => { button.onclick = () => showPanel(i); });
  play.onclick = () => setPaused(!paused);
  reduce.addEventListener('change', () => { if (reduce.matches) setPaused(true); });
  document.addEventListener('visibilitychange', schedule);
  for (const area of [starter, carousel]) {
    area.addEventListener('focusin', schedule);
    area.addEventListener('focusout', () => queueMicrotask(schedule));
  }
  carousel.addEventListener('pointerdown', schedule);
  const draftForm = phrase.querySelector('form');
  phrase.addEventListener('click', event => {
    if (!event.target.closest('textarea,button,.phrase-entry') && !window.getSelection()?.toString()) {
      draftForm.requestSubmit();
    }
  });
  draftForm.elements.draft.addEventListener('keydown', event => {
    if (event.key === 'Enter' && !event.shiftKey && !event.isComposing) {
      event.preventDefault();
      draftForm.requestSubmit();
    }
  });
  setPaused(paused);
  switches.hidden = false;
  const covers = demo.querySelector('.demo-covers').children;
  const questions = demo.querySelector('.demo-check');
  const controls = demo.querySelector('.demo-controls');
  let index = 0;
  function move(step) {
    covers[index].hidden = questions.children[index].hidden = true;
    index = (index + step + covers.length) % covers.length;
    covers[index].hidden = questions.children[index].hidden = false;
    controls.querySelector('span').textContent = (index + 1) + ' / ' + covers.length;
  }
  document.querySelectorAll('.hero-ideas [data-idea]').forEach(button => {
    button.addEventListener('click', () => {
      move(Number(button.dataset.idea) - index);
      showPanel(panels.indexOf(demo));
    });
  });
  controls.firstElementChild.onclick = () => move(-1);
  controls.lastElementChild.onclick = () => move(1);
  questions.addEventListener('click', event => {
    const option = event.target.closest('button');
    if (!option) return;
    for (const button of option.parentElement.children) button.setAttribute('aria-pressed', String(button === option));
    questions.children[index].querySelector('[role=status]').textContent =
      option.dataset.correct === '1' ? questions.dataset.yes : questions.dataset.no;
  });

  const viewer = document.querySelector('#tour dialog');
  for (const shot of document.querySelectorAll('.tour-shots button')) {
    shot.onclick = () => {
      const img = shot.querySelector('img');
      viewer.querySelector('img').src = img.src;
      viewer.querySelector('#shot-title').textContent = img.alt;
      viewer.showModal();
    };
  }
  viewer.onclick = e => { if (e.target === viewer) viewer.close(); };

})();
