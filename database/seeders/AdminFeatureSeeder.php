<?php

namespace Database\Seeders;

use App\Models\Ad;
use App\Models\Attribute;
use App\Models\AttributeValue;
use App\Models\BarcodeTemplate;
use App\Models\BlogCategory;
use App\Models\BlogPost;
use App\Models\BlogTag;
use App\Models\Brand;
use App\Models\City;
use App\Models\Collection;
use App\Models\Country;
use App\Models\Customer;
use App\Models\Discount;
use App\Models\EcommerceCustomField;
use App\Models\Faq;
use App\Models\FaqCategory;
use App\Models\FlashSale;
use App\Models\Language;
use App\Models\LiveChat;
use App\Models\LiveChatMessage;
use App\Models\Media;
use App\Models\Menu;
use App\Models\MenuItem;
use App\Models\NewsletterSubscriber;
use App\Models\Order;
use App\Models\Page;
use App\Models\ProductLabel;
use App\Models\Setting;
use App\Models\SmsGateway;
use App\Models\State;
use App\Models\Steadfast;
use App\Models\Widget;
use Illuminate\Database\Seeder;

class AdminFeatureSeeder extends Seeder
{
    private array $bangladeshiNames = [
        'Tanvir Ahmed', 'Sabbir Rahman', 'Nafis Islam', 'Rafiul Hasan',
        'Mahir Chowdhury', 'Sajid Khan', 'Arif Islam', 'Farhan Ahmed',
        'Shakil Mia', 'Rubel Hossain', 'Jamal Uddin', 'Kamal Hossain',
        'Farida Rahman', 'Nusrat Jahan', 'Taslima Akter', 'Ruma Begum',
        'Sumaiya Khatun', 'Roksana Parveen', 'Hasina Begum', 'Monira Islam',
    ];

    private array $dhakaAreas = [
        'Gulshan', 'Banani', 'Dhanmondi', 'Mirpur', 'Uttara', 'Mohammadpur',
        'Tejgaon', 'Motijheel', 'Farmgate', 'Shahbagh', 'New Market', 'Lalmatia',
        'Elephant Road', 'Bailey Road', 'Green Road', 'Panthapath', 'Kakrail', 'Ramna',
    ];

    public function run(): void
    {
        $this->seedBrands();
        $this->seedBlogCategories();
        $this->seedBlogTags();
        $this->seedBlogPosts();
        $this->seedFaqCategories();
        $this->seedFaqs();
        $this->seedCustomers();
        $this->seedOrders();
        $this->seedAttributes();
        $this->seedCollections();
        $this->seedLanguages();
        $this->seedProductLabels();
        $this->seedNewsletters();
        $this->seedPages();
        $this->seedMenus();
        $this->seedAds();
        $this->seedDiscounts();
        $this->seedWidgets();
        $this->seedCustomFields();
        $this->seedCountries();
        $this->seedMedia();
        $this->seedFlashSales();
        $this->seedLiveChat();
        $this->seedSteadfasts();
        $this->seedSmsGateways();
        $this->seedBarcodeTemplates();
        $this->seedSettings();
    }

    private function seedBrands(): void
    {
        if (Brand::count() > 0) {
            return;
        }
        $brands = [
            ['name' => 'Rilito Original', 'slug' => 'rilito-original', 'description' => 'Our in-house label — designed in Dhaka, crafted for Bangladesh.', 'featured' => true, 'active' => true],
            ['name' => 'Urban Thread', 'slug' => 'urban-thread', 'description' => 'Streetwear essentials for the modern wardrobe.', 'featured' => true, 'active' => true],
            ['name' => 'Heritage Co.', 'slug' => 'heritage-co', 'description' => 'Traditional Bangladeshi wear with a contemporary twist.', 'featured' => false, 'active' => true],
            ['name' => 'ActiveZone', 'slug' => 'activezone', 'description' => 'Performance wear for athletes and fitness enthusiasts.', 'featured' => false, 'active' => true],
            ['name' => 'Studio Minimal', 'slug' => 'studio-minimal', 'description' => 'Clean, minimal designs for the fashion-conscious.', 'featured' => true, 'active' => true],
        ];
        foreach ($brands as $b) {
            Brand::create($b);
        }
    }

