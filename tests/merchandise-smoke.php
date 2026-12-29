<?php
// Exercise the real Blade view with the imported product and SKU records.
$html = $call('/merchandise-detail.html?category=polo')->getContent();
$html = preg_replace('~<link[^>]*fonts\.google[^>]*>|<base[^>]+>~', '', $html);
$html = preg_replace('~(src|href)="[^"]*/assets/~U', '$1="file://'.public_path('assets').'/', $html);
$probe = <<<'HTML'
<script>
window.addEventListener('error', e => document.documentElement.dataset.merchError = e.message);
window.addEventListener('load', () => {
    const el = s => document.querySelector(s);
    const count = () => document.querySelectorAll('.merch-item-card').length;
    const width = document.documentElement.clientWidth;
    const columns = getComputedStyle(el('#merch-product-grid')).gridTemplateColumns.split(' ').length;
    if (columns !== (width <= 760 ? 2 : width < 1000 ? 3 : 4)) throw Error('columns ' + columns);
    if (count() !== 6 || document.querySelectorAll('.merch-category-switcher a').length !== 9) throw Error('category');
    el('#filter-open').click();
    el('#color-options input').click();
    if (!count() || count() === 6) throw Error('color filter');
    el('#collection-filter button').click();
    queueMicrotask(() => {
        if (count() !== 6) throw Error('reset');
        const search = el('#merch-product-search');
        search.value = '10311TAG25';
        search.dispatchEvent(new Event('input'));
        if (count() !== 1) throw Error('SKU search');
        el('[data-product]').click();
        const view = el('#merch-view');
        if (!view.open || !view.textContent.includes('10311TAG25')) throw Error('product details');
        if (view.scrollWidth > view.clientWidth + 1) throw Error('dialog overflow');
        const reduced = matchMedia('(prefers-reduced-motion: reduce)').matches;
        if (location.search.includes('reduce=1') && !reduced) throw Error('reduced motion flag');
        if (getComputedStyle(view).animationName !== (reduced ? 'none' : 'panel-arrive')) throw Error('motion preference');
        view.close();
        document.body.dataset.merchCheck='passed';
    });
});
</script>
HTML;
$file = tempnam(sys_get_temp_dir(), 'collection-');
rename($file, $file.'.html');
$file .= '.html';
try {
    file_put_contents($file, str_replace('</head>', $probe.'</head>', $html));
    foreach ([390, 850, 1440, 1280] as $width) {
        $reduce = $width === 1280 ? ' --force-prefers-reduced-motion' : '';
        $dom = shell_exec(escapeshellarg($chrome)." --headless$reduce --disable-gpu --window-size=$width,850 --virtual-time-budget=1500 --dump-dom ".escapeshellarg('file://'.$file.'?category=polo'.($reduce ? '&reduce=1' : '')));
        if (preg_match('/data-merch-error="([^"]*)"/', (string)$dom, $failure)) echo 'Chrome error '.$failure[1].PHP_EOL;
        check(str_contains((string)$dom, 'data-merch-check="passed"'), 'Merchandise catalog at '.$width);
    }
} finally {
    unlink($file);
}
