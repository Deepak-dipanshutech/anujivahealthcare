<?php

namespace App\Console\Commands;

use App\Models\Product;
use Illuminate\Console\Command;

class ComboPhotos extends Command
{
    protected $signature = 'anujiva:combo-photos {--force : Rebuild even when the combo already has a joint photo}';

    protected $description = 'Give every combo one joint photo of its products as main image, and each product photo in the gallery (originals are kept)';

    public function handle(): int
    {
        foreach (Product::where('is_combo', true)->with('comboItems')->get() as $combo) {
            $parts = $combo->comboItems->filter(fn ($p) => $p->image && is_file(public_path('uploads/'.$p->image)))->values();
            if ($parts->count() < 2) {
                $this->warn("{$combo->name}: needs at least two products with a photo, skipped.");

                continue;
            }
            if (str_starts_with((string) $combo->image, 'products/combo_') && ! $this->option('force')) {
                $this->line("{$combo->name}: already has a joint photo.");

                continue;
            }
            $name = 'products/combo_'.substr(md5($combo->slug.$parts->pluck('image')->implode('|')), 0, 16).'-1000.webp';
            if (! $this->joint($parts->pluck('image')->all(), public_path('uploads/'.$name))) {
                $this->error("{$combo->name}: could not read the photos.");

                continue;
            }
            $combo->update(['image' => $name]);
            // Gallery: the joint photo is the main image; then each product on its own.
            $combo->images()->delete();
            foreach ($parts as $i => $part) {
                $combo->images()->create(['path' => $part->image, 'sort_order' => $i]);
            }
            $this->info("{$combo->name}: $name");
        }

        return self::SUCCESS;
    }

    /** Puts the products side by side on one square, each cut to just the product so they come out big. */
    private function joint(array $paths, string $target): bool
    {
        $size = 1000;
        $tiles = [];
        foreach ($paths as $path) {
            $im = @imagecreatefromstring((string) file_get_contents(public_path('uploads/'.$path)));
            if (! $im) {
                return false;
            }
            if ((imagecolorat($im, 3, 3) >> 24) > 100) {
                $im = $this->flatten($im); // already a cut-out with a transparent background
            } elseif (! $this->onCream($im)) {
                $im = $this->cutout($im); // grey, white or dark studio background: lift the product onto the cream
            }
            $bg = imagecolorat($im, 3, 3);
            $box = $this->subject($im, $bg);
            $tiles[] = [$im, $box];
        }
        $canvas = imagecreatetruecolor($size, $size);
        $bg = $this->firstBackground($tiles);
        imagefill($canvas, 0, 0, $bg);
        $sumAspect = array_sum(array_map(fn ($t) => $t[1][2] / $t[1][3], $tiles));
        $height = min(840, (int) floor(($size - 60 - 24 * (count($tiles) - 1)) / $sumAspect));
        $totalWidth = (int) round($sumAspect * $height) + 24 * (count($tiles) - 1);
        $x = (int) round(($size - $totalWidth) / 2);
        foreach ($tiles as [$im, [$sx, $sy, $sw, $sh]]) {
            $w = (int) round($sw / $sh * $height);
            $tile = imagecreatetruecolor($w, $height);
            imagecopyresampled($tile, $im, 0, 0, $sx, $sy, $w, $height, $sw, $sh);
            $this->feather($tile, $w, $height, $bg);
            imagecopy($canvas, $tile, $x, (int) round(($size - $height) / 2), 0, 0, $w, $height);
            $x += $w + 24;
        }
        imagewebp($canvas, $target, 86);

        return is_file($target);
    }

    private const CREAM = 0xF9F4EC;

    /** Puts a photo with a transparent background onto the cream square. */
    private function flatten($im)
    {
        $out = imagecreatetruecolor(imagesx($im), imagesy($im));
        imagefill($out, 0, 0, self::CREAM);
        imagealphablending($out, true);
        imagecopy($out, $im, 0, 0, 0, 0, imagesx($im), imagesy($im));

        return $out;
    }