    private function seedBlogCategories(): void
    {
        if (BlogCategory::count() > 0) {
            return;
        }
        $cats = [
            ['name' => 'Fashion Trends', 'slug' => 'fashion-trends', 'description' => 'Latest fashion trends and style guides for Bangladeshi men.'],
            ['name' => 'Lookbook', 'slug' => 'lookbook', 'description' => 'Seasonal lookbooks and outfit inspiration.'],
            ['name' => 'Behind the Scenes', 'slug' => 'behind-the-scenes', 'description' => 'How Rilito products are designed and made.'],
            ['name' => 'Lifestyle', 'slug' => 'lifestyle', 'description' => 'Life, culture and everything in between.'],
            ['name' => 'Buying Guide', 'slug' => 'buying-guide', 'description' => 'Help choosing the right product, size and fit.'],
        ];
        foreach ($cats as $c) {
            BlogCategory::create($c);
        }
    }

    private function seedBlogTags(): void
    {
        if (BlogTag::count() > 0) {
            return;
        }
        $tags = ['streetwear', 'casual', 'formal', 'summer', 'winter', 'eid', 'basics', 'oversized', 'slim-fit', 'cotton', 'linen', 'denim', 'athleisure', 'minimal'];
        foreach ($tags as $t) {
            BlogTag::create(['name' => $t, 'slug' => $t]);
        }
    }

    private function seedBlogPosts(): void
    {
        if (BlogPost::count() > 0) {
            return;
        }
        $cats = BlogCategory::pluck('id')->toArray();
        $posts = [
            ['title' => 'Top 5 T-Shirt Trends for Summer 2026', 'slug' => 'top-5-tshirt-trends-summer-2026', 'excerpt' => 'From oversized graphics to premium basics — the tees dominating this season.', 'content' => $this->blogContent('T-Shirt Trends'), 'author' => 'Rilito Team', 'status' => 'published', 'featured' => true, 'views' => 1240],
            ['title' => 'How to Style a Panjabi for Eid', 'slug' => 'how-to-style-panjabi-eid', 'excerpt' => 'Three ways to wear your panjabi from mosque to family dinner.', 'content' => $this->blogContent('Panjabi Styling'), 'author' => 'Tanvir Ahmed', 'status' => 'published', 'featured' => false, 'views' => 890],
            ['title' => 'The Perfect Oversized Tee: What to Look For', 'slug' => 'perfect-oversized-tee-guide', 'excerpt' => 'Fit, fabric, and construction — what makes an oversized tee worth wearing.', 'content' => $this->blogContent('Oversized Tee'), 'author' => 'Rilito Team', 'status' => 'published', 'featured' => true, 'views' => 2100],
            ['title' => 'Winter Layering 101: Bombers, Puffers and Beyond', 'slug' => 'winter-layering-guide', 'excerpt' => 'Dhaka winters are mild but that does not mean you cannot layer with style.', 'content' => $this->blogContent('Winter Layering'), 'author' => 'Sabbir Rahman', 'status' => 'published', 'featured' => false, 'views' => 670],
            ['title' => 'Behind the Print: How Our Graphics Are Made', 'slug' => 'behind-the-print', 'excerpt' => 'A look at the screen-printing process behind every Rilito graphic tee.', 'content' => $this->blogContent('Behind the Print'), 'author' => 'Rilito Team', 'status' => 'published', 'featured' => false, 'views' => 430],
            ['title' => 'Capsule Wardrobe: 10 Pieces Every Man Needs', 'slug' => 'capsule-wardrobe-essentials', 'excerpt' => 'Build a versatile wardrobe with just 10 Rilito essentials.', 'content' => $this->blogContent('Capsule Wardrobe'), 'author' => 'Nafis Islam', 'status' => 'published', 'featured' => true, 'views' => 1560],
        ];
        foreach ($posts as $i => $p) {
            $p['category_id'] = $cats[$i % count($cats)];
            BlogPost::create($p);
        }
    }

    private function blogContent(string $topic): string
    {
        return "<p>Welcome to the Rilito blog. In this post we explore {$topic} in depth. At Rilito, we believe fashion should be accessible, comfortable and expressive. Every piece we create is designed in Dhaka and crafted from the finest materials sourced locally and internationally.</p>
<p>Whether you are dressing up for a special occasion or keeping it casual on a weekend, our collection has something for every moment. We focus on quality construction, modern fits and timeless design that goes beyond seasonal trends.</p>
<p>Stay tuned for more style guides, lookbooks and behind-the-scenes content from the Rilito studio.</p>";
    }

