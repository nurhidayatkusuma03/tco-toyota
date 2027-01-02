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
    $extra = '<div class="public-nav-item"><a class="nav-link" data-label="Ban Toyota" href="#ban">Ban Toyota</a></div>';
    $script = '<script>'.file_get_contents(public_path('assets/js/public-navbar.js')).'</script>';
    foreach ([1440, 1024, 801] as $w) {
        $expanded = str_replace('class="main-nav"', 'class="main-nav public-nav-expanded"', $page);
        $expanded = preg_replace('~</nav>~', $extra.'</nav>', $expanded, 1);
        $fixture .= '<iframe data-expanded width="'.$w.'" height="420" srcdoc="'.htmlspecialchars($expanded.$script, ENT_QUOTES).'"></iframe>';
    }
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
        if (frame.hasAttribute('data-expanded')) {
            const pill = rect('#main-nav');
            const more = doc.querySelector('.nav-more');
            if (!more || doc.querySelectorAll('#main-nav .public-nav-item').length !== 5) return fail('fifth item missing');
            if (pill.right >= rect('.logo-kalla').left || pill.left <= rect('.logo-toyota').right) return fail('expanded logo collision');
            for (const item of doc.querySelectorAll('#main-nav > :not([hidden])')) {
                const box=item.getBoundingClientRect();
                if(box.right>pill.right || box.left<pill.left || box.bottom>pill.bottom) return fail('expanded item outside pill');
            }
            if (width === 801) {
                if (more.hidden) return fail('missing overflow button');
                more.querySelector('button').click();
                if (!rect('#nav-overflow').height || !more.textContent.includes('Ban Toyota')) return fail('overflow inaccessible');
            }
            continue;
        }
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

 
// Verify the actual home contact section independently of the rest of the hero.
$html = $call('/')->getContent();
preg_match_all('~<link[^>]+href="[^"]*/assets/css/[^"]+"[^>]*>~', $html, $styles);
preg_match('~<section id="contact".*?</section>~s', $html, $contact);
check(isset($contact[0]) && str_contains($contact[0], 'class="contact-button-icon"'), 'contact section includes a vector action icon');
$expectedUrl = app(\App\Support\BuiltinPages::class)->get('home')['fields']['contact_url'];
$page = '<!doctype html><meta charset="utf-8">'.implode('', $styles[0]).'<body>'.$contact[0].'</body>';
$page = preg_replace('~(src|href)="[^"]*/assets/~U', '$1="file://'.public_path('assets').'/', $page);
$fixture = '<!doctype html><meta charset="utf-8"><body data-contact-url="'.htmlspecialchars($expectedUrl, ENT_QUOTES).'">';
foreach ([1440, 1024, 801, 760, 390, 320] as $width) {
    $fixture .= '<iframe width="'.$width.'" height="850" srcdoc="'.htmlspecialchars($page, ENT_QUOTES).'"></iframe>';
}
$fixture .= <<<'HTML'
<script>
window.addEventListener('load', () => {
    for (const frame of document.querySelectorAll('iframe')) {
        const doc = frame.contentDocument, width = Number(frame.width);
        const fail = msg => document.body.dataset.contactError = width + ' ' + msg;
        const rect = selector => doc.querySelector(selector).getBoundingClientRect();
        const box = rect('.contact-wrap'), copy = rect('.contact-copy'), action = rect('.contact-action');
        const button = rect('.contact-button'), icon = rect('.contact-button-icon'), label = rect('.contact-button-label');
        const link = doc.querySelector('.contact-button');
        if (link.getAttribute('href') !== document.body.dataset.contactUrl || link.target !== '_blank' ||
            !link.relList.contains('noopener') || !doc.querySelector('#contact-link-hint')) return fail('form link');
        if (box.left < 0 || box.right > width || doc.documentElement.scrollWidth > width) return fail('overflow');
        if (copy.right > box.right || action.right > box.right || button.right > action.right || button.left < action.left) return fail('layout');
        if (width <= 760 && (action.top < copy.bottom || action.width > box.width)) return fail('stacked layout');
        if (width > 760 && action.left < copy.right) return fail('desktop layout');
        if (button.height < 44 || icon.width < 36 || icon.left < label.right ||
            Math.abs(icon.y + icon.height/2 - button.y - button.height/2) > 1 ||
            !doc.querySelector('.contact-button-icon svg path')) return fail('button icon');
    }
    document.body.dataset.contactCheck = 'passed';
});
</script>
HTML;
$tmp = tempnam(sys_get_temp_dir(), 'contact-');
rename($tmp, $tmp.'.html');
try {
    file_put_contents($tmp.'.html', $fixture);
    $result = shell_exec(escapeshellarg($chrome).' --headless --disable-gpu --disable-dev-shm-usage --dump-dom '.escapeshellarg('file://'.$tmp.'.html'));
    if (preg_match('/data-contact-error="([^"]*)"/', (string)$result, $error)) echo 'Chrome error '.$error[1].PHP_EOL;
    check(str_contains((string)$result, 'data-contact-check="passed"'), 'contact responsive layout, button and configured URL at 6 widths');
} finally {
    unlink($tmp.'.html');
}
