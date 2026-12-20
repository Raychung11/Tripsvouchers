<?php
/**
 * Original line icons for the e-wallet style UI (24×24, stroke = currentColor).
 *
 * Usage (from any view or partial):
 *     require_once SLV_ROOT . '/app/Views/partials/ui_icons.php';
 *     echo ui_icon('gift');
 *
 * Every icon is drawn here by hand — no third-party icon set or brand marks.
 */
if (!function_exists('ui_icon')) {
    function ui_icon(string $name, string $class = ''): string
    {
        static $paths = [
            'home'     => '<path d="M3 10.5 12 3l9 7.5"/><path d="M5 9.5V20a1 1 0 0 0 1 1h12a1 1 0 0 0 1-1V9.5"/><path d="M9.5 15.5c1.4 1.2 3.6 1.2 5 0"/>',
            'ticket'   => '<path d="M3 8a2 2 0 0 0 2-2h14a2 2 0 0 0 2 2v2.2a2 2 0 0 0 0 3.6V16a2 2 0 0 0-2 2H5a2 2 0 0 0-2-2v-2.2a2 2 0 0 0 0-3.6Z"/><path d="M14 6.5v1.5M14 11v2M14 16v1.5"/>',
            'gift'     => '<rect x="3.5" y="9" width="17" height="4" rx="1"/><path d="M5 13v7a1 1 0 0 0 1 1h12a1 1 0 0 0 1-1v-7"/><path d="M12 9v12"/><path d="M12 9c-1.5-3.5-5.5-4-5.5-1.5C6.5 9 9.5 9 12 9Zm0 0c1.5-3.5 5.5-4 5.5-1.5C17.5 9 14.5 9 12 9Z"/>',
            'chat'     => '<path d="M20 12.5a7.5 7.5 0 0 1-10.9 6.7L4 20.5l1.4-4.4A7.5 7.5 0 1 1 20 12.5Z"/><path d="M12.5 9.2l.7 1.6 1.6.7-1.6.7-.7 1.6-.7-1.6-1.6-.7 1.6-.7Z"/>',
            'store'    => '<path d="M4 9.5 5.5 4h13L20 9.5"/><path d="M4 9.5a2.7 2.7 0 0 0 5.3 0 2.7 2.7 0 0 0 5.4 0 2.7 2.7 0 0 0 5.3 0"/><path d="M5 12v8h14v-8"/><path d="M10 20v-4.5h4V20"/>',
            'search'   => '<circle cx="11" cy="11" r="6.5"/><path d="m20 20-4.2-4.2"/>',
            'eye'      => '<path d="M2.5 12S6 5.5 12 5.5 21.5 12 21.5 12 18 18.5 12 18.5 2.5 12 2.5 12Z"/><circle cx="12" cy="12" r="2.8"/>',
            'chevron'  => '<path d="m9 5.5 6.5 6.5L9 18.5"/>',
            'chevdown' => '<path d="m6 9.5 6 6 6-6"/>',
            'arrow'    => '<path d="M4.5 12h15"/><path d="m13.5 6 6 6-6 6"/>',
            'pin'      => '<path d="M12 21s-6.5-5.6-6.5-11a6.5 6.5 0 0 1 13 0c0 5.4-6.5 11-6.5 11Z"/><circle cx="12" cy="10" r="2.3"/>',
            'scan'     => '<path d="M4 8.5V5.5a1.5 1.5 0 0 1 1.5-1.5h3M15.5 4h3A1.5 1.5 0 0 1 20 5.5v3M20 15.5v3a1.5 1.5 0 0 1-1.5 1.5h-3M8.5 20h-3A1.5 1.5 0 0 1 4 18.5v-3"/><path d="M4 12h16"/>',
            'user'     => '<circle cx="12" cy="12" r="9"/><circle cx="12" cy="10" r="3"/><path d="M6.5 18.2c1.3-2 3.2-3 5.5-3s4.2 1 5.5 3"/>',
            'menu'     => '<circle cx="6" cy="12" r="1.4"/><circle cx="12" cy="12" r="1.4"/><circle cx="18" cy="12" r="1.4"/>',
            'grid'     => '<rect x="4" y="4" width="6.5" height="6.5" rx="1.6"/><rect x="13.5" y="4" width="6.5" height="6.5" rx="1.6"/><rect x="4" y="13.5" width="6.5" height="6.5" rx="1.6"/><rect x="13.5" y="13.5" width="6.5" height="6.5" rx="1.6"/>',
            'chart'    => '<path d="M4 20h16"/><path d="M7 16.5v-5M12 16.5V7M17 16.5v-8"/>',
            'wallet'   => '<path d="M4 7.5A1.5 1.5 0 0 1 5.5 6h12A1.5 1.5 0 0 1 19 7.5V9"/><rect x="4" y="9" width="16" height="11" rx="2"/><path d="M15 14.5h2"/>',
            'list'     => '<rect x="5" y="3.5" width="14" height="17" rx="2"/><path d="M9 8.5h6M9 12h6M9 15.5h3.5"/>',
            'target'   => '<circle cx="12" cy="12" r="8.5"/><circle cx="12" cy="12" r="4.5"/><circle cx="12" cy="12" r="1"/>',
            'percent'  => '<path d="m18 6-12 12"/><circle cx="7.5" cy="7.5" r="2.3"/><circle cx="16.5" cy="16.5" r="2.3"/>',
            'cash'     => '<rect x="3" y="6.5" width="18" height="11" rx="2"/><circle cx="12" cy="12" r="2.6"/><path d="M6.5 10v4M17.5 10v4"/>',
            'tag'      => '<path d="M3.5 12.6V5a1.5 1.5 0 0 1 1.5-1.5h7.6l8 8a1.5 1.5 0 0 1 0 2.1l-7 7a1.5 1.5 0 0 1-2.1 0Z"/><circle cx="8" cy="8" r="1.5"/>',
            'star'     => '<path d="m12 3.5 2.6 5.3 5.9.9-4.3 4.1 1 5.8-5.2-2.7-5.2 2.7 1-5.8-4.3-4.1 5.9-.9Z"/>',
            'compass'  => '<circle cx="12" cy="12" r="8.5"/><path d="m15.5 8.5-2 5-5 2 2-5Z"/>',
            'party'    => '<path d="M4 20 8.5 8l7.5 7.5Z"/><path d="M13 4.5c.5 1.5-.5 2.5-.5 2.5M17 7l2-1M18.5 11c1-.5 2 0 2 0M15 3.5v1"/>',
            'help'     => '<circle cx="12" cy="12" r="9"/><path d="M9.6 9.5a2.5 2.5 0 0 1 4.8 1c0 1.7-2.4 2-2.4 3.5"/><circle cx="12" cy="17" r=".6"/>',
            'flame'    => '<path d="M12 21c3.6 0 6-2.4 6-5.7 0-3.8-3-5.6-3.6-9.3-2 1.2-3.2 3.3-3 5.3-1.2-.7-1.9-1.9-2-3.3C7.6 9.7 6 12 6 15.3 6 18.6 8.4 21 12 21Z"/>',
            'shield'   => '<path d="M12 3 5 6v5.5c0 4.3 3 8 7 9.5 4-1.5 7-5.2 7-9.5V6Z"/>',
            'globe'    => '<circle cx="12" cy="12" r="8.5"/><path d="M3.5 12h17M12 3.5c2.3 2.4 3.4 5.2 3.4 8.5s-1.1 6.1-3.4 8.5c-2.3-2.4-3.4-5.2-3.4-8.5S9.7 5.9 12 3.5Z"/>',
            'login'    => '<path d="M14 4h4a1.5 1.5 0 0 1 1.5 1.5v13A1.5 1.5 0 0 1 18 20h-4"/><path d="M4.5 12H14M10.5 8l4 4-4 4"/>',
            'plus'     => '<circle cx="12" cy="12" r="8.5"/><path d="M12 8v8M8 12h8"/>',
            'wave'     => '<path d="M3 15c1.8 0 1.8-1.5 3.6-1.5S8.4 15 10.2 15s1.8-1.5 3.6-1.5 1.8 1.5 3.6 1.5 1.8-1.5 3.6-1.5"/><path d="M3 19c1.8 0 1.8-1.5 3.6-1.5S8.4 19 10.2 19s1.8-1.5 3.6-1.5 1.8 1.5 3.6 1.5 1.8-1.5 3.6-1.5"/><circle cx="15.5" cy="7" r="3"/>',
            'logout'   => '<path d="M10 4H6a1.5 1.5 0 0 0-1.5 1.5v13A1.5 1.5 0 0 0 6 20h4"/><path d="M19.5 12H10M15.5 8l4 4-4 4"/>',
        ];
        $p = $paths[$name] ?? $paths['star'];
        $cls = 'ui-ico' . ($class !== '' ? ' ' . $class : '');
        return '<svg class="' . htmlspecialchars($cls, ENT_QUOTES) . '" viewBox="0 0 24 24" width="24" height="24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false">' . $p . '</svg>';
    }
}

if (!function_exists('ui_type_icon')) {
    /** Icon name for a campaign voucher_type. */
    function ui_type_icon(string $type): string
    {
        return [
            'cash'       => 'cash',
            'discount'   => 'percent',
            'free_gift'  => 'gift',
            'b1f1'       => 'tag',
            'experience' => 'star',
            'tourism'    => 'compass',
            'festival'   => 'party',
        ][$type] ?? 'ticket';
    }
}
