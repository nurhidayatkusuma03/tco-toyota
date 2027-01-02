<?php
// Run the detail view against the imported Agya data without a web server.
$html = $call('/detail.html?unit=agya')->getContent();
$html = preg_replace('~<link[^>]*fonts\.google[^>]*>~', '', $html);
$html = preg_replace('~(src|href)="[^"]*/assets/~U', '$1="file://'.public_path('assets').'/', $html);
$unitJson = $call('/catalog/units/agya')->getContent();
$html = preg_replace('~<base[^>]+>~', '', $html);
$mock = '<script>window.TCO_LAYOUT_PREVIEW=true; window.TCO_UNIT_DATA={agya:'.json_encode(json_decode($unitJson), JSON_HEX_TAG).'};</script>';
$html = preg_replace_callback('~<script src="[^"]*/js/detail\.js[^"]*"></script>~', fn ($m) => $mock.$m[0], $html);
$probe = <<<'HTML'
<script>
window.addEventListener('error', e => document.documentElement.dataset.probeError = e.message + ' line ' + e.lineno);
window.addEventListener('load', () => {
    const el = s => document.querySelector(s);
    const expect = (ok, message) => { if (!ok) throw Error(message); };
    expect(document.querySelectorAll('.part-card .part-media img[src]').length >= 3, 'first card images requested immediately');
    expect([...document.querySelectorAll('.part-card')].every(card => !/(?:Sumber TCO|Referensi TCO)/i.test(card.textContent)), 'TCO source and reference labels hidden on every part card');
    const total = () => el('#estimate-total').textContent.replace(/\D/g,'');
    const emblem = '[data-part-id="rad-grille-emblem-set"]';
    const checks = () => [...document.querySelectorAll(emblem + ' input')];
    const add = () => el(emblem + ' .part-add');
    const rows = () => document.querySelectorAll('#estimate-lines [data-remove]');
    const expanded = () => !el('#estimate-list').hidden;
    const pressed = () => add().getAttribute('aria-pressed') === 'true';
    const assertBounds = () => {
        const price = el('#part-estimate').getBoundingClientRect();
        const colors = el('#color-panel').getBoundingClientRect();
        const overlap = price.right > colors.left && price.left < colors.right &&
                        price.bottom > colors.top && price.top < colors.bottom;
        expect(price.width > 0 && price.left >= 0 && price.right <= innerWidth && price.top >= 0 &&
               colors.width > 0 && colors.left >= 0 && colors.right <= innerWidth && !overlap,
               'price/color panel bounds ' + JSON.stringify({price, colors, width: innerWidth}));
    };

    expect(checks().length === 2 && add() && !add().disabled, 'missing component controls');
    add().click();
    expect(total() === '108000' && checks().every(c => c.checked) && pressed() && rows().length === 2,
           'group selection total ' + total());
    expect(expanded() && el('#estimate-toggle').getAttribute('aria-expanded') === 'true', 'list should open on first selection');
    assertBounds();
    el('#estimate-toggle').click();
    expect(!expanded() && total() === '108000', 'collapsed total ' + total());
    assertBounds();
    el('#estimate-toggle').click();
    expect(expanded(), 'reopen list');
    rows()[0].click();
    expect(total() === '28000' && !checks()[0].checked && checks()[1].checked && !pressed(), 'remove total ' + total());
    add().click();
    expect(total() === '108000' && rows().length === 2 && pressed(), 'restore partial selection ' + total());
    add().click();
    expect(el('#part-estimate').hidden && checks().every(c => !c.checked) && !pressed(), 'deselect whole card');
    checks()[1].click();
    expect(expanded() && total() === '28000', 'individual selection ' + total());
    el('[data-tab="interior"]').click();
    el('[data-tab="all"]').click();
    expect(total() === '28000' && checks()[1].checked && !checks()[0].checked, 'filter total ' + total());

    el('[data-part-id="gr-side-skirt"] .part-add').click();
    expect(Number(total()) > 28000, 'variant total ' + total());
    el('#color-list [data-color]:not([aria-pressed="true"]):not(.active)').click();
    expect(total() === '28000' && checks()[1].checked, 'color total ' + total());

    // The palette must stay fixed while browsing parts, even with the price panel open.
    const before = el('#color-panel').getBoundingClientRect();
    window.scrollTo({top: document.body.scrollHeight, behavior: 'instant'});
    expect(window.scrollY > 0, 'page did not scroll');
    const after = el('#color-panel').getBoundingClientRect();
    expect(getComputedStyle(el('#color-panel')).position === 'fixed' &&
           Math.abs(before.top - after.top) < 1, 'color palette moved on scroll');
    assertBounds();

    add().click();
    expect(total() === '108000' && rows().length === 2, 'group restore before clear ' + total());
    el('#estimate-clear').click();
    expect(el('#part-estimate').hidden && total() === '0' && rows().length === 0 &&
           checks().every(c => !c.checked) && !pressed(), 'clear all total ' + total());
    add().click();
    expect(expanded() && total() === '108000', 'reselect after clear ' + total());
    el('#estimate-clear').click();
    expect(el('#part-estimate').hidden && total() === '0', 'clear repeated selection');
    // Hold each decode until explicitly released, including a stale response.
    const pending = [];
    HTMLImageElement.prototype.decode = function () {
        Object.defineProperty(this, 'naturalWidth', {value: 200});
        return new Promise(resolve => pending.push(resolve));
    };
    const buttons = [...document.querySelectorAll('#color-list [data-color]')];
    const choices = buttons.filter(b => b.getAttribute('aria-pressed') !== 'true');
    const unit = window.TCO_UNIT_DATA.agya;
    unit.heroComposite = true;
    unit.colors.forEach((c,i) => c.front = 'data:image/svg+xml,' + encodeURIComponent('<svg xmlns="http://www.w3.org/2000/svg" width="200" height="100"><title>'+i+'</title></svg>'));
    const tick = () => new Promise(resolve => setTimeout(resolve, 0));
    (async () => {
        choices[0].click();
        pending.shift()();
        await tick();
        const first = el('#hero-car');
        choices[1].click();
        choices[2].click();
        expect(!first.hidden && first === el('#hero-car') && first.hasAttribute('src'), 'photo removed before decode');
        pending.pop()();
        await tick();
        const last = el('#hero-car');
        expect(last.src === unit.colors.find(c => c.key === choices[2].dataset.color).front, 'latest color');
        expect(choices[2].isConnected && choices[2].getAttribute('aria-pressed') === 'true', 'palette replaced');
        pending.shift()();
        await tick();
        expect(last === el('#hero-car') && !last.hidden, 'stale photo replaced active color');
        document.body.dataset.estimateCheck='passed';
    })().catch(error => document.documentElement.dataset.probeError = error.message);
});
</script>
HTML;
$file = tempnam(sys_get_temp_dir(), 'estimate-');
rename($file, $file.'.html');
$file .= '.html';
try {
    file_put_contents($file, str_replace('</head>', $probe.'</head>', $html));
    foreach ([390, 1024, 1240, 1440] as $width) {
        $dom = shell_exec(escapeshellarg($chrome)." --headless --disable-gpu --window-size=$width,850 --virtual-time-budget=1500 --dump-dom ".escapeshellarg('file://'.$file.'?unit=agya'));
        if (preg_match('/data-probe-error="([^"]*)"/', (string)$dom, $failure)) echo 'Chrome error '.$failure[1].PHP_EOL;
        check(str_contains((string)$dom, 'data-estimate-check="passed"'), 'Part estimate at '.$width);
    }
} finally {
    unlink($file);
}
