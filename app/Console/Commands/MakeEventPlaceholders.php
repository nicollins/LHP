<?php

namespace App\Console\Commands;

use App\Support\Images\CategoryEventImageResolver;
use Illuminate\Console\Command;
use Illuminate\Support\Str;

/**
 * Generates the locally-served SVG placeholder artwork referenced by
 * {@see CategoryEventImageResolver}. SVG keeps the assets crisp at any size and
 * tiny on disk, with zero external dependencies or network calls.
 */
class MakeEventPlaceholders extends Command
{
    protected $signature = 'events:make-placeholders {--force : Overwrite existing files}';

    protected $description = 'Generate local SVG placeholder images for each event category';

    /**
     * Two-stop gradient palettes per category, keyed by category name.
     *
     * @var array<string, array{0: string, 1: string, 2: string}>
     */
    private const PALETTES = [
        'concert' => ['#6d28d9', '#db2777', '#f59e0b'],
        'conference' => ['#0f172a', '#1d4ed8', '#38bdf8'],
        'meetup' => ['#047857', '#10b981', '#a3e635'],
        'workshop' => ['#9a3412', '#ea580c', '#fbbf24'],
        'festival' => ['#be123c', '#f43f5e', '#fb923c'],
        'sports' => ['#1e3a8a', '#2563eb', '#22d3ee'],
        'networking' => ['#312e81', '#6366f1', '#c084fc'],
        'exhibition' => ['#134e4a', '#0d9488', '#5eead4'],
        'event' => ['#334155', '#64748b', '#cbd5e1'],
    ];

    public function handle(): int
    {
        $directory = public_path('images/events');

        if (! is_dir($directory)) {
            mkdir($directory, 0o755, true);
        }

        $written = 0;

        foreach (self::PALETTES as $category => $palette) {
            for ($variant = 1; $variant <= CategoryEventImageResolver::VARIANTS; $variant++) {
                $path = "{$directory}/{$category}-{$variant}.svg";

                if (file_exists($path) && ! $this->option('force')) {
                    continue;
                }

                file_put_contents($path, $this->svg($category, $variant, $palette));
                $written++;
            }
        }

        $this->info("Generated {$written} placeholder image(s) in public/images/events.");

        return self::SUCCESS;
    }

    /**
     * @param  array{0: string, 1: string, 2: string}  $palette
     */
    private function svg(string $category, int $variant, array $palette): string
    {
        // Rotate the gradient and accent colour per variant for visual variety.
        $angle = [25, 135, 245][$variant - 1] ?? 45;
        $from = $palette[($variant - 1) % 3];
        $to = $palette[$variant % 3];
        $accent = $palette[($variant + 1) % 3];
        $label = Str::headline($category);
        $gradientId = "g-{$category}-{$variant}";

        $rad = deg2rad($angle);
        $x2 = round(50 + 50 * cos($rad), 2);
        $y2 = round(50 + 50 * sin($rad), 2);

        return <<<SVG
        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 1200 800" width="1200" height="800" role="img" aria-label="{$label} placeholder">
          <defs>
            <linearGradient id="{$gradientId}" x1="0%" y1="0%" x2="{$x2}%" y2="{$y2}%">
              <stop offset="0%" stop-color="{$from}"/>
              <stop offset="100%" stop-color="{$to}"/>
            </linearGradient>
          </defs>
          <rect width="1200" height="800" fill="url(#{$gradientId})"/>
          <g fill="{$accent}" fill-opacity="0.18">
            <circle cx="980" cy="170" r="260"/>
            <circle cx="180" cy="660" r="200"/>
          </g>
          <g fill="#ffffff" fill-opacity="0.10">
            <circle cx="320" cy="220" r="90"/>
            <circle cx="860" cy="600" r="130"/>
          </g>
          <text x="64" y="700" font-family="'Instrument Sans', system-ui, sans-serif" font-size="84" font-weight="600" fill="#ffffff" fill-opacity="0.96">{$label}</text>
          <text x="66" y="744" font-family="'Instrument Sans', system-ui, sans-serif" font-size="30" font-weight="500" fill="#ffffff" fill-opacity="0.7">Event Visuals</text>
        </svg>
        SVG;
    }
}
