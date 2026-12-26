<?php

namespace Database\Seeders;

/**
 * Draws a football jersey as an SVG image for the demo data (no downloads,
 * no copyrighted photos). Replace with real product photos from the item form.
 *
 *   JerseyImage::svg(['body' => 'EF0107', 'trim' => 'FFFFFF', 'pattern' => 'sleeves', 'sleeves' => 'FFFFFF', 'neck' => 'v'])
 *
 * pattern: solid | stripes (needs "stripe") | sleeves (needs "sleeves")
 * neck:    v | crew | polo (retro collar)
 * shoulder stripes: 'shoulders' => true
 */
class JerseyImage
{
    private const SHIRT = 'M228 96 L168 116 L84 196 L136 262 L180 232 L180 498 Q300 516 420 498 L420 232 L464 262 L516 196 L432 116 L372 96 Q300 140 228 96 Z';

    private const LEFT_SLEEVE = 'M168 116 L84 196 L136 262 L180 232 L184 150 Z';

    private const RIGHT_SLEEVE = 'M432 116 L516 196 L464 262 L420 232 L416 150 Z';

    /** @param array{body: string, trim: string, pattern?: string, stripe?: string, sleeves?: string, neck?: string, shoulders?: bool} $kit */
    public static function svg(array $kit): string
    {
        $body = '#'.$kit['body'];
        $trim = '#'.$kit['trim'];
        $pattern = $kit['pattern'] ?? 'solid';
        $neck = $kit['neck'] ?? 'crew';

        $fill = '';
        if ($pattern === 'stripes') {
            $stripe = '#'.$kit['stripe'];
            for ($x = 196; $x < 420; $x += 64) {
                $fill .= "<rect x=\"$x\" y=\"80\" width=\"32\" height=\"460\" fill=\"$stripe\"/>";
            }
        }
        if ($pattern === 'sleeves') {
            $sleeves = '#'.$kit['sleeves'];
            $fill .= '<path d="'.self::LEFT_SLEEVE."\" fill=\"$sleeves\"/><path d=\"".self::RIGHT_SLEEVE."\" fill=\"$sleeves\"/>";
        }

        $shoulders = empty($kit['shoulders']) ? '' : collect([0, 12, 24])->map(fn ($o) => '<path d="M'.(238 - $o).' '.(104 + $o / 3).' L'.(100 - $o / 2).' '.(206 + $o).'" stroke="'.$trim.'" stroke-width="5"/>'
            .'<path d="M'.(362 + $o).' '.(104 + $o / 3).' L'.(500 + $o / 2).' '.(206 + $o).'" stroke="'.$trim.'" stroke-width="5"/>')->implode('');

        $collar = match ($neck) {
            'v' => "<path d=\"M228 96 L300 176 L372 96\" fill=\"none\" stroke=\"$trim\" stroke-width=\"14\" stroke-linejoin=\"round\"/>",
            'polo' => "<path d=\"M228 96 L262 168 L300 128 Z\" fill=\"$trim\"/><path d=\"M372 96 L338 168 L300 128 Z\" fill=\"$trim\"/>"
                ."<path d=\"M300 128 L300 200\" stroke=\"$trim\" stroke-width=\"6\"/><circle cx=\"300\" cy=\"160\" r=\"5\" fill=\"$body\" stroke=\"$trim\" stroke-width=\"2\"/><circle cx=\"300\" cy=\"184\" r=\"5\" fill=\"$body\" stroke=\"$trim\" stroke-width=\"2\"/>",
            default => "<path d=\"M228 96 Q300 150 372 96\" fill=\"none\" stroke=\"$trim\" stroke-width=\"16\"/>",
        };

        $shirt = self::SHIRT;

        return <<<SVG
<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 600 600" width="600" height="600">
  <defs>
    <linearGradient id="bg" x1="0" y1="0" x2="0" y2="1"><stop offset="0" stop-color="#f8fafc"/><stop offset="1" stop-color="#e2e8f0"/></linearGradient>
    <linearGradient id="shade" x1="0" y1="0" x2="1" y2="0">
      <stop offset="0" stop-color="#000" stop-opacity=".18"/><stop offset=".35" stop-color="#fff" stop-opacity=".12"/>
      <stop offset=".65" stop-color="#fff" stop-opacity="0"/><stop offset="1" stop-color="#000" stop-opacity=".2"/>
    </linearGradient>
    <clipPath id="shirt"><path d="$shirt"/></clipPath>
  </defs>
  <rect width="600" height="600" fill="url(#bg)"/>
  <ellipse cx="300" cy="530" rx="170" ry="16" fill="#0f172a" opacity=".12"/>
  <g clip-path="url(#shirt)">
    <rect x="0" y="0" width="600" height="600" fill="$body"/>
    $fill
    $shoulders
    <path d="M84 196 L136 262" stroke="$trim" stroke-width="22"/>
    <path d="M516 196 L464 262" stroke="$trim" stroke-width="22"/>
    <path d="M180 494 Q300 512 420 494" fill="none" stroke="$trim" stroke-width="10"/>
    <path d="M184 150 L180 232 M416 150 L420 232" stroke="#000" stroke-opacity=".15" stroke-width="3"/>
    <rect x="0" y="0" width="600" height="600" fill="url(#shade)"/>
  </g>
  $collar
  <path d="M352 196 h36 v20 q0 22 -18 30 q-18 -8 -18 -30 Z" fill="$trim" stroke="#000" stroke-opacity=".2" stroke-width="2"/>
  <path d="$shirt" fill="none" stroke="#0f172a" stroke-opacity=".35" stroke-width="3" stroke-linejoin="round"/>
</svg>
SVG;
    }
}