    private function seedFaqCategories(): void
    {
        if (FaqCategory::count() > 0) {
            return;
        }
        $cats = [
            ['name' => 'Orders & Delivery', 'slug' => 'orders-delivery', 'sort_order' => 1],
            ['name' => 'Payments', 'slug' => 'payments', 'sort_order' => 2],
            ['name' => 'Returns & Exchanges', 'slug' => 'returns-exchanges', 'sort_order' => 3],
            ['name' => 'Product & Sizing', 'slug' => 'product-sizing', 'sort_order' => 4],
            ['name' => 'Account', 'slug' => 'account', 'sort_order' => 5],
        ];
        foreach ($cats as $c) {
            FaqCategory::create($c);
        }
    }

    private function seedFaqs(): void
    {
        if (Faq::count() > 0) {
            return;
        }
        $cats = FaqCategory::pluck('id')->toArray();
        $faqs = [
            ['question' => 'How long does delivery take inside Dhaka?', 'answer' => 'Inside Dhaka you can expect delivery in 1-3 working days. We send the tracking ID by SMS the moment your parcel ships.', 'category_id' => $cats[0], 'sort_order' => 1],
            ['question' => 'How long does delivery take outside Dhaka?', 'answer' => 'Outside Dhaka it takes 2-5 working days depending on the courier route. You will receive a tracking code via SMS.', 'category_id' => $cats[0], 'sort_order' => 2],
            ['question' => 'Do you support Cash on Delivery?', 'answer' => 'Yes. We support COD across Bangladesh as well as bKash and Nagad payment before dispatch.', 'category_id' => $cats[1], 'sort_order' => 1],
            ['question' => 'How do I pay via bKash?', 'answer' => 'Select bKash at checkout and send the total amount to 01611-773755. Include your order ID as reference.', 'category_id' => $cats[1], 'sort_order' => 2],
            ['question' => 'What is your return policy?', 'answer' => 'Unworn, tagged items can be exchanged within 7 days of delivery. For size swaps we cover the return shipping.', 'category_id' => $cats[2], 'sort_order' => 1],
            ['question' => 'How do I start an exchange?', 'answer' => 'Contact us via WhatsApp or call our hotline with your order ID. We will arrange a pickup or guide you through the process.', 'category_id' => $cats[2], 'sort_order' => 2],
            ['question' => 'Are sizes true to the size chart?', 'answer' => 'Yes. Each product page has a detailed size guide. Our sizes follow standard Bangladeshi fitting which is generous compared to European sizing.', 'category_id' => $cats[3], 'sort_order' => 1],
            ['question' => 'What fabrics do you use?', 'answer' => 'We use 100% combed cotton for most tees (220 GSM), premium cotton-linen blends for shirts, and high-grade materials for winter wear.', 'category_id' => $cats[3], 'sort_order' => 2],
            ['question' => 'How do I create an account?', 'answer' => 'Click Register at the top of the page. You can also place orders as a guest — an account is optional.', 'category_id' => $cats[4], 'sort_order' => 1],
        ];
        foreach ($faqs as $f) {
            Faq::create($f);
        }
    }

    private function seedCustomers(): void
    {
        if (Customer::count() > 0) {
            return;
        }
        $customers = [
            ['name' => 'Tanvir Ahmed', 'email' => 'tanvir@example.com', 'phone' => '01712-345678', 'address' => 'Road 12, Banani', 'city' => 'Dhaka'],
            ['name' => 'Sabbir Rahman', 'email' => 'sabbir@example.com', 'phone' => '01812-345679', 'address' => 'House 5, Road 3, Dhanmondi', 'city' => 'Dhaka'],
            ['name' => 'Nafis Islam', 'email' => 'nafis@example.com', 'phone' => '01912-345680', 'address' => 'Block C, Uttara Sector 7', 'city' => 'Dhaka'],
            ['name' => 'Rafiul Hasan', 'email' => 'rafiul@example.com', 'phone' => '01612-345681', 'address' => 'Green Road, Farmgate', 'city' => 'Dhaka'],
            ['name' => 'Mahir Chowdhury', 'email' => 'mahir@example.com', 'phone' => '01512-345682', 'address' => '23 College Road', 'city' => 'Chittagong'],
            ['name' => 'Farida Rahman', 'email' => 'farida@example.com', 'phone' => '01712-345683', 'address' => '12 Station Road', 'city' => 'Sylhet'],
            ['name' => 'Nusrat Jahan', 'email' => 'nusrat@example.com', 'phone' => '01812-345684', 'address' => '45 Kazir Dewri', 'city' => 'Chittagong'],
            ['name' => 'Shakil Mia', 'email' => 'shakil@example.com', 'phone' => '01912-345685', 'address' => '8 Mirpur Road', 'city' => 'Dhaka'],
        ];
        foreach ($customers as $c) {
            $c['password_hash'] = Customer::hashPassword('password');
            Customer::create($c);
        }
    }

