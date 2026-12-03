<?php
/* SVG-эскизы студии: рисуются кодом, поэтому сайт не зависит от внешних картинок. */
function art_labels(): array
{
    return ['moth' => 'Мотылёк', 'snake' => 'Змея и кинжал', 'mushrooms' => 'Мухоморы', 'eye' => 'Взгляд', 'skull' => 'Череп',
        'swallow' => 'Ласточка', 'anchor' => 'Якорь', 'heart' => 'Сердце и лента', 'mandala' => 'Мандала', 'band' => 'Браслет',
        'branch' => 'Ветвь', 'lettering' => 'Леттеринг', 'moon' => 'Полумесяц', 'cream' => 'Крем', 'film' => 'Плёнка',
        'soap' => 'Мыло', 'cert' => 'Сертификат', 'sketch' => 'Эскиз'];
}
function art_inner(string $k): string
{
    $s = '';
    switch ($k) {
        case 'moth':
            $w = '<path d="M96 96 C74 66 44 52 28 62 C12 72 20 96 44 108 C60 116 82 112 96 104 Z"/>'
               . '<path d="M92 98 C74 78 52 66 38 70"/>'
               . '<circle cx="48" cy="86" r="9"/><circle cx="48" cy="86" r="3.4" fill="currentColor" stroke="none"/>'
               . '<path d="M94 110 C72 116 52 132 56 150 C60 164 82 158 92 138 C96 128 96 118 94 110 Z"/>'
               . '<path d="M90 118 C74 126 64 138 66 148"/>'
               . '<circle cx="60" cy="152" r="1.4" fill="currentColor" stroke="none"/><circle cx="70" cy="154" r="1.4" fill="currentColor" stroke="none"/><circle cx="80" cy="150" r="1.4" fill="currentColor" stroke="none"/>'
               . '<path d="M97 80 C90 66 82 60 72 56 M84 63 l-5 -1 M89 69 l-5 0 M93 75 l-5 1"/>';
            $s = '<circle cx="100" cy="106" r="86" stroke-dasharray="1 7" opacity=".55"/>'
               . "<g>$w</g><g transform=\"translate(200 0) scale(-1 1)\">$w</g>"
               . '<ellipse cx="100" cy="112" rx="5.5" ry="22"/><circle cx="100" cy="86" r="6.5"/>'
               . '<path d="M95 102 h10 M95 110 h10 M96 118 h8 M97 126 h6"/>';
            break;
        case 'snake':
            $s = '<circle cx="100" cy="26" r="6"/><path d="M94 32 h12 v20 h-12 Z M94 38 h12 M94 44 h12"/>'
               . '<path d="M64 56 h72"/><circle cx="62" cy="56" r="3.5"/><circle cx="138" cy="56" r="3.5"/>'
               . '<path d="M92 60 L108 60 L104 128 L100 160 L96 128 Z M100 66 V138"/>'
               . '<path d="M62 44 C120 40 138 66 104 80 C64 96 52 112 96 120 C142 128 140 150 96 154 C80 156 68 152 60 144" stroke-width="4.5"/>'
               . '<path d="M62 44 C54 38 46 38 40 44 C46 50 54 50 62 44 Z"/><circle cx="47" cy="43" r="1.5" fill="currentColor" stroke="none"/>'
               . '<path d="M40 44 L30 40 M40 44 L31 48"/>'
               . '<path d="M112 52 l3 4 M124 62 l3 3 M116 76 l4 2 M76 96 l4 2 M64 108 l4 1 M104 122 l4 1 M128 138 l3 3 M112 152 l3 3" stroke-width="1"/>';
            break;
        case 'mushrooms':
            $s = '<path d="M38 92 Q76 40 118 88 Q78 110 38 92 Z"/><path d="M70 100 C68 124 64 138 60 148 L84 148 C80 132 80 116 82 102"/>'
               . '<circle cx="62" cy="74" r="4" fill="currentColor" stroke="none" opacity=".85"/><circle cx="84" cy="66" r="3" fill="currentColor" stroke="none" opacity=".85"/><circle cx="98" cy="80" r="3.6" fill="currentColor" stroke="none" opacity=".85"/><circle cx="52" cy="86" r="2.2" fill="currentColor" stroke="none" opacity=".85"/>'
               . '<path d="M124 116 Q146 92 168 114 Q146 128 124 116 Z"/><path d="M142 122 L138 148 L154 148 L150 122"/>'
               . '<circle cx="140" cy="106" r="2.4" fill="currentColor" stroke="none" opacity=".85"/><circle cx="154" cy="110" r="1.8" fill="currentColor" stroke="none" opacity=".85"/>'
               . '<path d="M30 152 H170 M44 152 l-3 -8 M56 152 l2 -7 M96 152 l-2 -8 M112 152 l3 -7 M128 152 l-2 -6 M162 152 l2 -7"/>';
            for ($i = 0; $i < 7; $i++) { $x = 48 + $i * 10; $s .= "<path d=\"M78 98 L$x " . (94 + ($i % 2) * 3) . "\" stroke-width=\".8\" opacity=\".7\"/>"; }
            $s .= '<circle cx="128" cy="60" r="1.4" fill="currentColor" stroke="none"/><circle cx="146" cy="72" r="1.4" fill="currentColor" stroke="none"/><circle cx="40" cy="52" r="1.4" fill="currentColor" stroke="none"/>';
            break;
        case 'eye':
            $s = '<path d="M30 100 C60 64 140 64 170 100 C140 136 60 136 30 100 Z"/><path d="M40 84 C70 56 130 56 162 86"/>'
               . '<circle cx="100" cy="100" r="24"/><circle cx="100" cy="100" r="10" fill="currentColor" stroke="none"/><circle cx="92" cy="92" r="3.6"/>';
            for ($i = 0; $i < 24; $i++) {
                $a = deg2rad($i * 15);
                $s .= '<path d="M' . round(100 + 13 * cos($a), 1) . ' ' . round(100 + 13 * sin($a), 1) . ' L' . round(100 + 22 * cos($a), 1) . ' ' . round(100 + 22 * sin($a), 1) . '" stroke-width=".8" opacity=".8"/>';
            }
            for ($i = 1; $i < 9; $i++) {
                $a = deg2rad(180 + $i * 20);
                $x = 100 + 70 * cos($a); $y = 100 + 36 * sin($a);
                $s .= '<path d="M' . round($x, 1) . ' ' . round($y, 1) . ' L' . round($x + 10 * cos($a), 1) . ' ' . round($y + 10 * sin($a) - 3, 1) . '" stroke-width="1.1"/>';
            }
            for ($i = 0; $i < 9; $i++) { $x = 56 + $i * 11; $s .= "<path d=\"M$x 133 l3 7\" stroke-width=\".8\" opacity=\".65\"/>"; }
            break;
        case 'skull':
            $s = '<path d="M60 92 C60 52 140 52 140 92 C140 108 132 116 128 122 L128 138 L112 138 L112 148 L88 148 L88 138 L72 138 L72 122 C68 116 60 108 60 92 Z"/>'
               . '<circle cx="82" cy="96" r="10" fill="currentColor" stroke="none" opacity=".9"/><circle cx="118" cy="96" r="10" fill="currentColor" stroke="none" opacity=".9"/>'
               . '<path d="M100 108 L94 122 L106 122 Z" fill="currentColor" stroke="none" opacity=".9"/>'
               . '<path d="M92 138 V148 M100 138 V148 M108 138 V148 M96 56 L102 70 L94 80"/>';
            for ($i = 0; $i < 5; $i++) $s .= '<path d="M' . (66 + $i * 2) . ' ' . (112 + $i * 3) . ' l6 5" stroke-width=".8" opacity=".7"/>';
            for ($i = 0; $i < 5; $i++) $s .= '<path d="M' . (134 - $i * 2) . ' ' . (112 + $i * 3) . ' l-6 5" stroke-width=".8" opacity=".7"/>';
            $s .= '<circle cx="100" cy="44" r="1.4" fill="currentColor" stroke="none"/><circle cx="86" cy="48" r="1.2" fill="currentColor" stroke="none"/><circle cx="114" cy="48" r="1.2" fill="currentColor" stroke="none"/>';
            break;
        case 'swallow':
            $s = '<path d="M60 108 C80 84 120 80 138 92 C150 100 148 112 136 116 C110 126 84 124 60 108 Z"/>'
               . '<path d="M148 96 l12 4 l-11 3"/><circle cx="139" cy="95" r="1.6" fill="currentColor" stroke="none"/>'
               . '<path d="M84 96 C70 60 96 40 128 36 C112 56 108 74 104 92 M92 88 C84 66 100 52 116 46"/>'
               . '<path d="M64 110 L36 140 L58 128 L48 156 L74 122"/>'
               . '<path d="M92 118 C84 136 96 148 112 150 C104 138 104 128 106 118"/>';
            for ($i = 0; $i < 5; $i++) $s .= '<path d="M' . (104 + $i * 6) . ' ' . (104 + ($i % 2) * 4) . ' l4 3" stroke-width=".8" opacity=".7"/>';
            $s .= '<path d="M160 60 l2 5 5 2 -5 2 -2 5 -2 -5 -5 -2 5 -2 Z M40 76 l1.5 4 4 1.5 -4 1.5 -1.5 4 -1.5 -4 -4 -1.5 4 -1.5 Z" stroke-width="1"/>';
            break;
        case 'anchor':
            $s = '<circle cx="100" cy="34" r="10"/><path d="M100 44 V142"/><path d="M64 66 H136"/><circle cx="62" cy="66" r="4"/><circle cx="138" cy="66" r="4"/>'
               . '<path d="M100 142 C64 140 48 118 46 102 M100 142 C136 140 152 118 154 102"/>'
               . '<path d="M38 106 L46 88 L58 100 Z M162 106 L154 88 L142 100 Z"/>'
               . '<path d="M100 48 C132 58 68 82 100 94 C132 106 72 122 100 134" stroke-dasharray="4 3" stroke-width="1.2"/>'
               . '<path d="M56 96 L144 88 L148 108 L60 116 Z M56 96 l-8 8 8 12 M144 88 l10 6 -6 14"/>'
               . '<circle cx="100" cy="152" r="2" fill="currentColor" stroke="none"/>';
            break;
        case 'heart':
            $s = '<path d="M100 150 C60 118 40 92 52 70 C62 52 88 54 100 74 C112 54 138 52 148 70 C160 92 140 118 100 150 Z"/>';
            for ($i = 0; $i < 6; $i++) $s .= '<path d="M' . (56 + $i * 3) . ' ' . (76 + $i * 6) . ' l8 6" stroke-width=".8" opacity=".7"/>';
            $s .= '<path d="M40 96 L160 84 L164 106 L44 118 Z M40 96 l-10 8 10 14 M160 84 l12 6 -8 16"/>'
               . '<text x="102" y="106" text-anchor="middle" font-family="JetBrains Mono, Consolas, monospace" font-size="12" letter-spacing="4" fill="currentColor" stroke="none" transform="rotate(-6 100 100)">МАМА</text>'
               . '<path d="M100 158 l0 8 M97 170 a3 3 0 1 0 6 0 a3 3 0 1 0 -6 0" stroke-width="1.2"/>';
            break;
        case 'mandala':
            $s = '<circle cx="100" cy="100" r="2.6" fill="currentColor" stroke="none"/><circle cx="100" cy="100" r="10"/><circle cx="100" cy="100" r="20" stroke-dasharray="2 3"/><circle cx="100" cy="100" r="34"/><circle cx="100" cy="100" r="70" stroke-width="1"/>';
            for ($i = 0; $i < 12; $i++) {
                $s .= '<g transform="rotate(' . ($i * 30) . ' 100 100)"><path d="M100 58 C107 70 107 82 100 90 C93 82 93 70 100 58 Z"/></g>';
                $a = deg2rad($i * 30 + 15);
                $s .= '<circle cx="' . round(100 + 48 * cos($a), 1) . '" cy="' . round(100 + 48 * sin($a), 1) . '" r="2" fill="currentColor" stroke="none"/>';
            }
            for ($i = 0; $i < 36; $i++) {
                $a = deg2rad($i * 10);
                $s .= '<path d="M' . round(100 + 62 * cos($a), 1) . ' ' . round(100 + 62 * sin($a), 1) . ' L' . round(100 + 66 * cos($a), 1) . ' ' . round(100 + 66 * sin($a), 1) . '" stroke-width="1"/>';
            }
            break;
        case 'band':
            $s = '<path d="M20 68 H180 M20 71 H180 M20 131 H180 M20 134 H180"/>';
            for ($x = 20; $x < 180; $x += 20) {
                $s .= "<path d=\"M$x 128 L" . ($x + 10) . " 74 L" . ($x + 20) . " 128 Z\"/>"
                    . "<path d=\"M" . ($x + 10) . " 74 V128\" stroke-dasharray=\"2 3\" stroke-width=\".9\"/>"
                    . '<path d="M' . ($x + 10) . ' 95 L' . ($x + 16) . ' 101 L' . ($x + 10) . ' 107 L' . ($x + 4) . ' 101 Z" fill="currentColor" stroke="none" opacity=".18"/>';
            }
            for ($x = 25; $x < 180; $x += 10) $s .= '<circle cx="' . $x . '" cy="61" r="1.2" fill="currentColor" stroke="none"/><circle cx="' . $x . '" cy="141" r="1.2" fill="currentColor" stroke="none"/>';
            break;
        case 'branch':
            $s = '<path d="M56 164 C84 128 108 92 148 36" stroke-width="1.3"/>';
            foreach ([[66, 146, -42], [78, 128, 28], [90, 110, -36], [102, 92, 26], [114, 74, -32], [128, 56, 24], [140, 44, -22]] as $l) {
                $s .= '<g transform="translate(' . $l[0] . ' ' . $l[1] . ') rotate(' . $l[2] . ')"><path d="M0 0 Q10 -4.5 19 0 Q10 4.5 0 0 Z" stroke-width="1.1"/><path d="M2 0 H16" stroke-width=".7"/></g>';
            }
            $s .= '<circle cx="72" cy="138" r="3.2" stroke-width="1.1"/><circle cx="98" cy="100" r="3.2" stroke-width="1.1"/><circle cx="122" cy="64" r="3.2" stroke-width="1.1"/>';
            break;
        case 'lettering':
            $s = '<text x="100" y="102" text-anchor="middle" font-family="Prata, Georgia, serif" font-style="italic" font-size="34" fill="currentColor" stroke="none">Amor fati</text>'
               . '<path d="M42 118 C70 132 130 132 158 114 C166 109 168 103 164 100" stroke-width="1.2"/>'
               . '<path d="M56 62 l1.6 4 4 1.6 -4 1.6 -1.6 4 -1.6 -4 -4 -1.6 4 -1.6 Z M148 58 l1.3 3.4 3.4 1.3 -3.4 1.3 -1.3 3.4 -1.3 -3.4 -3.4 -1.3 3.4 -1.3 Z" stroke-width="1"/>'
               . '<circle cx="100" cy="140" r="1.4" fill="currentColor" stroke="none"/><circle cx="88" cy="138" r="1" fill="currentColor" stroke="none"/><circle cx="112" cy="138" r="1" fill="currentColor" stroke="none"/>';
            break;
        case 'moon':
            $s = '<path d="M120 40 A62 62 0 1 0 120 160 A50 50 0 1 1 120 40 Z"/>'
               . '<path d="M150 62 l2 5 5 2 -5 2 -2 5 -2 -5 -5 -2 5 -2 Z M162 108 l1.5 4 4 1.5 -4 1.5 -1.5 4 -1.5 -4 -4 -1.5 4 -1.5 Z M146 146 l1.3 3.4 3.4 1.3 -3.4 1.3 -1.3 3.4 -1.3 -3.4 -3.4 -1.3 3.4 -1.3 Z" stroke-width="1"/>'
               . '<circle cx="156" cy="86" r="1.4" fill="currentColor" stroke="none"/><circle cx="168" cy="132" r="1.4" fill="currentColor" stroke="none"/><circle cx="136" cy="46" r="1.2" fill="currentColor" stroke="none"/>';
            break;
        case 'cream':
            $s = '<rect x="70" y="60" width="60" height="90" rx="8"/><rect x="82" y="44" width="36" height="16" rx="3"/><path d="M88 44 v-6 h24 v6"/>'
               . '<path d="M70 140 h60 M76 145 h48" /><rect x="78" y="84" width="44" height="34" rx="2"/>'
               . '<path d="M100 92 v18 M91 101 h18" stroke-width="2"/><path d="M76 68 q10 4 20 0 q10 -4 20 0" stroke-width=".9" opacity=".7"/>';
            break;
        case 'film':
            $s = '<circle cx="86" cy="96" r="34"/><circle cx="86" cy="96" r="12"/><path d="M66 76 A28 28 0 0 1 96 70" stroke-width=".9" opacity=".7"/>'
               . '<path d="M118 104 C148 100 158 112 168 132 L150 140 C142 122 130 114 116 112"/>';
            for ($i = 0; $i < 5; $i++) $s .= '<circle cx="' . (126 + $i * 9) . '" cy="' . (110 + $i * 5.5) . '" r="1.3" fill="currentColor" stroke="none"/>';
            $s .= '<path d="M52 140 h68" stroke-dasharray="3 4" stroke-width="1"/>';
            break;
        case 'soap':
            $s = '<rect x="72" y="70" width="56" height="84" rx="10"/><path d="M92 70 V56 h16 v14"/><rect x="86" y="42" width="28" height="14" rx="3"/><path d="M114 46 h16 v6"/>'
               . '<circle cx="100" cy="112" r="18"/><circle cx="94" cy="108" r="2" fill="currentColor" stroke="none" opacity=".7"/><circle cx="104" cy="116" r="1.5" fill="currentColor" stroke="none" opacity=".7"/>'
               . '<circle cx="140" cy="86" r="4"/><circle cx="150" cy="70" r="2.6"/><circle cx="136" cy="58" r="1.8"/>';
            break;
        case 'cert':
            $s = '<rect x="44" y="64" width="112" height="72" rx="4"/><rect x="50" y="70" width="100" height="60" rx="2" stroke-width=".9"/>'
               . '<path d="M60 84 h56 M60 94 h40"/><text x="60" y="118" font-family="Prata, Georgia, serif" font-size="17" fill="currentColor" stroke="none">KONTUR</text>'
               . '<circle cx="134" cy="116" r="11"/><path d="M134 109 l2 4 4.4 .6 -3.2 3.1 .8 4.4 -4 -2.1 -4 2.1 .8 -4.4 -3.2 -3.1 4.4 -.6 Z" stroke-width=".9"/>'
               . '<path d="M129 126 l-4 12 6 -3 M139 126 l4 12 -6 -3"/>';
            break;
        case 'sketch':
            $s = '<rect x="52" y="48" width="90" height="108" rx="2"/><path d="M142 48 l-14 0 0 14" stroke-width=".9"/>'
               . '<g transform="translate(48 58) scale(.48)"><ellipse cx="100" cy="112" rx="5.5" ry="22"/><circle cx="100" cy="86" r="6.5"/>'
               . '<path d="M96 96 C74 66 44 52 28 62 C12 72 20 96 44 108 C60 116 82 112 96 104 Z"/><path d="M104 96 C126 66 156 52 172 62 C188 72 180 96 156 108 C140 116 118 112 104 104 Z"/>'
               . '<path d="M94 110 C72 116 52 132 56 150 C60 164 82 158 92 138 Z"/><path d="M106 110 C128 116 148 132 144 150 C140 164 118 158 108 138 Z"/></g>'
               . '<path d="M126 156 L164 118 l8 8 -38 38 -11 3 Z M160 122 l8 8" stroke-width="1.3"/>';
            break;
        default:
            $s = '<circle cx="100" cy="100" r="60"/><path d="M70 100 h60 M100 70 v60"/>';
    }
    return $s;
}
function art_svg(string $key, string $cls = 'art'): string
{
    $label = art_labels()[$key] ?? 'Эскиз';
    return '<svg class="' . e($cls) . '" viewBox="0 0 200 200" role="img" aria-label="' . e($label) . '" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round">' . art_inner($key) . '</svg>';
}
function icon(string $n, string $cls = 'ic'): string
{
    $p = [
        'arrow' => '<path d="M5 12h14M13 6l6 6-6 6"/>',
        'cart' => '<path d="M6 8h12l-1.2 12H7.2L6 8Z"/><path d="M9 10V7a3 3 0 0 1 6 0v3"/>',
        'user' => '<circle cx="12" cy="8" r="3.5"/><path d="M5 20c1.4-4 12.6-4 14 0"/>',
        'phone' => '<path d="M5 4h4l2 5-2.5 1.5a12 12 0 0 0 5 5L15 13l5 2v4a2 2 0 0 1-2 2A16 16 0 0 1 3 6a2 2 0 0 1 2-2Z"/>',
        'pin' => '<path d="M12 21s-7-6.2-7-11a7 7 0 0 1 14 0c0 4.8-7 11-7 11Z"/><circle cx="12" cy="10" r="2.6"/>',
        'clock' => '<circle cx="12" cy="12" r="8.5"/><path d="M12 7v5l3.5 2"/>',
        'mail' => '<rect x="3.5" y="5.5" width="17" height="13" rx="2"/><path d="m4 7 8 6 8-6"/>',
        'check' => '<path d="m5 13 4 4L19 7"/>',
        'x' => '<path d="M6 6l12 12M18 6 6 18"/>',
        'search' => '<circle cx="10.5" cy="10.5" r="6"/><path d="m15 15 5 5"/>',
        'download' => '<path d="M12 4v10M7 10l5 5 5-5M5 20h14"/>',
        'copy' => '<rect x="8" y="8" width="12" height="12" rx="2"/><path d="M16 8V6a2 2 0 0 0-2-2H6a2 2 0 0 0-2 2v8a2 2 0 0 0 2 2h2"/>',
        'trash' => '<path d="M5 7h14M9 7V5h6v2M8 7l1 13h6l1-13"/>',
        'edit' => '<path d="m4 20 1-4L16 5l3 3-11 11-4 1ZM14 7l3 3"/>',
        'shield' => '<path d="M12 3l8 3v6c0 5-3.5 8-8 9-4.5-1-8-4-8-9V6l8-3Z"/><path d="m8.5 12 2.5 2.5 4.5-4.5"/>',
        'db' => '<ellipse cx="12" cy="5.5" rx="7.5" ry="2.8"/><path d="M4.5 5.5v13c0 1.6 3.4 2.8 7.5 2.8s7.5-1.2 7.5-2.8v-13M4.5 12c0 1.6 3.4 2.8 7.5 2.8s7.5-1.2 7.5-2.8"/>',
        'chart' => '<path d="M4 20V4M4 20h16"/><path d="M8 16v-5M12 16V8M16 16v-3M20 16V6"/>',
        'plus' => '<path d="M12 5v14M5 12h14"/>',
        'minus' => '<path d="M5 12h14"/>',
        'eye' => '<path d="M2.5 12S6 5.5 12 5.5 21.5 12 21.5 12 18 18.5 12 18.5 2.5 12 2.5 12Z"/><circle cx="12" cy="12" r="3"/>',
        'up' => '<path d="M12 19V5M6 11l6-6 6 6"/>',
        'menu' => '<path d="M4 7h16M4 12h16M4 17h16"/>',
        'star' => '<path d="m12 4 1.8 4.6 4.7 1.4-3.6 3.2 1 4.8-3.9-2.6-3.9 2.6 1-4.8L5.5 10l4.7-1.4L12 4Z"/>',
        'logout' => '<path d="M14 4h5v16h-5M10 8l-4 4 4 4M6 12h10"/>',
    ][$n] ?? '<circle cx="12" cy="12" r="8"/>';
    return '<svg class="' . e($cls) . '" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">' . $p . '</svg>';
}