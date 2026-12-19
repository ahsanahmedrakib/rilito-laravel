<?php

namespace App\Services;

use App\Models\Product;
use App\Models\Setting;
use App\Support\Rilito;

class SiteService
{
    public const IMG = 'https://images.unsplash.com/photo-%s?auto=format&fit=crop&w=900&q=80';

    public static function img(string $id): string
    {
        return sprintf(self::IMG, $id);
    }

    public static function defaults(): array
    {
        return [
            'qrImage' => '',
            'paymentNumber' => '01611-773755',
            'paymentNote' => 'Send to this number and keep the transaction ID.',
            'shippingFee' => Rilito::SHIPPING_FEE,
            'freeShippingThreshold' => Rilito::FREE_SHIPPING_THRESHOLD,
            'taxRate' => 0,
            'marqueeTexts' => [
                'FREE DELIVERY ON ORDERS OVER ৳2,000',
                'FLAT 40% OFF SELECTED STYLES — SALE NOW LIVE',
                'CASH ON DELIVERY ACROSS BANGLADESH',
                '7-DAY EASY EXCHANGE ON ALL ORDERS',
            ],
            'heroSlides' => self::defaultHeroSlides(),
            'homeValues' => self::defaultHomeValues(),
            'testimonials' => self::defaultTestimonials(),
            'editorialBanner' => self::defaultEditorialBanner(),
            'blogPosts' => [],
            'pageContents' => [],
            'faqs' => self::defaultFaqs(),
            'newsletter' => [
                'title' => 'Get 10% Off Your First Order',
                'subtitle' => 'Join the Rilito insider list — early access to drops, private sales and styling tips. No spam, ever.',
                'placeholder' => 'Enter your email address',
                'buttonLabel' => 'Subscribe',
                'codeIntro' => 'Use code',
                'codeValue' => 'RILITO10',
                'codeOutro' => 'at checkout',
            ],
        ];
    }

    public static function defaultHeroSlides(): array
    {
        return [
            ['id' => 'slide-tshirts', 'image' => self::img('1523381210434-271e8be1f52b'), 'eyebrow' => 'New Season · Street & Classic', 'title' => 'Wear The Moment', 'subtitle' => 'Heavyweight tees, sharp shirts and relaxed fits — cut for the way you actually dress.', 'cta' => ['href' => '/category/t-shirts', 'label' => 'Shop T-Shirts'], 'order' => 1, 'active' => true],
            ['id' => 'slide-panjabi', 'image' => self::img('1506629082955-511b1aa562c8'), 'eyebrow' => 'Panjabi · Eid & Beyond', 'title' => 'Elegance In Every Thread', 'subtitle' => 'From classic cotton to intricate embroidery, find the panjabi that carries the occasion.', 'cta' => ['href' => '/category/panjabi', 'label' => 'Explore Panjabi'], 'order' => 2, 'active' => true],
            ['id' => 'slide-winter', 'image' => self::img('1434389677669-e08b4cac3105'), 'eyebrow' => 'Winter Drop · Up to 40% Off', 'title' => 'Bundle Up In Style', 'subtitle' => 'Quilted bombers, puffer jackets and cosy knits that handle the cold without hiding your look.', 'cta' => ['href' => '/category/winter', 'label' => 'Shop Winter'], 'order' => 3, 'active' => true],
        ];
    }

    public static function defaultHomeValues(): array
    {
        return [
            ['icon' => 'truck', 'title' => 'Fast Nationwide Delivery', 'text' => '1-3 days inside Dhaka. Free on orders over ৳2,000.'],
            ['icon' => 'cash', 'title' => 'Cash on Delivery', 'text' => 'Inspect your parcel, then pay. Simple and safe.'],
            ['icon' => 'refresh', 'title' => '7-Day Easy Exchange', 'text' => 'Wrong size? We swap it for free within a week.'],
            ['icon' => 'shield', 'title' => '100% Authentic', 'text' => 'Every stitch quality-checked before it ships.'],
        ];
    }