    private function seedOrders(): void
    {
        if (Order::count() > 0) {
            return;
        }
        $statuses = ['pending', 'confirmed', 'processing', 'shipped', 'delivered', 'cancelled'];
        for ($i = 1; $i <= 20; $i++) {
            $subtotal = rand(800, 5000);
            $shipping = $subtotal >= 2000 ? 0 : 100;
            $status = $statuses[$i % count($statuses)];
            Order::create([
                'oid' => 'RIL-'.strtoupper(substr(md5((string) $i), 0, 6)),
                'items' => [['name' => 'Oversized Graphic Tee Noir', 'price' => 650, 'qty' => rand(1, 3), 'size' => ['S', 'M', 'L', 'XL'][rand(0, 3)]]],
                'subtotal' => $subtotal,
                'shipping' => $shipping,
                'discount' => 0,
                'total' => $subtotal + $shipping,
                'name' => $this->bangladeshiNames[$i % count($this->bangladeshiNames)],
                'phone' => '01712-'.str_pad((string) rand(100000, 999999), 6, '0', STR_PAD_LEFT),
                'email' => strtolower(str_replace(' ', '.', $this->bangladeshiNames[$i % count($this->bangladeshiNames)])).'@example.com',
                'address' => $this->dhakaAreas[$i % count($this->dhakaAreas)].', Road '.rand(1, 30),
                'city' => rand(1, 3) === 1 ? 'Chittagong' : 'Dhaka',
                'area' => $this->dhakaAreas[$i % count($this->dhakaAreas)],
                'payment' => rand(1, 3) === 1 ? 'bkash' : 'cod',
                'status' => $status,
                'date' => now()->subDays(rand(0, 30))->toDateString(),
            ]);
        }
    }

    private function seedAttributes(): void
    {
        if (Attribute::count() > 0) {
            return;
        }
        $attrs = [
            ['name' => 'Color', 'slug' => 'color', 'type' => 'select', 'is_filterable' => true, 'sort_order' => 1],
            ['name' => 'Size', 'slug' => 'size', 'type' => 'select', 'is_filterable' => true, 'sort_order' => 2],
            ['name' => 'Material', 'slug' => 'material', 'type' => 'select', 'is_filterable' => true, 'sort_order' => 3],
            ['name' => 'Pattern', 'slug' => 'pattern', 'type' => 'select', 'is_filterable' => false, 'sort_order' => 4],
        ];
        foreach ($attrs as $a) {
            Attribute::create($a);
        }
        $colorAttr = Attribute::where('slug', 'color')->first();
        $colors = ['Black', 'White', 'Navy', 'Grey', 'Olive', 'Maroon', 'Sky Blue', 'Beige'];
        foreach ($colors as $i => $c) {
            AttributeValue::create(['attribute_id' => $colorAttr->id, 'value' => $c, 'sort_order' => $i + 1]);
        }
        $sizeAttr = Attribute::where('slug', 'size')->first();
        $sizes = ['S', 'M', 'L', 'XL', 'XXL'];
        foreach ($sizes as $i => $s) {
            AttributeValue::create(['attribute_id' => $sizeAttr->id, 'value' => $s, 'sort_order' => $i + 1]);
        }
        $matAttr = Attribute::where('slug', 'material')->first();
        $materials = ['100% Cotton', 'Cotton Blend', 'Linen', 'Polyester', 'Denim'];
        foreach ($materials as $i => $m) {
            AttributeValue::create(['attribute_id' => $matAttr->id, 'value' => $m, 'sort_order' => $i + 1]);
        }
    }

