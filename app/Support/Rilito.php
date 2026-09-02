<?php

namespace App\Support;

class Rilito
{
    public const WEBSITE_NAME = 'Rilito';
    public const SITE_URL = 'http://localhost:8000';
    public const HOTLINE = '01611-773755';
    public const SUPPORT_EMAIL = 'rilito.com@gmail.com';
    public const STORE_ADDRESS = 'Biswas Market, Bangabandhu Sarak Bylane, Gopalganj-8100';
    public const FACEBOOK_URL = 'https://www.facebook.com/profile.php?id=61581708810798';
    public const WHATSAPP_URL = 'https://wa.me/8801611773755';
    public const INSTAGRAM_URL = 'https://www.instagram.com/rilito.bd';
    public const TIKTOK_URL = 'https://www.tiktok.com/@rilito.com';
    public const YOUTUBE_URL = 'https://www.youtube.com/@rilito.bd';

    public const FREE_SHIPPING_THRESHOLD = 2000;
    public const SHIPPING_FEE = 100;
    public const EXPRESS_FEE = 80;
    public const PROMO_CODE = 'RILITO10';
    public const PROMO_DISCOUNT_PERCENT = 10;

    public const ORDER_STATUS_STEPS = [
        'Order Placed',
        'Confirmed',
        'Shipped',
        'Out for Delivery',
        'Delivered',
    ];

    public const DELIVERY_CITIES = [
        'Dhaka', 'Chattogram', 'Sylhet', 'Rajshahi', 'Khulna', 'Barishal', 'Rangpur', 'Mymensingh',
    ];

    public const CONTACT_SUBJECTS = [
        'Order query', 'Delivery & shipping', 'Exchange or return', 'Payment issue', 'Product question', 'Other',
    ];

    public const TRENDING_SEARCHES = [
        'Oversized Tee', 'Panjabi', 'Cargo Pants', 'Hoodie', 'Blazer',
    ];

    public const PAGE_SLUGS = ['about', 'privacy', 'terms', 'returns', 'delivery', 'booking'];

    public static function formatPrice(float $value): string
    {
        return '৳' . number_format((float) $value, 0, '.', ',');
    }
}
