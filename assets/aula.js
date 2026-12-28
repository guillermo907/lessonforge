(() => {
  const normalClick = event => !event.defaultPrevented && event.button === 0 &&
    !event.ctrlKey && !event.metaKey && !event.shiftKey && !event.altKey;
  const setNext = (link, next) => {
    const url = new URL(link.href);
    url.searchParams.set('next', next);
    link.href = url.href;
  };
  const paid = document.querySelector('#aula-paid');
  if (paid) {
    document.querySelector('.aula-grid').addEventListener('click', event => {
      const card = event.target.closest('.aula-card[data-free]');
      if (!card || !normalClick(event)) return;
      event.preventDefault();
      paid.querySelector('h2').textContent = card.querySelector('h2').textContent;
      paid.querySelector('img').src = card.querySelector('img').src;
      paid.querySelector('.invite-free').href = card.dataset.free;
      const signIn = paid.querySelector('.invite-signin');
      if (signIn) setNext(signIn, 'recursos/' + card.id);
      paid.showModal();
    });
  }

  const join = document.querySelector('#aula-join');
  if (join) {
    const invite = link => {
      setNext(join.querySelector('.invite-main'), link.dataset.next);
      setNext(join.querySelector('.invite-signin'), link.dataset.next);
      join.showModal();
    };
    document.querySelectorAll('[data-pdf][data-next]').forEach(link => {
      link.addEventListener('click', event => {
        if (!normalClick(event)) return;
        event.preventDefault();
        invite(link);
      });
      // A direct link or a second tab may have reached the server first.
      if (link.dataset.pdf === join.dataset.pending) {
        const url = new URL(location.href);
        url.searchParams.delete('unirse');
        history.replaceState(history.state, '', url);
        link.focus();
        invite(link);
      }
    });
  }
  document.querySelectorAll('.aula-invite').forEach(dialog => {
    dialog.addEventListener('click', event => {
      if (event.target !== dialog) return;
      const rect = dialog.getBoundingClientRect();
      if (event.clientX < rect.left || event.clientX > rect.right ||
          event.clientY < rect.top || event.clientY > rect.bottom) dialog.close();
    });
  });

  const guide = document.querySelector('#guia');
  if (!guide) return;
  const openGuide = () => { guide.open = true; };
  document.querySelector('.aula-actions a[href="#guia"]').addEventListener('click', openGuide);
  if (location.hash === '#guia') openGuide();

  const view = document.querySelector('#aula-projection');
  const show = document.querySelector('#aula-show');
  show.hidden = false;
  show.addEventListener('click', () => {
    if (!view.querySelector('.aula-page')) {
      view.append(document.querySelector('.aula > .aula-page').cloneNode(true));
    }
    view.showModal();
    view.scrollTop = 0;
  });
})();