    private function seedCollections(): void
    {
        if (Collection::count() > 0) {
            return;
        }
        $cols = [
            ['name' => 'Summer Essentials', 'slug' => 'summer-essentials', 'description' => 'Lightweight pieces for the hot months.', 'is_featured' => true, 'sort_order' => 1],
            ['name' => 'Eid Collection 2026', 'slug' => 'eid-collection-2026', 'description' => 'Curated styles for the festive season.', 'is_featured' => true, 'sort_order' => 2],
            ['name' => 'Office Wear', 'slug' => 'office-wear', 'description' => 'Sharp fits from desk to dinner.', 'is_featured' => false, 'sort_order' => 3],
            ['name' => 'Street Style', 'slug' => 'street-style', 'description' => 'Urban essentials for the modern wardrobe.', 'is_featured' => true, 'sort_order' => 4],
            ['name' => 'Budget Picks', 'slug' => 'budget-picks', 'description' => 'Great style without breaking the bank.', 'is_featured' => false, 'sort_order' => 5],
        ];
        foreach ($cols as $c) {
            Collection::create($c);
        }
    }

    private function seedLanguages(): void
    {
        if (Language::count() > 0) {
            return;
        }
        $langs = [
            ['name' => 'English', 'slug' => 'english', 'code' => 'en', 'is_default' => true, 'is_active' => true],
            ['name' => 'Bangla', 'slug' => 'bangla', 'code' => 'bn', 'is_default' => false, 'is_active' => true],
        ];
        foreach ($langs as $l) {
            Language::create($l);
        }
    }

    private function seedProductLabels(): void
    {
        if (ProductLabel::count() > 0) {
            return;
        }
        $labels = [
            ['name' => 'New Arrival', 'slug' => 'new-arrival', 'type' => 'badge', 'color' => '#ffffff', 'bg_color' => '#16a34a', 'active' => true],
            ['name' => 'Sale', 'slug' => 'sale', 'type' => 'badge', 'color' => '#ffffff', 'bg_color' => '#dc2626', 'active' => true],
            ['name' => 'Best Seller', 'slug' => 'best-seller', 'type' => 'badge', 'color' => '#ffffff', 'bg_color' => '#2563eb', 'active' => true],
            ['name' => 'Limited Edition', 'slug' => 'limited-edition', 'type' => 'badge', 'color' => '#ffffff', 'bg_color' => '#9333ea', 'active' => true],
        ];
        foreach ($labels as $l) {
            ProductLabel::create($l);
        }
    }

    private function seedNewsletters(): void
    {
        if (NewsletterSubscriber::count() > 0) {
            return;
        }
        $emails = [
            ['email' => 'tanvir@gmail.com', 'name' => 'Tanvir Ahmed'],
            ['email' => 'sabbir@gmail.com', 'name' => 'Sabbir Rahman'],
            ['email' => 'nafis@gmail.com', 'name' => 'Nafis Islam'],
            ['email' => 'rafiul@gmail.com', 'name' => 'Rafiul Hasan'],
            ['email' => 'mahir@gmail.com', 'name' => 'Mahir Chowdhury'],
        ];
        foreach ($emails as $e) {
            NewsletterSubscriber::create(array_merge($e, ['active' => true, 'subscribed_at' => now()->subDays(rand(1, 30))]));
        }
    }

    private function seedPages(): void
    {
        if (Page::count() > 0) {
            return;
        }
        $pages = [
            ['title' => 'About Rilito', 'slug' => 'about', 'content' => '<h2>Our Story</h2><p>Rilito started in 2024 with a simple idea: premium Bangladeshi fashion at honest prices. Designed in Dhaka, crafted for Bangladesh.</p><p>We source the finest cotton and materials, work with skilled local artisans, and focus on quality construction that lasts.</p>', 'status' => 'published'],
            ['title' => 'Terms & Conditions', 'slug' => 'terms', 'content' => '<h2>Terms & Conditions</h2><p>By using the Rilito website and placing orders, you agree to these terms. All prices are in BDT and include applicable taxes unless stated otherwise.</p>', 'status' => 'published'],
            ['title' => 'Privacy Policy', 'slug' => 'privacy', 'content' => '<h2>Privacy Policy</h2><p>We collect only the information necessary to process your orders and improve your experience. We never sell your data to third parties.</p>', 'status' => 'published'],
            ['title' => 'Shipping Policy', 'slug' => 'shipping-policy', 'content' => '<h2>Shipping Policy</h2><p>Inside Dhaka: 1-3 working days. Outside Dhaka: 2-5 working days. Free shipping on orders over ৳2,000.</p>', 'status' => 'published'],
            ['title' => 'Return Policy', 'slug' => 'return-policy', 'content' => '<h2>Return Policy</h2><p>Unworn items with tags attached can be exchanged within 7 days. Size swaps are free — we cover return shipping.</p>', 'status' => 'published'],
        ];
        foreach ($pages as $p) {
            Page::create($p);
        }
    }

