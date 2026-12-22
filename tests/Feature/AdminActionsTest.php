<?php

namespace Tests\Feature;

use App\Filament\Pages\ManageSettings;
use App\Filament\Resources\BannerResource\Pages\ManageBanner;
use App\Filament\Resources\CategoryResource\Pages\ManageCategory;
use App\Filament\Resources\ContactMessageResource\Pages\ManageContactMessage;
use App\Filament\Resources\CouponResource\Pages\ManageCoupon;
use App\Filament\Resources\CustomerResource\Pages\ManageCustomer;
use App\Filament\Resources\HomeSectionResource\Pages\ManageHomeSection;
use App\Filament\Resources\OrderResource\Pages\EditOrder;
use App\Filament\Resources\PageResource\Pages\ManagePage;
use App\Filament\Resources\ProductResource\Pages\CreateProduct;
use App\Filament\Resources\ProductResource\Pages\EditProduct;
use App\Filament\Resources\ReviewResource\Pages\ManageReview;
use App\Filament\Resources\VideoResource\Pages\ManageVideo;
use App\Models\Banner;
use App\Models\Category;
use App\Models\ContactMessage;
use App\Models\Coupon;
use App\Models\HomeSection;
use App\Models\Page;
use App\Models\Product;
use App\Models\Review;
use App\Models\Setting;
use App\Models\User;
use App\Models\Video;
use Filament\Actions\Testing\TestAction;
use Filament\Forms\Components\Repeater;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\ShopTestCase;

