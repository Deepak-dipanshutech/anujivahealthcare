<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;

class ImportLegacy extends Command
{
    protected $signature = 'anujiva:import {--source= : Folder of the old PHP site}';

    protected $description = 'Copy data and uploads from the old site database into this app (runs once, on empty tables)';

    public function handle(): int
    {
        if (DB::table('products')->exists()) {
            $this->error('Products already exist. Run `php artisan migrate:fresh` first if you really want to re-import.');

            return self::FAILURE;
        }

        $source = rtrim($this->option('source') ?: env('LEGACY_PATH', ''), '/\\');
        if (! is_dir($source.'/uploads')) {
            $this->error('Old site folder not found. Pass --source=PATH');

            return self::FAILURE;
        }

        File::copyDirectory($source.'/uploads', public_path('uploads'));

        DB::transaction(fn () => $this->import($source));

        foreach (['users', 'categories', 'products', 'product_images', 'product_faqs', 'banners', 'videos', 'orders', 'order_items', 'pages'] as $t) {
            $this->line(sprintf('%-16s %d', $t, DB::table($t)->count()));
        }

        return self::SUCCESS;
    }

    private function old(string $table)
    {
        return DB::connection('legacy')->table($table)->orderBy('id')->get();
    }

    private function path(?string $value, string $folder): ?string
    {
        if (! $value) {
            return null;
        }
        $value = preg_replace('#^/?uploads/#', '', $value);

        return str_contains($value, '/') ? $value : $folder.'/'.$value;
    }