    private function seedMenus(): void
    {
        if (Menu::count() > 0) {
            return;
        }
        $menu = Menu::create(['name' => 'Main Navigation', 'slug' => 'main-navigation', 'location' => 'header', 'active' => true]);
        $items = [
            ['label' => 'Home', 'url' => '/', 'sort_order' => 1],
            ['label' => 'All Products', 'url' => '/products', 'sort_order' => 2],
            ['label' => 'New Arrivals', 'url' => '/products?sort=new', 'sort_order' => 3],
            ['label' => 'Best Sellers', 'url' => '/products?sort=best', 'sort_order' => 4],
            ['label' => 'Blog', 'url' => '/blog', 'sort_order' => 5],
            ['label' => 'Contact', 'url' => '/contact', 'sort_order' => 6],
        ];
        foreach ($items as $item) {
            MenuItem::create(array_merge($item, ['menu_id' => $menu->id, 'active' => true]));
        }
        $footer = Menu::create(['name' => 'Footer Links', 'slug' => 'footer-links', 'location' => 'footer', 'active' => true]);
        $footerItems = [
            ['label' => 'About Us', 'url' => '/pages/about', 'sort_order' => 1],
            ['label' => 'Terms', 'url' => '/pages/terms', 'sort_order' => 2],
            ['label' => 'Privacy', 'url' => '/pages/privacy', 'sort_order' => 3],
            ['label' => 'FAQ', 'url' => '/pages/faq', 'sort_order' => 4],
        ];
        foreach ($footerItems as $item) {
            MenuItem::create(array_merge($item, ['menu_id' => $footer->id, 'active' => true]));
        }
    }

    private function seedAds(): void
    {
        if (Ad::count() > 0) {
            return;
        }
        $ads = [
            ['title' => 'Summer Sale Banner', 'position' => 'homepage-top', 'content' => 'Flat 40% off on selected summer styles. Limited time only.', 'active' => true, 'impressions' => 15200, 'clicks' => 890],
            ['title' => 'Eid Collection Promo', 'position' => 'sidebar', 'content' => 'Eid Collection 2026 now live. Shop the latest festive styles.', 'active' => true, 'impressions' => 8400, 'clicks' => 520],
            ['title' => 'Free Shipping Over 2000', 'position' => 'footer', 'content' => 'Free delivery on all orders over ৳2,000 across Bangladesh.', 'active' => true, 'impressions' => 22000, 'clicks' => 1200],
        ];
        foreach ($ads as $a) {
            Ad::create($a);
        }
    }

    private function seedDiscounts(): void
    {
        if (Discount::count() > 0) {
            return;
        }
        $discounts = [
            ['name' => 'Summer Clearance', 'type' => 'percentage', 'value' => 30, 'min_purchase' => 1500, 'max_discount' => 500, 'start_date' => now(), 'end_date' => now()->addMonth(), 'active' => true],
            ['name' => 'New Customer Bonus', 'type' => 'fixed', 'value' => 100, 'min_purchase' => 800, 'max_discount' => 100, 'start_date' => now(), 'end_date' => now()->addMonths(3), 'active' => true],
            ['name' => 'Bulk Order Discount', 'type' => 'percentage', 'value' => 15, 'min_purchase' => 5000, 'max_discount' => 1000, 'start_date' => now(), 'end_date' => now()->addMonths(6), 'active' => true],
        ];
        foreach ($discounts as $d) {
            Discount::create($d);
        }
    }

