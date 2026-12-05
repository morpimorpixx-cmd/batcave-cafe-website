<?php
// Night Watch artwork. Icons share one 24px grid.
function icon(string $name): string {
    $paths = [
        'dashboard' => 'M4 21V12l3-2v11M10.5 21V7l3-3v17M17 21v-8l3-2v10M2 21h20',
        'orders' => 'M4 9h13v8l-3 3H7l-3-3zM17 11h4v3l-2 2h-2M7 6l1-3 2 2h1l2-2 1 3',
        'reservations' => 'M4 7l2-2h12l2 2v13H4zM4 10h16M8 3v4M16 3v4M7 16l3-2 1 2 1-1 1 1 1-2 3 2',
        'messages' => 'M3 8l2-2h14l2 2v10H3zM3 8l9 7 9-7',
        'menu' => 'M5 3h12l2 2v16H5zM9 8h6M9 12h6M9 16h4',
        'events' => 'M3 9V6h18v3l-2 2v2l2 2v3H3v-3l2-2v-2zM15 6v3M15 11v2M15 15v3',
        'users' => 'M6 8l1-5 3 3h1l3-3 1 5-2 4H8zM3 21v-3l4-3h7l4 3v3M18 8l3 2v3',
        'cart' => 'M6 8h12l1 13H5zM9 10V6l2-3h2l2 3v4',
        'room' => 'M4 21V10l4-5 4-2 4 2 4 5v11M2 21h20M9 21v-6l3-3 3 3v6',
        'clock' => 'M8 3h8l5 5v8l-5 5H8l-5-5V8zM12 7v6l4 2',
        'payment' => 'M3 7l2-2h16v12l-2 2H3zM3 9h18M7 15h4',
        'signout' => 'M13 4H5v16h8M10 12h11M17 8l4 4-4 4',
    ];
    return '<svg class="icon" viewBox="0 0 24 24" aria-hidden="true"><path d="' . $paths[$name] . '"/></svg>';
}
function brand_lockup(): string {
    return '<svg class="mark" viewBox="0 0 200 120" aria-hidden="true"><path d="M100 40 L90 18 L87 41 L77 51 L50 20 L2 34 Q23 43 25 70 Q43 60 53 85 Q69 72 77 97 L88 83 L100 108 L112 83 L123 97 Q131 72 147 85 Q157 60 175 70 Q177 43 198 34 L150 20 L123 51 L113 41 L110 18 Z"/></svg>'
        . '<span class="word"><b>Bat Cave</b><small>Café · Malvar</small></span>';
}