    private function import(string $source): void
    {
        foreach ($this->old('users') as $u) {
            // Inserted raw so existing password hashes keep working.
            DB::table('users')->insert([
                'id' => $u->id, 'name' => $u->full_name, 'email' => $u->email, 'password' => $u->password,
                'phone' => $u->phone, 'role' => strtolower($u->role), 'status' => $u->status,
                'created_at' => $u->created_at, 'updated_at' => $u->updated_at,
            ]);
        }

        foreach ($this->old('categories') as $c) {
            DB::table('categories')->insert([
                'id' => $c->id, 'name' => $c->name, 'slug' => $c->slug ?: Str::slug($c->name),
                'description' => $c->description, 'image' => $this->path($c->image, 'categories'),
                'sort_order' => (int) $c->priority, 'is_active' => $c->status === 'active',
                'created_at' => $c->created_at, 'updated_at' => $c->updated_at,
            ]);
        }

        $categoryIds = DB::table('categories')->pluck('id')->all();
        foreach ($this->old('products') as $p) {
            DB::table('products')->insert([
                'id' => $p->id,
                'category_id' => in_array($p->category_id, $categoryIds) ? $p->category_id : null,
                'name' => $p->name, 'slug' => $p->slug ?: Str::slug($p->name).'-'.$p->id,
                'short_description' => $p->short_description, 'description' => self::html($p->description),
                'key_ingredients' => $p->key_ingredients, 'dosage' => $p->dosage,
                'health_benefits' => $p->health_benefits, 'volume' => $p->volume,
                'price' => $p->price, 'sale_price' => $p->sale_price, 'stock' => (int) $p->stock,
                'image' => $this->path($p->featured_image, 'products'),
                'is_featured' => (bool) $p->is_featured, 'is_active' => $p->status === 'active',
                'meta_title' => $p->meta_title, 'meta_keywords' => $p->meta_keywords,
                'meta_description' => $p->meta_description,
                'created_at' => $p->created_at, 'updated_at' => $p->updated_at,
            ]);
        }
        $productIds = DB::table('products')->pluck('id')->all();

        foreach ($this->old('product_images') as $i) {
            if (in_array($i->product_id, $productIds)) {
                DB::table('product_images')->insert(['product_id' => $i->product_id, 'path' => $this->path($i->image_path, 'products'), 'sort_order' => (int) $i->sort_order]);
            }
        }

        foreach ($this->old('product_faqs') as $f) {
            if (in_array($f->product_id, $productIds)) {
                DB::table('product_faqs')->insert(['product_id' => $f->product_id, 'question' => $f->question, 'answer' => $f->answer, 'sort_order' => (int) $f->sort_order]);
            }
        }

        $slugs = DB::table('products')->pluck('slug', 'id');
        foreach ($this->old('banners') as $b) {
            $link = $b->link;
            if ($link && preg_match('/product-detail\.php\?id=(\d+)/', $link, $m) && isset($slugs[$m[1]])) {
                $link = '/product/'.$slugs[$m[1]];
            }
            DB::table('banners')->insert([
                'id' => $b->id, 'title' => $b->title, 'subtitle' => $b->subtitle,
                'image' => $this->path($b->image, 'banners'), 'mobile_image' => $this->path($b->mob_image, 'banners'),
                'link' => $link, 'sort_order' => (int) $b->sort_order, 'is_active' => $b->status === 'active',
                'created_at' => $b->created_at, 'updated_at' => $b->created_at,
            ]);
        }

        foreach ($this->old('video_shop') as $i => $v) {
            DB::table('videos')->insert([
                'id' => $v->id, 'title' => $v->title, 'url' => $v->video_link,
                'product_id' => in_array($v->product_id, $productIds) ? $v->product_id : null,
                'sort_order' => $i, 'is_active' => $v->status === 'active',
                'created_at' => $v->created_at, 'updated_at' => $v->created_at,
            ]);
        }

        $userIds = DB::table('users')->pluck('id')->all();
        foreach ($this->old('orders') as $o) {
            DB::table('orders')->insert([
                'id' => $o->id, 'order_number' => $o->order_number,
                'user_id' => in_array($o->user_id, $userIds) ? $o->user_id : null,
                'customer_name' => $o->customer_name, 'customer_email' => $o->customer_email,
                'customer_phone' => $o->customer_phone, 'shipping_address' => $o->shipping_address,
                'city' => $o->city, 'state' => $o->state, 'postal_code' => $o->postal_code,
                'subtotal' => $o->subtotal, 'shipping_cost' => $o->shipping_cost,
                'discount_amount' => $o->discount_amount, 'total_amount' => $o->total_amount,
                'payment_method' => strtolower($o->payment_method),
                'payment_status' => strtolower($o->payment_status) ?: 'pending',
                'order_status' => str_replace(' ', '_', strtolower($o->order_status)) ?: 'pending',
                'created_at' => $o->created_at, 'updated_at' => $o->updated_at,
            ]);
        }

        $orderIds = DB::table('orders')->pluck('id')->all();
        foreach ($this->old('order_items') as $i) {
            if (in_array($i->order_id, $orderIds)) {
                DB::table('order_items')->insert([
                    'order_id' => $i->order_id,
                    'product_id' => in_array($i->product_id, $productIds) ? $i->product_id : null,
                    'product_name' => $i->product_name, 'product_volume' => $i->product_volume,
                    'unit_price' => $i->unit_price, 'quantity' => $i->quantity, 'total_price' => $i->total_price,
                ]);
            }
        }

        $settings = DB::connection('legacy')->table('settings')->pluck('setting_value', 'setting_key');
        foreach (['site_name', 'site_title', 'contact_email', 'contact_phone', 'store_address', 'company_description', 'company_logo', 'shipping_fee', 'free_shipping_threshold'] as $key) {
            if (isset($settings[$key])) {
                DB::table('settings')->updateOrInsert(['key' => $key], ['value' => $settings[$key], 'created_at' => now(), 'updated_at' => now()]);
            }
        }

        $pages = [
            'about-us' => ['About Us', 'about-us.php'],
            'terms-and-conditions' => ['Terms & Conditions', 'terms-and-condition.php'],
            'refund-and-cancellation' => ['Refund & Cancellation', 'refund-and-cancellation.php'],
            'privacy-policy' => ['Privacy Policy', 'privacy-policy.php'],
        ];
        foreach ($pages as $slug => [$title, $file]) {
            DB::table('pages')->updateOrInsert(['slug' => $slug], [
                'title' => $title, 'body' => $this->pageBody($source.'/'.$file),
                'is_active' => true, 'created_at' => now(), 'updated_at' => now(),
            ]);
        }
    }

    /** Text content of an old static page: headings, paragraphs and lists only. */
    private function pageBody(string $file): string
    {
        if (! is_file($file)) {
            return '';
        }
        $html = file_get_contents($file);
        $html = preg_replace(['/<\?php.*?\?>/s', '/<\?=.*?\?>/s', '#<(style|script|head)\b.*?</\1>#si', '/<!--.*?-->/s', '#<h1\b.*?</h1>#si'], ' ', $html);
        $html = strip_tags($html, ['h2', 'h3', 'h4', 'p', 'ul', 'ol', 'li', 'strong', 'em', 'br']);
        $html = preg_replace('/<(\/?)(h[234]|p|ul|ol|li|strong|em|br)\b[^>]*>/i', '<$1$2>', $html);
        $html = preg_replace('/^[ \t]+|[ \t]+$/m', '', $html);

        return trim(preg_replace("/\n{2,}/", "\n", $html));
    }

    /** The old site stored plain text; the new pages and editor expect paragraphs. */
    public static function html(?string $text): ?string
    {
        if (blank($text) || $text !== strip_tags($text)) {
            return $text;
        }

        return collect(preg_split('/\R{2,}/', trim($text)))
            ->map(fn ($part) => '<p>'.nl2br(e(trim($part)), false).'</p>')->implode('');
    }
}