    private function seedWidgets(): void
    {
        if (Widget::count() > 0) {
            return;
        }
        $widgets = [
            ['name' => 'Footer About', 'slug' => 'footer-about', 'type' => 'html', 'content' => '<p>Rilito — designed in Dhaka, crafted for Bangladesh. Premium fashion at honest prices.</p>', 'position' => 'footer', 'active' => true, 'sort_order' => 1],
            ['name' => 'Sidebar Categories', 'slug' => 'sidebar-categories', 'type' => 'categories', 'content' => '{}', 'position' => 'sidebar', 'active' => true, 'sort_order' => 2],
            ['name' => 'Home Newsletter', 'slug' => 'home-newsletter', 'type' => 'newsletter', 'content' => '{"title":"Stay in the Loop","subtitle":"Get 10% off your first order"}', 'position' => 'homepage', 'active' => true, 'sort_order' => 3],
        ];
        foreach ($widgets as $w) {
            Widget::create($w);
        }
    }

    private function seedCustomFields(): void
    {
        if (EcommerceCustomField::count() > 0) {
            return;
        }
        $fields = [
            ['name' => 'Gift Wrap', 'type' => 'checkbox', 'options' => ['Yes', 'No'], 'required' => false, 'sort_order' => 1, 'active' => true],
            ['name' => 'Special Instructions', 'type' => 'textarea', 'options' => null, 'required' => false, 'sort_order' => 2, 'active' => true],
            ['name' => 'Delivery Date', 'type' => 'date', 'options' => null, 'required' => false, 'sort_order' => 3, 'active' => true],
        ];
        foreach ($fields as $f) {
            EcommerceCustomField::create($f);
        }
    }

    private function seedCountries(): void
    {
        if (Country::count() > 0) {
            return;
        }
        $countries = [
            ['name' => 'Bangladesh', 'code' => 'BD', 'phone_code' => '+880', 'currency' => 'BDT', 'currency_symbol' => '৳', 'active' => true],
            ['name' => 'India', 'code' => 'IN', 'phone_code' => '+91', 'currency' => 'INR', 'currency_symbol' => '₹', 'active' => true],
            ['name' => 'United States', 'code' => 'US', 'phone_code' => '+1', 'currency' => 'USD', 'currency_symbol' => '$', 'active' => true],
        ];
        foreach ($countries as $c) {
            Country::create($c);
        }
        $bd = Country::where('code', 'BD')->first();
        $states = [
            ['country_id' => $bd->id, 'name' => 'Dhaka Division', 'code' => 'DAC', 'active' => true],
            ['country_id' => $bd->id, 'name' => 'Chittagong Division', 'code' => 'CHI', 'active' => true],
            ['country_id' => $bd->id, 'name' => 'Sylhet Division', 'code' => 'SYL', 'active' => true],
            ['country_id' => $bd->id, 'name' => 'Rajshahi Division', 'code' => 'RAJ', 'active' => true],
            ['country_id' => $bd->id, 'name' => 'Khulna Division', 'code' => 'KHL', 'active' => true],
        ];
        foreach ($states as $s) {
            State::create($s);
        }
        $dhaka = State::where('code', 'DAC')->first();
        $chittagong = State::where('code', 'CHI')->first();
        $cities = [
            ['state_id' => $dhaka->id, 'country_id' => $bd->id, 'name' => 'Dhaka', 'postal_code' => '1000', 'active' => true],
            ['state_id' => $dhaka->id, 'country_id' => $bd->id, 'name' => 'Gazipur', 'postal_code' => '1700', 'active' => true],
            ['state_id' => $dhaka->id, 'country_id' => $bd->id, 'name' => 'Narayanganj', 'postal_code' => '1400', 'active' => true],
            ['state_id' => $chittagong->id, 'country_id' => $bd->id, 'name' => 'Chittagong', 'postal_code' => '4000', 'active' => true],
            ['state_id' => $chittagong->id, 'country_id' => $bd->id, 'name' => 'Coxs Bazar', 'postal_code' => '4700', 'active' => true],
        ];
        foreach ($cities as $c) {
            City::create($c);
        }
    }

