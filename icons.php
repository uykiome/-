<?php
function nova_icon(string $name,int $size=30):string {
 $paths=[
 'film'=>'<rect x="3" y="5" width="18" height="14" rx="2"/><path d="M7 5v14M17 5v14M3 10h4m-4 4h4m10-4h4m-4 4h4"/>',
 'mic'=>'<rect x="9" y="2" width="6" height="13" rx="3"/><path d="M5 10v2a7 7 0 0 0 14 0v-2M12 19v3m-4 0h8"/>',
 'music'=>'<path d="M9 18V5l12-3v13M9 9l12-3"/><ellipse cx="6" cy="18" rx="3" ry="2.5"/><ellipse cx="18" cy="15" rx="3" ry="2.5"/>',
 'museum'=>'<path d="M3 9h18L12 3 3 9zm1 12h16M6 11v7m6-7v7m6-7v7"/>',
 'theatre'=>'<path d="M2 4c4 2 8 2 12 0v7c0 4-3 7-6 8-3-1-6-4-6-8V4zm4 6h1m4 0h1M5 14c2 2 4 2 6 0m5-5c2 0 4 0 6-1v7c0 4-3 6-6 7-1 0-2-1-3-2"/>',
 'palette'=>'<path d="M12 3a9 9 0 1 0 0 18h2a2 2 0 0 0 1-4 1.5 1.5 0 0 1 1-3h2a3 3 0 0 0 3-3 9 9 0 0 0-9-8z"/><circle cx="7" cy="10" r=".8"/><circle cx="11" cy="7" r=".8"/><circle cx="16" cy="8" r=".8"/><circle cx="7" cy="15" r=".8"/>',
 'sport'=>'<circle cx="12" cy="12" r="9"/><path d="M12 7l5 4-2 6H9l-2-6 5-4zm0 0V3m5 8 4-1m-6 7 3 4m-9-4-3 4m1-10-4-1"/>',
 'sparkles'=>'<path d="m12 2 2.5 7.5L22 12l-7.5 2.5L12 22l-2.5-7.5L2 12l7.5-2.5L12 2zM20 2v4m-2-2h4"/>',
 'festival'=>'<path d="m3 3 2 19M5 5l17 1-5 5 5 5-16-1"/>',
 'kids'=>'<path d="M3 15a5 5 0 0 1 5-5h8a5 5 0 0 1 5 5v1H3zM6 10V6a2 2 0 0 1 4 0v4m4 0V6a2 2 0 0 1 4 0v4M5 16v3m14-3v3"/>',
 'calendar'=>'<rect x="3" y="5" width="18" height="16" rx="3"/><path d="M7 3v4m10-4v4M3 10h18m-13 4h1m3 0h1m3 0h1m-9 3h1m3 0h1"/>',
 'compass'=>'<circle cx="12" cy="12" r="9"/><path d="m15.5 8.5-2 5-5 2 2-5z"/>',
 'bell'=>'<path d="M18 8a6 6 0 0 0-12 0c0 6-2 7-2 8h16c0-1-2-2-2-8m-8 12a2 2 0 0 0 4 0"/>'
 ];return '<svg aria-hidden="true" width="'.$size.'" height="'.$size.'" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round">'.($paths[$name]??$paths['sparkles']).'</svg>';
}