    public static function defaultTestimonials(): array
    {
        return [
            ['name' => 'Tanvir Ahmed', 'role' => 'Verified buyer · T-Shirts', 'text' => 'The oversized tee is better than imported brands at twice the price. Wash after wash, the collar stays perfect.', 'initials' => 'TA'],
            ['name' => 'Sabbir Rahman', 'role' => 'Verified buyer · Panjabi', 'text' => 'Bought the Katkono panjabi for Eid. The cut, the fabric, the fit — I got more compliments than I could count.', 'initials' => 'SR'],
            ['name' => 'Nafis Islam', 'role' => 'Verified buyer · Winter', 'text' => 'Quilted bomber arrived in 2 days, COD. Warm, sharp, and the size guide was spot on. Already ordered the puffer.', 'initials' => 'NI'],
        ];
    }

    public static function defaultEditorialBanner(): array
    {
        return [
            'eyebrow' => 'The Rilito Edit',
            'title' => "From Eid Day To\nEveryday",
            'subtitle' => 'Panjabi that moves from the prayer mat to the family photo without missing a beat. Classic cottons for the midday sun, silk blends for the evening sessions.',
            'image' => self::img('1490481651871-ab68de25d43d'),
            'primaryCta' => ['label' => 'Shop Panjabi', 'href' => '/category/panjabi'],
            'secondaryCta' => ['label' => 'View Combo Packs', 'href' => '/products?category=combo'],
        ];
    }

    public static function defaultFaqs(): array
    {
        return [
            ['question' => 'How long does delivery take?', 'answer' => "Inside Dhaka you can expect delivery in 1-3 working days. Outside Dhaka it takes 2-5 working days depending on the courier's route. We send the tracking ID by SMS the moment your parcel ships."],
            ['question' => 'Do you support Cash on Delivery?', 'answer' => 'Yes. We support Cash on Delivery across Bangladesh as well as bKash / Nagad payment before dispatch. Most customers choose COD; just have the exact amount ready for the courier.'],
            ['question' => 'What is your return and exchange policy?', 'answer' => "Unworn, tagged items can be exchanged within 7 days of delivery. For size swaps we cover the return shipping. Exchange is subject to stock availability, and we'll confirm before you send anything back."],
            ['question' => 'How can I track my order?', 'answer' => 'Use the Track Order page with your 10-digit order ID (e.g. RIL-ABC123). The page shows a live status timeline from order placed to delivered.'],
            ['question' => 'Can I check product quality before paying?', 'answer' => 'Absolutely. If you choose COD, you are welcome to inspect the parcel in front of the delivery personnel before making payment. We never cut corners on packaging precisely so you can check safely.'],
            ['question' => 'Are sizes international or local?', 'answer' => 'Our sizes follow standard Bangladeshi fitting, which is generous compared to European sizing. Each product page includes a size guide in the description, and our team can advise via our hotline or WhatsApp.'],
        ];
    }

    public static function setting(string $key, mixed $fallback = null): mixed
    {
        try {
            $doc = Setting::where('key', $key)->first();

            return $doc ? $doc->value : ($fallback ?? self::defaults()[$key] ?? null);
        } catch (\Throwable $e) {
            return $fallback ?? self::defaults()[$key] ?? null;
        }
    }

    public static function settings(): array
    {
        $d = self::defaults();
        $out = [];
        foreach (array_keys($d) as $key) {
            $out[$key] = self::setting($key, $d[$key]);
        }

        return $out;
    }

    public static function couponDiscount(array $coupons, string $code, float $subtotal): float
    {
        $code = strtoupper(trim($code));
        foreach ($coupons as $c) {
            if (! ($c['active'] ?? false)) {
                continue;
            }
            if (strtoupper($c['code']) !== $code) {
                continue;
            }
            if (($c['type'] ?? '') === 'percent') {
                return round($subtotal * ($c['value'] / 100));
            }

            return min((float) $c['value'], $subtotal);
        }

        return 0;
    }

    public static function searchProducts(string $query): array
    {
        $q = strtolower(trim($query));
        if ($q === '') {
            return [];
        }
        try {
            $products = Product::where('deleted', false)->get();
        } catch (\Throwable $e) {
            return [];
        }
        $tokens = preg_split('/\s+/', $q);

        return $products->filter(function ($p) use ($tokens) {
            $haystack = strtolower(implode(' ', array_merge(
                [$p->name, $p->description],
                (array) $p->tags,
                [$p->category]
            )));
            foreach ($tokens as $token) {
                if (! str_contains($haystack, $token)) {
                    return false;
                }
            }

            return true;
        })->values()->map(fn ($p) => $p->toProductArray())->all();
    }
}
