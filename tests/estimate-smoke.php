<?php
// Run the detail view against the imported Agya data without a web server.
$html = $call('/detail.html?unit=agya')->getContent();
$html = preg_replace('~<link[^>]*fonts\.google[^>]*>~', '', $html);
$html = preg_replace('~(src|href)="[^"]*/assets/~U', '$1="file://'.public_path('assets').'/', $html);
$unitJson = $call('/catalog/units/agya')->getContent();
$mock = '<script>window.fetch=async()=>new Response('.json_encode($unitJson, JSON_HEX_TAG).');</script>';
$probe = <<<'HTML'
<script>
window.addEventListener('load', () => {
    const el = s => document.querySelector(s);
    const total = () => el('#estimate-total').textContent.replace(/\D/g,'');
    const checks = document.querySelectorAll('[data-part-id="rad-grille-emblem-set"] input');
    if (checks.length !== 2 || el('[data-part-id="rad-grille-emblem-set"] .part-add')) return;
    checks[0].click();
    checks[1].click();
    if (total() !== '108000') return;
    const bar = el('#estimate-toggle').getBoundingClientRect();
    const colors = el('#color-panel').getBoundingClientRect();
    if (!bar.width || bar.right > innerWidth || (bar.bottom > colors.top && bar.left < colors.right)) return;
    el('#estimate-toggle').click();
    el('#estimate-lines [data-remove]').click();
    if (total() !== '28000' || checks[0].checked) return;
    el('[data-tab="interior"]').click();
    el('[data-tab="all"]').click();
    if (total() !== '28000') return;
    el('[data-part-id="gr-side-skirt"] .part-add').click();
    if (Number(total()) <= 28000) return;
    el('#color-list [data-color]:not([aria-pressed="true"]):not(.active)').click();
    if (total() !== '28000') return;
    el('#estimate-lines [data-remove]').click();
    if (el('#part-estimate').hidden) document.body.dataset.estimateCheck='passed';
});
</script>
HTML;
$file = tempnam(sys_get_temp_dir(), 'estimate-');
rename($file, $file.'.html');
$file .= '.html';
try {
    file_put_contents($file, str_replace('</head>', $mock.$probe.'</head>', $html));
    foreach ([390, 1440] as $width) {
        $dom = shell_exec(escapeshellarg($chrome)." --headless --disable-gpu --window-size=$width,850 --virtual-time-budget=1500 --dump-dom ".escapeshellarg('file://'.$file.'?unit=agya'));
        check(str_contains((string)$dom, 'data-estimate-check="passed"'), 'Part estimate at '.$width);
    }
} finally {
    unlink($file);
}
