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
    const total = () => el('#estimate-total').textContent.replace(/\D/g,'');
    const checks = document.querySelectorAll('[data-part-id="rad-grille-emblem-set"] input');
    if (checks.length !== 2 || el('[data-part-id="rad-grille-emblem-set"] .part-add')) throw Error('components total ' + total());
    checks[0].click();
    checks[1].click();
    if (total() !== '108000') throw Error('emblem total ' + total());
    const bar = el('#estimate-toggle').getBoundingClientRect();
    const colors = el('#color-panel').getBoundingClientRect();
    if (!bar.width || bar.right > innerWidth || (bar.bottom > colors.top && bar.left < colors.right)) throw Error('bounds total ' + total() + ' ' + [bar.right, innerWidth, bar.bottom, colors.top, bar.left, colors.right]);
    el('#estimate-toggle').click();
    el('#estimate-lines [data-remove]').click();
    if (total() !== '28000' || checks[0].checked) throw Error('remove total ' + total());
    el('[data-tab="interior"]').click();
    el('[data-tab="all"]').click();
    if (total() !== '28000') throw Error('filter total ' + total());
    el('[data-part-id="gr-side-skirt"] .part-add').click();
    if (Number(total()) <= 28000) throw Error('variant total ' + total());
    el('#color-list [data-color]:not([aria-pressed="true"]):not(.active)').click();
    if (total() !== '28000') throw Error('color total ' + total());
    el('#estimate-lines [data-remove]').click();
    if (el('#part-estimate').hidden) document.body.dataset.estimateCheck='passed';
});
</script>
HTML;
$file = tempnam(sys_get_temp_dir(), 'estimate-');
rename($file, $file.'.html');
$file .= '.html';
try {
    file_put_contents($file, str_replace('</head>', $probe.'</head>', $html));
    foreach ([390, 1440] as $width) {
        $dom = shell_exec(escapeshellarg($chrome)." --headless --disable-gpu --window-size=$width,850 --virtual-time-budget=1500 --dump-dom ".escapeshellarg('file://'.$file.'?unit=agya'));
        if (preg_match('/data-probe-error="([^"]*)"/', (string)$dom, $failure)) echo 'Chrome error '.$failure[1].PHP_EOL;
        check(str_contains((string)$dom, 'data-estimate-check="passed"'), 'Part estimate at '.$width);
    }
} finally {
    unlink($file);
}