    /** True when the photo already sits on a flat cream background like the standard product photos. */
    private function onCream($im): bool
    {
        foreach ([[3, 3], [imagesx($im) - 4, 3], [3, imagesy($im) - 4], [imagesx($im) - 4, imagesy($im) - 4]] as [$x, $y]) {
            $c = imagecolorat($im, $x, $y);
            if (abs((($c >> 16) & 255) - 249) + abs((($c >> 8) & 255) - 244) + abs(($c & 255) - 236) > 30) {
                return false;
            }
        }

        return true;
    }

    /**
     * Copies the product onto a cream square. The background is found by flooding in from the
     * border while colours change only a little from pixel to pixel (so a studio gradient is followed
     * but the bottle edge stops it); everything the flood does not reach is the product.
     */
    private function cutout($im)
    {
        $w = imagesx($im);
        $h = imagesy($im);
        $px = [];
        for ($y = 0; $y < $h; $y++) {
            for ($x = 0; $x < $w; $x++) {
                $px[$y * $w + $x] = imagecolorat($im, $x, $y);
            }
        }
        $dist = fn (int $a, int $b) => abs((($a >> 16) & 255) - (($b >> 16) & 255)) + abs((($a >> 8) & 255) - (($b >> 8) & 255)) + abs(($a & 255) - ($b & 255));
        // A flat background (all four corners alike) is also recognised by closeness to its colour,
        // which swallows the faint blocks JPEG compression leaves beside the edge.
        $corners = [$px[0], $px[$w - 1], $px[($h - 1) * $w], $px[$h * $w - 1]];
        $flat = max(array_map(fn ($c) => $dist($corners[0], $c), $corners)) <= 20 ? $corners[0] : null;
        $seen = str_repeat("\0", $w * $h);
        $queue = [];
        for ($x = 0; $x < $w; $x++) {
            foreach ([$x, ($h - 1) * $w + $x] as $i) {
                $seen[$i] = "\1";
                $queue[] = $i;
            }
        }
        for ($y = 1; $y < $h - 1; $y++) {
            foreach ([$y * $w, $y * $w + $w - 1] as $i) {
                $seen[$i] = "\1";
                $queue[] = $i;
            }
        }
        for ($head = 0; $head < count($queue); $head++) {
            $i = $queue[$head];
            $x = $i % $w;
            $y = intdiv($i, $w);
            foreach ([[1, 0], [-1, 0], [0, 1], [0, -1]] as [$dx, $dy]) {
                $nx = $x + $dx;
                $ny = $y + $dy;
                if ($nx < 0 || $ny < 0 || $nx >= $w || $ny >= $h) {
                    continue;
                }
                $n = $ny * $w + $nx;
                if ($seen[$n] === "\0" && ($dist($px[$i], $px[$n]) <= 20 || ($flat !== null && $dist($flat, $px[$n]) <= 36))) {
                    $seen[$n] = "\1";
                    $queue[] = $n;
                }
            }
        }
        // Keep only the biggest piece that is not background (drops specks and compression noise),
        // then fill it between its left and right edge on every row, so a white label inside is kept.
        $label = array_fill(0, $w * $h, 0);
        $best = [];
        for ($start = 0; $start < $w * $h; $start++) {
            if ($seen[$start] === "\1" || $label[$start] !== 0) {
                continue;
            }
            $label[$start] = 1;
            $piece = [$start];
            for ($head = 0; $head < count($piece); $head++) {
                $i = $piece[$head];
                $x = $i % $w;
                foreach ([$x < $w - 1 ? $i + 1 : -1, $x > 0 ? $i - 1 : -1, $i + $w, $i - $w] as $n) {
                    if ($n >= 0 && $n < $w * $h && $seen[$n] === "\0" && $label[$n] === 0) {
                        $label[$n] = 1;
                        $piece[] = $n;
                    }
                }
            }
            if (count($piece) > count($best)) {
                $best = $piece;
            }
        }
        $left = array_fill(0, $h, $w);
        $right = array_fill(0, $h, -1);
        foreach ($best as $i) {
            $y = intdiv($i, $w);
            $x = $i % $w;
            $left[$y] = min($left[$y], $x);
            $right[$y] = max($right[$y], $x);
        }
        // Alpha: 255 on the product, 0 on the background, softened a little at the edge.
        $mask = imagecreatetruecolor($w, $h);
        for ($y = 0; $y < $h; $y++) {
            for ($x = 0; $x < $w; $x++) {
                imagesetpixel($mask, $x, $y, ($x >= $left[$y] && $x <= $right[$y] ? 255 : 0) * 65793);
            }
        }
        imagefilter($mask, IMG_FILTER_GAUSSIAN_BLUR);
        imagefilter($mask, IMG_FILTER_GAUSSIAN_BLUR);
        $out = imagecreatetruecolor($w, $h);
        imagefill($out, 0, 0, self::CREAM);
        for ($y = 0; $y < $h; $y++) {
            for ($x = 0; $x < $w; $x++) {
                $a = (imagecolorat($mask, $x, $y) & 255) / 255;
                if ($a <= 0.02) {
                    continue;
                }
                $c = $px[$y * $w + $x];
                $r = (int) (249 + ((($c >> 16) & 255) - 249) * $a);
                $g = (int) (244 + ((($c >> 8) & 255) - 244) * $a);
                $b = (int) (236 + (($c & 255) - 236) * $a);
                imagesetpixel($out, $x, $y, ($r << 16) | ($g << 8) | $b);
            }
        }

        return $out;
    }

