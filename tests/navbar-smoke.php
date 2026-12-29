<?php
// Compare the actual Blade headers in isolation, preserving each page's CSS order.
$fixture = '<!doctype html><meta charset="utf-8">';
foreach (['/', '/detail.html?unit=agya', '/merchandise-detail.html'] as $url) {
    $html = $call($url)->getContent();
    preg_match_all('~<link[^>]+href="[^"]*/assets/css/[^"]+"[^>]*>~', $html, $styles);
    preg_match('~<body[^>]*>~', $html, $body);
    preg_match('~<header class="site-header".*?</header>~s', $html, $header);
    check(!empty($styles[0]) && isset($header[0]), 'navbar markup '.$url);
    $page = '<!doctype html>'.implode('', $styles[0]).$body[0].$header[0].'</body>';
    $page = preg_replace('~(src|href)="[^"]*/assets/~U', '$1="file://'.public_path('assets').'/', $page);
    foreach ([1440, 1101, 1024, 801, 800, 390, 320] as $width) {
        $fixture .= '<iframe width="'.$width.'" height="180" srcdoc="'.htmlspecialchars($page, ENT_QUOTES).'"></iframe>';
    }
}
$fixture .= <<<'HTML'
<script>
window.onload = () => {
    const baseline = new Map();
    for (const frame of document.querySelectorAll('iframe')) {
        const doc = frame.contentDocument, width = Number(frame.width);
        const rect = selector => doc.querySelector(selector).getBoundingClientRect();
        const fail = message => document.body.dataset.navError = width + ' ' + message;
        for (const solid of [false, true]) {
            doc.querySelector('header').classList.toggle('is-solid', solid);
            const pill = rect('#main-nav');
            const links = [...doc.querySelectorAll('.public-nav-item > a')];
            if (links.length !== 4) return fail('menu count');
            if (width > 800) {
                if (Math.abs(pill.x + pill.width / 2 - width / 2) > 1 ||
                    (width > 1100 && (pill.width !== 485 || pill.height !== 60))) return fail('pill geometry');
                if (rect('.logo-toyota').right >= pill.left || rect('.logo-kalla').left <= pill.right) return fail('logo collision');
                for (const link of links) {
                    const box = link.getBoundingClientRect();
                    if (box.left < pill.left || box.right > pill.right) return fail('overflow ' + link.textContent);
                }
            } else if (pill.width || !rect('#menu-button').width || rect('#menu-button').right > width) return fail('mobile menu');
            const geometry = ['header', '.logo-toyota', '.logo-kalla', '#main-nav', '#menu-button']
                .map(rect).concat(links.map(a => a.getBoundingClientRect()))
                .flatMap(r => [r.x, r.y, r.width, r.height]);
            if (!baseline.has(width)) baseline.set(width, geometry);
            const diff = geometry.findIndex((v,i) => Math.abs(v - baseline.get(width)[i]) > 0.5);
            if (diff >= 0) return fail('geometry ' + diff + ' ' + geometry[diff] + ' vs ' + baseline.get(width)[diff]);
        }
    }
    document.body.dataset.navCheck = 'passed';
};
</script>
HTML;
$tmp = tempnam(sys_get_temp_dir(), 'navbar-');
rename($tmp, $tmp.'.html');
try {
    file_put_contents($tmp.'.html', $fixture);
    $result = shell_exec(escapeshellarg($chrome).' --headless --disable-gpu --disable-dev-shm-usage --dump-dom '.escapeshellarg('file://'.$tmp.'.html'));
    if (preg_match('/data-nav-error="([^"]*)"/', (string)$result, $error)) echo 'Chrome error '.$error[1].PHP_EOL;
    check(str_contains((string)$result, 'data-nav-check="passed"'), 'navbar consistency on 3 pages at 7 widths');
} finally {
    unlink($tmp.'.html');
}