    private function seedMedia(): void
    {
        if (Media::count() > 0) {
            return;
        }
        $media = [
            ['name' => 'hero-slide-1.jpg', 'file_name' => 'hero-slide-1.jpg', 'file_type' => 'image/jpeg', 'file_size' => 245000, 'path' => '/images/media/hero-slide-1.jpg', 'disk' => 'public', 'alt_text' => 'Summer collection hero banner'],
            ['name' => 'hero-slide-2.jpg', 'file_name' => 'hero-slide-2.jpg', 'file_type' => 'image/jpeg', 'file_size' => 312000, 'path' => '/images/media/hero-slide-2.jpg', 'disk' => 'public', 'alt_text' => 'Eid collection hero banner'],
            ['name' => 'logo.png', 'file_name' => 'logo.png', 'file_type' => 'image/png', 'file_size' => 45000, 'path' => '/images/media/logo.png', 'disk' => 'public', 'alt_text' => 'Rilito logo'],
        ];
        foreach ($media as $m) {
            Media::create($m);
        }
    }

    private function seedFlashSales(): void
    {
        if (FlashSale::count() > 0) {
            return;
        }
        FlashSale::create([
            'name' => 'Independence Day Sale',
            'type' => 'all',
            'start_date' => now()->subDays(3),
            'end_date' => now()->addDays(4),
            'active' => true,
        ]);
    }

    private function seedLiveChat(): void
    {
        if (LiveChat::count() > 0) {
            return;
        }
        $chats = [
            ['visitor_name' => 'Tanvir Ahmed', 'visitor_email' => 'tanvir@example.com', 'status' => 'active', 'last_message' => 'Do you have this in XL?', 'last_message_at' => now()->subMinutes(15)],
            ['visitor_name' => 'Sabbir Rahman', 'visitor_email' => 'sabbir@example.com', 'status' => 'active', 'last_message' => 'When will my order arrive?', 'last_message_at' => now()->subHours(2)],
            ['visitor_name' => 'Guest User', 'visitor_email' => null, 'status' => 'pending', 'last_message' => 'Need help with sizing', 'last_message_at' => now()->subMinutes(45)],
        ];
        foreach ($chats as $c) {
            $chat = LiveChat::create($c);
            LiveChatMessage::create([
                'live_chat_id' => $chat->id,
                'sender_type' => 'visitor',
                'message' => $chat->last_message,
                'read' => true,
            ]);
        }
    }

    private function seedSteadfasts(): void
    {
        if (Steadfast::count() > 0) {
            return;
        }
        $orders = Order::where('status', 'shipped')->take(5)->get();
        foreach ($orders as $o) {
            Steadfast::create([
                'order_id' => $o->oid,
                'consignment_id' => 'SF'.rand(100000, 999999),
                'tracking_code' => 'TRK'.strtoupper(substr(md5($o->oid), 0, 8)),
                'cod_amount' => (string) $o->total,
                'status' => 'in_transit',
                'delivery_area' => $o->city,
            ]);
        }
    }

    private function seedSmsGateways(): void
    {
        if (SmsGateway::count() > 0) {
            return;
        }
        SmsGateway::create([
            'name' => 'Default SMS Gateway',
            'driver' => 'http',
            'config' => ['api_url' => '', 'api_key' => '', 'sender_id' => 'RILITO'],
            'active' => false,
        ]);
    }

    private function seedBarcodeTemplates(): void
    {
        if (BarcodeTemplate::count() > 0) {
            return;
        }
        BarcodeTemplate::create([
            'name' => 'Standard Product Label',
            'type' => 'barcode',
            'width' => 200,
            'height' => 100,
            'font_size' => '12',
            'show_name' => true,
            'show_price' => true,
            'show_sku' => true,
            'show_barcode' => true,
            'active' => true,
        ]);
    }

    private function seedSettings(): void
    {
        $defaults = [
            'whatsapp_number' => '01611-773755',
            'whatsapp_message' => 'Hello Rilito! I need help with my order.',
            'whatsapp_enabled' => true,
            'custom_css' => '',
            'custom_js' => '',
            'custom_html' => '',
            'robots_txt' => "User-agent: *\nAllow: /\nDisallow: /admin/\nSitemap: https://rilito.com/sitemap.xml",
            'theme_active' => 'default',
        ];
        foreach ($defaults as $key => $value) {
            if (! Setting::where('key', $key)->exists()) {
                Setting::create(['key' => $key, 'value' => $value]);
            }
        }
    }
}
