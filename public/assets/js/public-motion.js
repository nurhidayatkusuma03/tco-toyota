(() => {
  'use strict';
  const main = document.querySelector('main');
  if (!main || !window.IntersectionObserver || !Element.prototype.animate) return;

  const reduced = matchMedia('(prefers-reduced-motion: reduce)');
  const running = new Set();
  const ease = 'cubic-bezier(.2,.74,.24,1)';
  function play(node, frames, duration, delay = 0) {
    if (reduced.matches || !node.isConnected || running.size >= 8) return;
    const motion = node.animate(frames, {duration, delay, easing: ease, fill: 'backwards'});
    running.add(motion);
    motion.onfinish = motion.oncancel = () => running.delete(motion);
  }
  reduced.addEventListener('change', () => {
    if (reduced.matches) running.forEach(motion => motion.cancel());
  });

  // Only animate visible elements. Off-screen cards never start out hidden.
  const targets = [
    '.hero-kicker', '.home-page .hero-copy h1', '.hero-description', '.hero-bottom',
    '.section-intro', '.merch-intro', '.contact-top', '.contact-main', '.contact-button',
    '.poster-card', '.merch-item-card', '.part-card', '.merch-detail-copy',
    '.merch-detail-visual', '.merch-products-heading', '.section-heading',
    '.tco-custom-card', '.tco-builder-card', '.tco-block-photo', '.tco-faq',
    '.tco-block-inner > :is(h2,h3,p,blockquote,.tco-table-scroll,.tco-builder-hero)'
  ].join(',');
  const observer = new IntersectionObserver(entries => {
    let order = 0;
    for (const {target, isIntersecting} of entries) {
      if (!isIntersecting) continue;
      observer.unobserve(target);
      const quick = target.hasAttribute('data-catalog-record') &&
        document.activeElement?.matches('input[type=search],input[type=text]');
      if (quick) continue;
      const delay = Math.min(order++, 4) * 30;
      play(target, [
        {opacity: quick ? .8 : .32, translate: quick ? '0 3px' : '0 16px', offset: 0}
      ], quick ? 165 : 300, delay);
    }
  });
  main.querySelectorAll(targets).forEach(node => observer.observe(node));

  // Filter and unit changes replace grid contents without a document navigation.
  function visit(node, add) {
    if (node.nodeType !== 1) return;
    const track = el => add ? observer.observe(el) : observer.unobserve(el);
    if (node.matches(targets)) track(node);
    node.querySelectorAll(targets).forEach(track);
  }
  const changes = new MutationObserver(records => {
    for (const record of records) {
      record.removedNodes.forEach(node => visit(node, false));
      record.addedNodes.forEach(node => visit(node, true));
    }
  });
  for (const grid of main.querySelectorAll('#model-grid,#merch-grid,#merch-product-grid,#tab-content')) {
    changes.observe(grid, {childList: true});
  }
  document.addEventListener('tco:unit', ({detail}) => {
    main.querySelectorAll('#hero .hero-copy, #hero-visual').forEach(node => {
      play(node, [{opacity:.55, translate: detail.direction * 18 + 'px 0', offset:0}], 340);
    });
  });
  main.addEventListener('load', e => {
    if (e.target.matches('#hero-car,#hero-car-rear')) {
      play(e.target, [{opacity:.6}, {opacity:1}], 260);
    }
  }, true);
  const total = document.querySelector('#estimate-total');
  if (total) new MutationObserver(() => {
    if (total.getClientRects().length) play(total, [{scale:'1.07'}, {scale:'1'}], 220);
  }).observe(total, {childList:true});
})();
