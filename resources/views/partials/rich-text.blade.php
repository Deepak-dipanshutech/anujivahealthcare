{{-- Plain product text (ingredients, benefits, how to use) laid out for reading: sub-headings in bold, bullet and numbered lines hang-indented. $text is escaped line by line. --}}
@php
    $heading = '/^(contraindications|when \/ how to take|also contains:?|each [\d.]+ ?(ml|g) contains:?|\(each [\d.]+ ?g contains\)|each serving contains|nutritional information.*|storage instructions)$/i';
    $out = [];
    $gap = false;
    $prev = null;
    foreach (preg_split('/\R/', trim(strip_tags((string) $text))) as $line) {
        $line = trim($line);
        if ($line === '') { $gap = true; continue; }
        $kind = preg_match($heading, $line) ? 'h' : (preg_match('/^(•|\d+\.)\s/u', $line) ? 'li' : 'p');
        if ($gap && $prev !== null && $prev !== 'h' && ! ($prev === 'li' && $kind === 'li')) { $out[] = '<span class="rich-gap"></span>'; }
        $gap = false;
        $prev = $kind;
        $safe = e($line);
        $out[] = match ($kind) {
            'h' => '<strong class="rich-h">'.$safe.'</strong>',
            'li' => preg_match('/^(•|\d+\.)\s+(.*)$/u', $line, $m) ? '<span class="rich-li"><i>'.e($m[1]).'</i><span>'.e($m[2]).'</span></span>' : '<span class="rich-p">'.$safe.'</span>',
            default => '<span class="rich-p">'.$safe.'</span>',
        };
    }
@endphp
<div class="rich rich-text">{!! implode('', $out) !!}</div>
