<?php
/**
 * A small inline SVG icon set.
 *
 * The public pages deliberately do not load an icon font — only a dozen
 * icons are actually used, and inlining them removes a stylesheet and a
 * font file from every page load.
 *
 * Icons are drawn on a 16×16 grid with a 1.5 stroke so they sit
 * consistently next to 15–16px text.
 */

declare(strict_types=1);

function icon(string $name, string $class = ''): string
{
    $paths = [
        // Navigation / direction
        'arrow-right'    => '<path d="M2.5 8h11M9 3.5 13.5 8 9 12.5"/>',
        'arrow-up-right' => '<path d="M4.5 11.5 11.5 4.5M5.5 4.5h6v6"/>',
        'arrow-down'     => '<path d="M8 2.5v11M3.5 9 8 13.5 12.5 9"/>',
        'arrow-left'     => '<path d="M13.5 8h-11M7 3.5 2.5 8 7 12.5"/>',
        'chevron-down'   => '<path d="M3.5 6 8 10.5 12.5 6"/>',
        'chevron-right'  => '<path d="M6 3.5 10.5 8 6 12.5"/>',
        'plus'           => '<path d="M8 3v10M3 8h10"/>',
        'close'          => '<path d="M4 4l8 8M12 4l-8 8"/>',
        'check'          => '<path d="M3 8.5 6.5 12 13 4.5"/>',
        'search'         => '<circle cx="7.2" cy="7.2" r="4.2"/><path d="M10.4 10.4 13.5 13.5"/>',

        // Disciplines
        'product'        => '<rect x="2" y="3" width="12" height="10" rx="1.6"/><path d="M2 6h12M5 9h4"/>',
        'code'          => '<path d="M6 4.5 2.5 8 6 11.5M10 4.5 13.5 8 10 11.5"/>',
        'chart'          => '<path d="M2.5 13.5h11M4.5 11V7M8 11V3.5M11.5 11V8.5"/>',
        'chip'           => '<rect x="4.5" y="4.5" width="7" height="7" rx="1"/><path d="M6.5 2v2.5M9.5 2v2.5M6.5 11.5V14M9.5 11.5V14M2 6.5h2.5M2 9.5h2.5M11.5 6.5H14M11.5 9.5H14"/>',
        'palette'        => '<path d="M8 14a6 6 0 1 1 6-6c0 1.4-1.1 2-2.2 2H10a1.4 1.4 0 0 0-1 2.4c.3.4.2 1.1-.4 1.4-.2.1-.4.2-.6.2Z"/><circle cx="5.6" cy="7" r=".9" fill="currentColor" stroke="none"/><circle cx="8" cy="5" r=".9" fill="currentColor" stroke="none"/><circle cx="10.6" cy="6.8" r=".9" fill="currentColor" stroke="none"/>',
        'flow'           => '<rect x="2" y="2.5" width="5" height="4" rx="1"/><rect x="9" y="9.5" width="5" height="4" rx="1"/><path d="M4.5 6.5v3a2 2 0 0 0 2 2H9"/>',
        'layers'         => '<path d="M8 2 14 5.2 8 8.4 2 5.2 8 2Z"/><path d="M2 8.6 8 11.8l6-3.2M2 11.4 8 14.6l6-3.2"/>',
        'grid'           => '<rect x="2" y="2" width="5" height="5" rx="1"/><rect x="9" y="2" width="5" height="5" rx="1"/><rect x="2" y="9" width="5" height="5" rx="1"/><rect x="9" y="9" width="5" height="5" rx="1"/>',
        'book'           => '<path d="M3 3.2h4.2A1.8 1.8 0 0 1 9 5v8a1.5 1.5 0 0 0-1.5-1.3H3Z"/><path d="M13 3.2H8.8A1.8 1.8 0 0 0 7 5v8a1.5 1.5 0 0 1 1.5-1.3H13Z"/>',
        'signal'        => '<path d="M4.2 11.8a5.4 5.4 0 0 1 0-7.6M11.8 4.2a5.4 5.4 0 0 1 0 7.6M6.3 9.7a2.4 2.4 0 0 1 0-3.4M9.7 6.3a2.4 2.4 0 0 1 0 3.4"/><circle cx="8" cy="8" r=".9" fill="currentColor" stroke="none"/>',
        'users'          => '<circle cx="6" cy="5.5" r="2.5"/><path d="M2 13.5c0-2.2 1.8-3.6 4-3.6s4 1.4 4 3.6"/><path d="M11 3.4a2.5 2.5 0 0 1 0 4.6M11.6 10.2c1.5.4 2.4 1.6 2.4 3.3"/>',

        // Contact
        'mail'           => '<rect x="2" y="3.5" width="12" height="9" rx="1.5"/><path d="m2.6 4.6 5.4 3.9 5.4-3.9"/>',
        'whatsapp'       => '<path d="M8 1.9a6.1 6.1 0 0 0-5.3 9.1L1.9 14.1l3.2-.8A6.1 6.1 0 1 0 8 1.9Z"/><path d="M5.9 5.2c.2-.3.5-.3.7 0l.6 1.2c.1.2 0 .5-.2.7l-.3.3c.4.9 1.1 1.6 2 2l.3-.3c.2-.2.5-.3.7-.2l1.2.6c.3.2.3.5 0 .7-.5.6-1.2.9-2 .6A5.6 5.6 0 0 1 5.3 7.2c-.3-.8 0-1.5.6-2Z" fill="currentColor" stroke="none"/>',
        'send'           => '<path d="M14 2 7 9M14 2l-4.5 12-2.5-5-5-2.5L14 2Z"/>',
        'phone'          => '<path d="M5.6 2.6 7 5.2 5.7 6.6a7.4 7.4 0 0 0 3.7 3.7l1.4-1.3 2.6 1.4v2a1 1 0 0 1-1.1 1A11.4 11.4 0 0 1 2.6 3.7a1 1 0 0 1 1-1.1Z"/>',
        'pin'            => '<path d="M8 14s5-4.2 5-7.6A5 5 0 0 0 3 6.4C3 9.8 8 14 8 14Z"/><circle cx="8" cy="6.4" r="1.8"/>',
        'clock'          => '<circle cx="8" cy="8" r="5.8"/><path d="M8 4.6V8l2.4 1.6"/>',

        // Social
        'linkedin'       => '<rect x="2" y="2" width="12" height="12" rx="2"/><path d="M5 6.8v4.4M5 4.9v.01M8 11.2V6.8M8 8.4c0-1 .7-1.6 1.6-1.6s1.5.6 1.5 1.7v2.3"/>',
        'x'              => '<path d="M3 3l10 10M13 3 3 13"/>',
        'instagram'      => '<rect x="2.4" y="2.4" width="11.2" height="11.2" rx="3.2"/><circle cx="8" cy="8" r="2.7"/><circle cx="11.2" cy="4.8" r=".7" fill="currentColor" stroke="none"/>',
        'github'         => '<path d="M6 13.4c-3 .9-3-1.5-4.2-1.8m8.4 3.2v-2.4a2 2 0 0 0-.6-1.6c1.9-.2 3.9-.9 3.9-4.2a3.3 3.3 0 0 0-.9-2.3 3 3 0 0 0-.1-2.3s-.7-.2-2.4.9a8.3 8.3 0 0 0-4.2 0C4.2 1.8 3.5 2 3.5 2a3 3 0 0 0-.1 2.3 3.3 3.3 0 0 0-.9 2.3c0 3.3 2 4 3.9 4.2a2 2 0 0 0-.6 1.5v2.5"/>',
        'link'           => '<path d="M6.6 9.4a2.6 2.6 0 0 0 3.9.3l1.9-1.9a2.6 2.6 0 0 0-3.7-3.7l-1.1 1.1"/><path d="M9.4 6.6a2.6 2.6 0 0 0-3.9-.3L3.6 8.2a2.6 2.6 0 0 0 3.7 3.7l1.1-1.1"/>',
    ];

    // Legacy Bootstrap-icon names stored in the services table map onto
    // the equivalent icon here, so admin data keeps working.
    $aliases = [
        'bi-window-stack' => 'product',
        'bi-code-slash'   => 'code',
        'bi-graph-up'     => 'chart',
        'bi-cpu'          => 'chip',
        'bi-palette'      => 'palette',
        'bi-diagram-3'    => 'flow',
        'bi-layers'       => 'layers',
        'bi-people'       => 'users',
    ];
    $key = $aliases[$name] ?? $name;
    $body = $paths[$key] ?? $paths['grid'];

    return '<svg class="' . esc($class) . '" viewBox="0 0 16 16" fill="none" stroke="currentColor" '
         . 'stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false">'
         . $body . '</svg>';
}