/** What the shop owner does in the admin panel, and whether the shop shows it. */
class AdminActionsTest extends ShopTestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('uploads');
        $this->actingAs($this->admin());
    }

    public function test_add_and_change_a_product_with_packs_images_and_faqs(): void
    {
        $undo = Repeater::fake();

        Livewire::test(CreateProduct::class)->fillForm([
            'name' => 'Admin Juice', 'slug' => 'admin-juice', 'price' => 900, 'sale_price' => 800, 'stock' => 7,
            'image' => [UploadedFile::fake()->image('main.jpg')],
            'images' => [['path' => [UploadedFile::fake()->image('side.jpg')]]],
            'packs' => [['label' => '1 Month', 'units' => 1, 'regular_price' => 900, 'price' => 750, 'is_active' => true]],
            'faqs' => [['question' => 'When to drink?', 'answer' => 'In the morning.']],
        ])->call('create')->assertHasNoFormErrors();

        $product = Product::where('slug', 'admin-juice')->firstOrFail();
        Storage::disk('uploads')->assertExists($product->image);
        Storage::disk('uploads')->assertExists($product->images()->firstOrFail()->path);
        $this->get('/product/admin-juice')->assertOk()->assertSee('1 Month')->assertSee('750')->assertSee('When to drink?');

        Livewire::test(EditProduct::class, ['record' => $product->id])
            ->fillForm(['name' => 'Admin Juice Plus', 'stock' => 0])->call('save')->assertHasNoFormErrors();
        $this->get('/product/admin-juice')->assertSee('Admin Juice Plus')->assertSee('Out of stock');

        Livewire::test(EditProduct::class, ['record' => $product->id])
            ->fillForm(['is_active' => false])->call('save')->assertHasNoFormErrors();
        $this->get('/product/admin-juice')->assertNotFound();

        $undo();
    }

    public function test_two_products_given_one_size_group_become_sizes_of_one_product_and_can_be_split_again(): void
    {
        $small = $this->product(['name' => 'Admin Tonic 300', 'volume' => '300mL']);
        $big = $this->product(['name' => 'Admin Tonic 1000', 'volume' => '1000mL']);

        foreach ([[$small, 1], [$big, 2]] as [$product, $order]) {
            Livewire::test(EditProduct::class, ['record' => $product->id])
                ->fillForm(['variant_group' => 'admin-tonic', 'variant_sort' => $order])->call('save')->assertHasNoFormErrors();
        }
        $this->get('/product/'.$big->slug)->assertOk()->assertSee('data-variant', false)->assertSee('300mL')->assertSee('1000mL');

        Livewire::test(EditProduct::class, ['record' => $big->id])
            ->fillForm(['variant_group' => null])->call('save')->assertHasNoFormErrors();
        $this->get('/product/'.$small->slug)->assertOk()->assertDontSee('data-variant', false);
    }

    public function test_categories_and_coupons_can_be_added_changed_and_removed(): void
    {
        Livewire::test(ManageCategory::class)->callAction('create', ['name' => 'Admin Range', 'slug' => 'admin-range', 'is_active' => true])
            ->assertHasNoFormErrors();
        $category = Category::where('slug', 'admin-range')->firstOrFail();
        $this->get('/category/admin-range')->assertOk();
        Livewire::test(ManageCategory::class)->callAction(TestAction::make('edit')->table($category), ['name' => 'Admin Range Two'])
            ->assertHasNoFormErrors();
        $this->get('/category/admin-range')->assertSee('Admin Range Two');
        Livewire::test(ManageCategory::class)->callAction(TestAction::make('delete')->table($category));
        $this->get('/category/admin-range')->assertNotFound();

        Livewire::test(ManageCoupon::class)->callAction('create', ['code' => ' save20 ', 'type' => 'percent', 'value' => 20, 'is_active' => true])
            ->assertHasNoFormErrors();
        $coupon = Coupon::where('code', 'SAVE20')->firstOrFail();
        Livewire::test(ManageCoupon::class)->callAction(TestAction::make('edit')->table($coupon), ['value' => 25])->assertHasNoFormErrors();
        $this->assertEquals(25, $coupon->refresh()->value);
        Livewire::test(ManageCoupon::class)->callAction(TestAction::make('delete')->table($coupon));
        $this->assertModelMissing($coupon);
    }

    public function test_order_status_changes_move_stock_and_reach_the_customer(): void
    {
        $product = $this->product(['stock' => 10]);
        $order = $this->order($product);
        $order->takeStock();
        $this->assertSame(9, $product->refresh()->stock);

        Livewire::test(EditOrder::class, ['record' => $order->id])
            ->fillForm(['order_status' => 'shipped', 'tracking_note' => 'Courier AB123'])->call('save')->assertHasNoFormErrors();
        $this->post('/track-order', ['order_number' => $order->order_number, 'phone' => $order->customer_phone])
            ->assertSee('Courier AB123');

        Livewire::test(EditOrder::class, ['record' => $order->id])->fillForm(['order_status' => 'cancelled'])->call('save');
        $this->assertSame(10, $product->refresh()->stock);

        Livewire::test(EditOrder::class, ['record' => $order->id])->fillForm(['order_status' => 'confirmed'])->call('save');
        $this->assertSame(9, $product->refresh()->stock);

        $online = $this->order($product, ['payment_method' => 'razorpay', 'order_status' => 'awaiting_payment']);
        Livewire::test(EditOrder::class, ['record' => $online->id])
            ->fillForm(['order_status' => 'confirmed', 'payment_status' => 'paid'])->call('save');
        $this->assertSame(8, $product->refresh()->stock);
    }

    public function test_reviews_and_messages(): void
    {
        $product = $this->product();
        $review = Review::create(['product_id' => $product->id, 'name' => 'Buyer', 'rating' => 5, 'comment' => 'Admin approves me', 'status' => 'pending']);
        $this->get('/product/'.$product->slug)->assertDontSee('Admin approves me');
        Livewire::test(ManageReview::class)->callAction(TestAction::make('edit')->table($review), ['status' => 'approved'])
            ->assertHasNoFormErrors();
        $this->get('/product/'.$product->slug)->assertSee('Admin approves me');
        Livewire::test(ManageReview::class)->callAction(TestAction::make('delete')->table($review));
        $this->assertModelMissing($review);

        $message = ContactMessage::create(['type' => 'contact', 'name' => 'Asker', 'email' => 'a@example.test', 'message' => 'Hi']);
        Livewire::test(ManageContactMessage::class)->call('updateTableColumnState', 'is_read', $message->getKey(), true);
        $this->assertEquals(1, $message->refresh()->is_read);
        Livewire::test(ManageContactMessage::class)->callAction(TestAction::make('delete')->table($message));
        $this->assertModelMissing($message);
    }

    public function test_banners_videos_pages_and_home_sections_show_on_the_site(): void
    {
        Livewire::test(ManageBanner::class)->callAction('create', ['image' => UploadedFile::fake()->image('offer.jpg'), 'title' => 'Admin Offer', 'link' => '/shop', 'is_active' => true])
            ->assertHasNoFormErrors();
        $banner = Banner::where('title', 'Admin Offer')->firstOrFail();
        $this->get('/')->assertSee($banner->image);

        Livewire::test(ManageVideo::class)->callAction('create', ['title' => 'Admin Video', 'url' => 'https://youtu.be/abcdefghijk', 'is_active' => true])
            ->assertHasNoFormErrors();
        $this->assertSame('abcdefghijk', Video::where('title', 'Admin Video')->firstOrFail()->youtubeId());
        $this->get('/')->assertSee('data-video="abcdefghijk"', false);

        // Pages cannot be added from the admin (no New page button); the existing ones are edited and switched off.
        Livewire::test(ManagePage::class)->assertActionDoesNotExist('create');
        $page = Page::create(['title' => 'Admin Page', 'slug' => 'admin-page', 'body' => '<p>Written in admin</p>', 'is_active' => true]);
        $this->get('/admin-page')->assertOk()->assertSee('Written in admin');
        Livewire::test(ManagePage::class)->callAction(TestAction::make('edit')->table($page), ['body' => '<p>Edited in admin</p>'])->assertHasNoFormErrors();
        $this->get('/admin-page')->assertSee('Edited in admin');
        Livewire::test(ManagePage::class)->call('updateTableColumnState', 'is_active', $page->getKey(), false);
        $this->get('/admin-page')->assertNotFound();

        $section = HomeSection::where('key', 'consultation')->firstOrFail();
        Livewire::test(ManageHomeSection::class)->callAction(TestAction::make('edit')->table($section), ['heading' => 'Heading from admin'])
            ->assertHasNoFormErrors();
        $this->get('/consultation')->assertSee('Heading from admin');
    }

    public function test_settings_change_the_shop(): void
    {
        Livewire::test(ManageSettings::class)->fillForm([
            'announcement' => 'Admin announcement', 'contact_phone' => '+91 9000011111', 'shipping_fee' => 75, 'cod_enabled' => false,
        ])->call('save')->assertHasNoFormErrors();

        $this->assertSame('75', (string) Setting::get('shipping_fee'));
        $this->assertSame('0', Setting::get('cod_enabled'));
        $this->get('/')->assertSee('Admin announcement')->assertSee('+91 9000011111');
    }

    public function test_customers_can_be_added_and_blocked(): void
    {
        Livewire::test(ManageCustomer::class)->callAction('create', ['name' => 'Made By Admin', 'email' => 'made@example.test', 'password' => 'long-enough-1'])
            ->assertHasNoFormErrors();
        $customer = User::where('email', 'made@example.test')->firstOrFail();
        Livewire::test(ManageCustomer::class)->callAction(TestAction::make('toggle')->table($customer));
        $this->assertSame('inactive', $customer->refresh()->status);
    }
}
