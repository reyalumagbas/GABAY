<?php
/**
 * Shared inline-SVG icon set.
 * Include once per page, then call icon('name') inside an <svg>...</svg> tag,
 * or svg_icon('name', $size) to get a full <svg> element back.
 */

if (!function_exists('icon')) {
    function icon($name) {
        $icons = [
            'shield'      => '<path d="M12 3.5 19 6v6c0 4.5-3 7.5-7 8.5-4-1-7-4-7-8.5V6l7-2.5Z"/><path d="m9 12 2 2 4-4.5"/>',
            'search'      => '<circle cx="11" cy="11" r="7"/><path d="m20 20-3.5-3.5"/>',
            'plus'        => '<path d="M12 5v14M5 12h14"/>',
            'download'    => '<path d="M12 3v12"/><path d="m7 10 5 5 5-5"/><path d="M5 19h14"/>',
            'chevron-left'  => '<path d="M14 6l-6 6 6 6"/>',
            'chevron-right' => '<path d="M10 6l6 6-6 6"/>',
            'chevron-down'  => '<path d="M6 9l6 6 6-6"/>',
            'map-pin'     => '<path d="M12 21s-6.5-5.4-6.5-10.5A6.5 6.5 0 0 1 12 4a6.5 6.5 0 0 1 6.5 6.5C18.5 15.6 12 21 12 21Z"/><circle cx="12" cy="10.5" r="2"/>',
            'message'     => '<path d="M4 5h16v10H8l-4 4V5Z"/>',
            'check'       => '<path d="M5 13l4 4L19 7"/>',
            'x'           => '<path d="M6 6l12 12M18 6 6 18"/>',
            'minus'       => '<path d="M5 12h14"/>',
            'filter'      => '<path d="M4 5h16M7 12h10M10 19h4"/>',
        ];
        return $icons[$name] ?? '';
    }
}

if (!function_exists('svg_icon')) {
    function svg_icon($name, $size = 16, $stroke_width = 1.8, $class = '') {
        $cls = $class ? ' class="' . htmlspecialchars($class) . '"' : '';
        return '<svg' . $cls . ' width="' . $size . '" height="' . $size . '" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="' . $stroke_width . '" stroke-linecap="round" stroke-linejoin="round">' . icon($name) . '</svg>';
    }
}