    /** Fades the border of a tile into the background colour, so no square shows where two photos meet. */
    private function feather($tile, int $w, int $h, int $bg): void
    {
        $fade = 44;
        $b = [($bg >> 16) & 255, ($bg >> 8) & 255, $bg & 255];
        for ($y = 0; $y < $h; $y++) {
            $dy = min($y, $h - 1 - $y);
            for ($x = 0; $x < $w; $x++) {
                $d = min($dy, $x, $w - 1 - $x);
                if ($d >= $fade) {
                    $x = $w - $fade - 1; // the middle of the row is untouched: jump to the right-hand fade

                    continue;
                }
                $a = $d / $fade;
                $c = imagecolorat($tile, $x, $y);
                imagesetpixel($tile, $x, $y, imagecolorallocate($tile, (int) ($b[0] + (($c >> 16 & 255) - $b[0]) * $a), (int) ($b[1] + (($c >> 8 & 255) - $b[1]) * $a), (int) ($b[2] + (($c & 255) - $b[2]) * $a)));
            }
        }
    }

    private function firstBackground(array $tiles): int
    {
        return imagecolorat($tiles[0][0], 3, 3);
    }

    /** [x, y, width, height] of what is not background, plus a little room. */
    private function subject($im, int $bg): array
    {
        $w = imagesx($im);
        $h = imagesy($im);
        $br = [($bg >> 16) & 255, ($bg >> 8) & 255, $bg & 255];
        [$x0, $y0, $x1, $y1] = [$w, $h, 0, 0];
        for ($y = 0; $y < $h; $y += 4) {
            for ($x = 0; $x < $w; $x += 4) {
                $c = imagecolorat($im, $x, $y);
                if (abs((($c >> 16) & 255) - $br[0]) + abs((($c >> 8) & 255) - $br[1]) + abs(($c & 255) - $br[2]) > 60) {
                    [$x0, $y0, $x1, $y1] = [min($x0, $x), min($y0, $y), max($x1, $x), max($y1, $y)];
                }
            }
        }
        if ($x1 <= $x0 || $y1 <= $y0) {
            return [0, 0, $w, $h];
        }
        $pad = 40;
        [$x0, $y0, $x1, $y1] = [max(0, $x0 - $pad), max(0, $y0 - $pad), min($w, $x1 + $pad), min($h, $y1 + $pad)];

        return [$x0, $y0, $x1 - $x0, $y1 - $y0];
    }
}
