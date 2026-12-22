<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class OptimizeImages extends Command
{
    protected $signature = 'anujiva:optimize-images {--quality=82}';

    protected $description = 'Make small WebP copies of uploaded images and point the database at them (originals are kept)';

    public function handle(): int
    {
        $columns = [['products', 'image', 1000], ['product_images', 'path', 1000], ['categories', 'image', 300], ['banners', 'image', 1600], ['banners', 'mobile_image', 900]];
        $before = $after = $done = 0;

        foreach ($columns as [$table, $column, $max]) {
            foreach (DB::table($table)->whereNotNull($column)->get(['id', $column]) as $row) {
                $path = $row->$column;
                if (str_ends_with($path, '.webp') || ! is_file($source = public_path('uploads/'.$path))) {
                    continue;
                }
                // Width in the name: the same file can be needed at two sizes.
                $target = preg_replace('/\.\w+$/', '', $path)."-{$max}.webp";
                if (! is_file(public_path('uploads/'.$target)) && ! $this->convert($source, public_path('uploads/'.$target), $max)) {
                    $this->warn("Skipped $path");

                    continue;
                }
                DB::table($table)->where('id', $row->id)->update([$column => $target]);
                $before += filesize($source);
                $after += filesize(public_path('uploads/'.$target));
                $done++;
            }
        }

        $this->info(sprintf('%d images: %.1f MB -> %.1f MB', $done, $before / 1048576, $after / 1048576));

        return self::SUCCESS;
    }

    private function convert(string $source, string $target, int $max): bool
    {
        $image = @imagecreatefromstring((string) file_get_contents($source));
        if (! $image) {
            return false;
        }
        imagepalettetotruecolor($image);
        if (imagesx($image) > $max) {
            $image = imagescale($image, $max);
        }
        imagesavealpha($image, true);

        return imagewebp($image, $target, (int) $this->option('quality'));
    }
}
