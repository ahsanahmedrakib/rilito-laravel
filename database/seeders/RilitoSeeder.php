<?php

namespace Database\Seeders;

use App\Models\Admin;
use App\Models\Category;
use App\Models\Coupon;
use App\Models\Product;
use App\Models\Review;
use App\Models\Setting;
use Illuminate\Database\Seeder;

class RilitoSeeder extends Seeder
{
    public const IMG = 'https://images.unsplash.com/photo-%s?auto=format&fit=crop&w=900&q=80';

    public function run(): void
    {
        $this->seedAdmin();
        $this->seedCategories();
        $this->seedProducts();
        $this->seedCoupons();
        $this->seedSettings();
        $this->seedReviews();
    }

    private function seedAdmin(): void
    {
        $email = env('DEFAULT_ADMIN_EMAIL', 'rilito@gmail.com');
        $password = env('DEFAULT_ADMIN_PASSWORD', 'Admin@12345');
        if (! Admin::where('email', $email)->exists()) {
            Admin::create([
                'name' => 'Super Admin',
                'email' => $email,
                'password_hash' => Admin::hashPassword($password),
                'role' => 'superadmin',
            ]);
        }
    }

    private function categories(): array
    {
        return [
            ['slug' => 't-shirts', 'name' => 'T-Shirt', 'tagline' => 'Daily essentials with a bold print', 'image' => $this->img('1523381210434-271e8be1f52b'), 'accent' => '#18181b'],
            ['slug' => 'panjabi', 'name' => 'Panjabi', 'tagline' => 'Elegant wear for every occasion', 'image' => $this->img('1506629082955-511b1aa562c8'), 'accent' => '#0f766e'],
            ['slug' => 'shirts', 'name' => 'Shirt', 'tagline' => 'Crisp fits from desk to dinner', 'image' => $this->img('1591047139829-d91aecb6caea'), 'accent' => '#0369a1'],
            ['slug' => 'pants', 'name' => 'Pants', 'tagline' => 'Everyday bottoms that hold their shape', 'image' => $this->img('1542272604-787c3835535d'), 'accent' => '#b45309'],
            ['slug' => 'winter', 'name' => 'Winter Fashion', 'tagline' => 'Stay warm without losing the style', 'image' => $this->img('1434389677669-e08b4cac3105'), 'accent' => '#334155'],
            ['slug' => 'footwear', 'name' => 'Footwear', 'tagline' => 'Step out in comfort and confidence', 'image' => $this->img('1523275335684-37898b6baf30'), 'accent' => '#44403c'],
            ['slug' => 'accessories', 'name' => 'Accessories', 'tagline' => 'The finishing touches that complete you', 'image' => $this->img('1495385794356-15371f348c31'), 'accent' => '#3f3f46'],
            ['slug' => 'active', 'name' => 'Active Wear', 'tagline' => 'Train hard, look sharp', 'image' => $this->img('1556905055-8f358a7a47b2'), 'accent' => '#047857'],
            ['slug' => 'combo', 'name' => 'Combo Pack', 'tagline' => 'Curated sets, smarter prices', 'image' => $this->img('1490481651871-ab68de25d43d'), 'accent' => '#a21caf'],
            ['slug' => 'blazer', 'name' => 'Blazer', 'tagline' => 'Sharp shoulder lines for big moments', 'image' => $this->img('1552374196-c4e7ffc6e126'), 'accent' => '#3730a3'],
        ];
    }

    private function seedCategories(): void
    {
        if (Category::count() > 0) {
            return;
        }
        foreach ($this->categories() as $c) {
            Category::create($c);
        }
    }

    public static function img(string $id): string
    {
        return sprintf(self::IMG, $id);
    }

    private function products(): array
    {
        $img = fn (string $id) => $this->img($id);
        $filter = function (array $sources) {
            $result = [];
            foreach ($sources as $s) {
                if (str_contains($s, '1490578474895') || str_contains($s, '1473966968600')
                    || str_contains($s, '1542393545') || str_contains($s, '1576871337622')
                    || str_contains($s, '1542291026') || str_contains($s, '1525966222134')
                    || str_contains($s, '1549298916') || str_contains($s, '1552902865')
                    || str_contains($s, '1553062407') || str_contains($s, '1620577507766')) {
                    continue;
                }
                $result[] = $s;
            }

            return $result;
        };

        return [
            [
                'pid' => 'p-001', 'sku' => 'RIL-P001', 'slug' => 'oversized-graphic-tee-noir',
                'name' => 'Oversized Graphic Tee Noir', 'category' => 't-shirts', 'price' => 890, 'sale_price' => 650,
                'images' => $filter([$img('1576566588028-4147f3842f27'), $img('1578587018452-892bacefd3f2')]),
                'description' => 'A heavyweight, boxy-fit tee with a hand-printed graphic. Cut loose through the body for that effortless streetwear drape. 220 GSM combed cotton feels premium against the skin and holds its shape wash after wash.',
                'details' => ['220 GSM combed cotton', 'Oversized / boxy fit', 'Pre-shrunk & colour-fast', 'Hand-printed graphic'],
                'sizes' => ['S', 'M', 'L', 'XL', 'XXL'],
                'colors' => [['name' => 'Black', 'hex' => '#111318'], ['name' => 'Charcoal', 'hex' => '#3a3d44'], ['name' => 'White', 'hex' => '#f4f4f4']],
                'tags' => ['oversized', 'graphic', 'streetwear'], 'rating' => 4.8, 'review_count' => 214, 'stock' => 48,
                'is_best_seller' => true, 'is_new' => true, 'featured' => true,
            ],
            [
                'pid' => 'p-002', 'sku' => 'RIL-P002', 'slug' => 'essential-crew-neck-tee',
                'name' => 'Essential Crew Neck Tee', 'category' => 't-shirts', 'price' => 690, 'sale_price' => null,
                'images' => $filter([$img('1596755094514-f87e34085b2c'), $img('1583743814966-8936f5b7be1a')]),
                'description' => 'The no-brainer basic. A perfectly weighted crew neck tee in a regular fit that layers cleanly under anything. Reinforced collar keeps its shape, and the mineral-dyed jersey is soft from day one.',
                'details' => ['180 GSM jersey knit', 'Regular fit', 'Ribbed crew collar', 'Mineral dyed'],
                'sizes' => ['S', 'M', 'L', 'XL'],
                'colors' => [['name' => 'White', 'hex' => '#f4f4f4'], ['name' => 'Black', 'hex' => '#111318'], ['name' => 'Navy', 'hex' => '#1c2b47']],
                'tags' => ['basic', 'crew-neck'], 'rating' => 4.6, 'review_count' => 168, 'stock' => 76,
                'is_best_seller' => true, 'is_new' => false, 'featured' => true,
            ],
            [
                'pid' => 'p-003', 'sku' => 'RIL-P003', 'slug' => 'striped-polo-rib-tee',
                'name' => 'Striped Polo Rib Tee', 'category' => 't-shirts', 'price' => 790, 'sale_price' => 590,
                'images' => $filter([$img('1598033129183-c4f50c736f10'), $img('1620012253295-c15cc3e65df4')]),
                'description' => 'A modern take on the classic polo. Fine rib knit with contrast tipping on the collar and cuffs. Smarts up with jeans for lunch or works with shorts at the club.',
                'details' => ['Ribbed stretch knit', 'Slim-fit cut', 'Three-button placket', 'Contrast tipping'],
                'sizes' => ['M', 'L', 'XL'],
                'colors' => [['name' => 'Navy', 'hex' => '#1c2b47'], ['name' => 'Olive', 'hex' => '#5a5a3a'], ['name' => 'Wine', 'hex' => '#6d1f2e']],
                'tags' => ['polo', 'stripe'], 'rating' => 4.5, 'review_count' => 92, 'stock' => 34,
                'is_best_seller' => false, 'is_new' => true, 'featured' => true,
            ],
            [
                'pid' => 'p-004', 'sku' => 'RIL-P004', 'slug' => 'heavy-cotton-street-tee',
                'name' => 'Heavy Cotton Street Tee', 'category' => 't-shirts', 'price' => 850, 'sale_price' => null,
                'images' => $filter([$img('1618354691373-d851c5c3a990'), $img('1562157873-818bc0726f68')]),
                'description' => 'Built for comfort. A dense 240 GSM tee with a drop shoulder and a slightly cropped hem. The kind of shirt you reach for when the fit has to be right with zero effort.',
                'details' => ['240 GSM heavyweight cotton', 'Drop shoulder', 'Slightly cropped hem', 'Twin-needle stitching'],
                'sizes' => ['S', 'M', 'L', 'XL'],
                'colors' => [['name' => 'Cream', 'hex' => '#efe9df'], ['name' => 'Black', 'hex' => '#111318'], ['name' => 'Grey', 'hex' => '#8b8b8f']],
                'tags' => ['heavyweight', 'streetwear'], 'rating' => 4.7, 'review_count' => 131, 'stock' => 41,
                'is_best_seller' => true, 'is_new' => false, 'featured' => false,
            ],
            [
                'pid' => 'p-005', 'sku' => 'RIL-P005', 'slug' => 'boxy-logo-tee-white',
                'name' => 'Boxy Logo Tee White', 'category' => 't-shirts', 'price' => 750, 'sale_price' => null,
                'images' => $filter([$img('1622445275576-721325763afe'), $img('1567401893414-76b7b1e5a7a5')]),
                'description' => 'Clean, crisp and minimal. Boxy cut white tee with a tonal chest print. Tucked, untucked, layered — always looks considered.',
                'details' => ['200 GSM cotton', 'Boxy fit', 'Tonal chest print', 'Set-in sleeves'],
                'sizes' => ['S', 'M', 'L', 'XL', 'XXL'],
                'colors' => [['name' => 'White', 'hex' => '#f4f4f4']],
                'tags' => ['white', 'minimal', 'logo'], 'rating' => 4.4, 'review_count' => 57, 'stock' => 22,
                'is_best_seller' => false, 'is_new' => false, 'featured' => false,
            ],
            [
                'pid' => 'p-006', 'sku' => 'RIL-P006', 'slug' => 'rinse-denim-shirt',
                'name' => 'Rinse Wash Denim Shirt', 'category' => 'shirts', 'price' => 1450, 'sale_price' => 1150,
                'images' => $filter([$img('1624378439575-d8705ad7ae80'), $img('1571945153237-4929e783af4a')]),
                'description' => 'A mid-blue denim shirt with a soft rinse wash. Structured enough to wear open over a tee, smart enough to button up with tailored trousers.',
                'details' => ['12oz denim', 'Garment washed', 'Corozo buttons', 'Adjustable cuffs'],
                'sizes' => ['M', 'L', 'XL'],
                'colors' => [['name' => 'Mid Blue', 'hex' => '#3f5f8f']],
                'tags' => ['denim', 'casual shirt'], 'rating' => 4.6, 'review_count' => 84, 'stock' => 30,
                'is_best_seller' => true, 'is_new' => false, 'featured' => false,
            ],
            [
                'pid' => 'p-007', 'sku' => 'RIL-P007', 'slug' => 'oxford-business-shirt',
                'name' => 'Oxford Business Shirt', 'category' => 'shirts', 'price' => 1350, 'sale_price' => null,
                'images' => $filter([$img('1503342217505-b0a15ec3261c'), $img('1567401893414-76b7b1e5a7a5')]),
                'description' => 'The office workhorse. A classic oxford weave with a structured collar, single-cuff finish and a tailored fit that stays sharp under a blazer or on its own.',
                'details' => ['100% cotton oxford', 'Tailored fit', 'Multi-stitch construction', 'Wrinkle-resistant finish'],
                'sizes' => ['M', 'L', 'XL', 'XXL'],
                'colors' => [['name' => 'White', 'hex' => '#f4f4f4'], ['name' => 'Light Blue', 'hex' => '#b9c8dd']],
                'tags' => ['oxford', 'formal', 'office'], 'rating' => 4.7, 'review_count' => 143, 'stock' => 52,
                'is_best_seller' => true, 'is_new' => false, 'featured' => true,
            ],
            [
                'pid' => 'p-008', 'sku' => 'RIL-P008', 'slug' => 'linen-casual-shirt-sand',
                'name' => 'Linen Casual Shirt Sand', 'category' => 'shirts', 'price' => 1500, 'sale_price' => 1250,
                'images' => $filter([$img('1490578474895-699cd4e2cf59'), $img('1571945153237-4929e783af4a')]),
                'description' => 'Breezy linen that breathes through the hottest months. Relaxed camp-collar silhouette in a warm sand tone, finished with natural horn-look buttons.',
                'details' => ['100% linen blend', 'Camp collar', 'Relaxed fit', 'Breathable weave'],
                'sizes' => ['M', 'L', 'XL'],
                'colors' => [['name' => 'Sand', 'hex' => '#d9c6a5'], ['name' => 'Olive', 'hex' => '#5a5a3a']],
                'tags' => ['linen', 'summer'], 'rating' => 4.5, 'review_count' => 61, 'stock' => 27,
                'is_best_seller' => false, 'is_new' => false, 'featured' => false,
            ],
            [
                'pid' => 'p-009', 'sku' => 'RIL-P009', 'slug' => 'classic-cotton-panjabi',
                'name' => 'Classic Cotton Panjabi', 'category' => 'panjabi', 'price' => 1390, 'sale_price' => null,
                'images' => $filter([$img('1495385794356-15371f348c31'), $img('1506629082955-511b1aa562c8')]),
                'description' => 'A clean, elegant panjabi in breathable premium cotton. Mandarin collar with placket front — made for Eid morning, family dinners and everything in between.',
                'details' => ['Premium cotton', 'Mandarin collar', 'Side pockets', 'Straight cut'],
                'sizes' => ['M', 'L', 'XL', 'XXL'],
                'colors' => [['name' => 'Off White', 'hex' => '#efe9df'], ['name' => 'Sky', 'hex' => '#a6c4e2'], ['name' => 'Black', 'hex' => '#111318']],
                'tags' => ['panjabi', 'eid'], 'rating' => 4.8, 'review_count' => 205, 'stock' => 60,
                'is_best_seller' => true, 'is_new' => false, 'featured' => true,
            ],
            [
                'pid' => 'p-010', 'sku' => 'RIL-P010', 'slug' => 'embroidered-silk-panjabi',
                'name' => 'Embroidered Silk Panjabi', 'category' => 'panjabi', 'price' => 2990, 'sale_price' => 2490,
                'images' => $filter([$img('1539533018447-63fcce2678e3'), $img('1441986300917-64674bd600d8')]),
                'description' => 'Made for the big occasions. Soft-feel silk with a tonal embroidered motif down the placket and cuff. Universally flattering cut with a graceful drape.',
                'details' => ['Silk-blend fabric', 'Hand-embroidered motif', 'Shell buttons', 'Tailored fit'],
                'sizes' => ['M', 'L', 'XL', 'XXL'],
                'colors' => [['name' => 'Bottle Green', 'hex' => '#1f3b2a'], ['name' => 'Maroon', 'hex' => '#54121c'], ['name' => 'Champagne', 'hex' => '#e8dcc0']],
                'tags' => ['panjabi', 'premium', 'formal'], 'rating' => 4.9, 'review_count' => 118, 'stock' => 18,
                'is_best_seller' => false, 'is_new' => true, 'featured' => false,
            ],
            [
                'pid' => 'p-011', 'sku' => 'RIL-P011', 'slug' => 'katkono-semi-stiched-panjabi',
                'name' => 'Katkono Semi Stitched Panjabi', 'category' => 'panjabi', 'price' => 1790, 'sale_price' => 1490,
                'images' => $filter([$img('1434389677669-e08b4cac3105'), $img('1490481651871-ab68de25d43d')]),
                'description' => 'A designer-cut panjabi with katkono detailing at the chest. Body panels pre-tailored for a clean drape; a no-fuss piece that photographs beautifully.',
                'details' => ['Soft brushed fabric', 'Katkono chest detail', 'Semi stitched', 'Pre-shrunk'],
                'sizes' => ['M', 'L', 'XL'],
                'colors' => [['name' => 'Navy', 'hex' => '#1c2b47'], ['name' => 'Dust Rose', 'hex' => '#b08a7c']],
                'tags' => ['panjabi', 'katkono'], 'rating' => 4.6, 'review_count' => 73, 'stock' => 25,
                'is_best_seller' => false, 'is_new' => false, 'featured' => false,
            ],
            [
                'pid' => 'p-012', 'sku' => 'RIL-P012', 'slug' => 'thin-stripe-wedding-panjabi',
                'name' => 'Thin Stripe Wedding Panjabi', 'category' => 'panjabi', 'price' => 2590, 'sale_price' => null,
                'images' => $filter([$img('1441984904996-e0b6ba687e04'), $img('1506629082955-511b1aa562c8')]),
                'description' => 'A tonal pinstripe weave built for weddings. Structured shoulders, mother-of-pearl buttons and a placket that sits perfectly flat. Pair with a waistcoat to complete the look.',
                'details' => ['Tonal micro-stripe', 'Structured shoulders', 'Pearl buttons', 'Premium lining'],
                'sizes' => ['L', 'XL', 'XXL'],
                'colors' => [['name' => 'Ivory', 'hex' => '#f0ece2'], ['name' => 'Silver Grey', 'hex' => '#9a9a9e']],
                'tags' => ['wedding', 'premium panjabi'], 'rating' => 4.8, 'review_count' => 96, 'stock' => 15,
                'is_best_seller' => false, 'is_new' => true, 'featured' => true,
            ],
            [
                'pid' => 'p-013', 'sku' => 'RIL-P013', 'slug' => 'classic-slim-fit-jeans',
                'name' => 'Classic Slim Fit Jeans', 'category' => 'pants', 'price' => 1990, 'sale_price' => 1690,
                'images' => $filter([$img('1551028719-00167b16eac5'), $img('1512436991641-6745cdb1723f')]),
                'description' => 'A reliable mid-rise slim jean in rigid denim that breaks in beautifully. Rust-proof hardware, clean forked seams and just enough stretch to move with you.',
                'details' => ['98% cotton / 2% elastane', 'Mid-rise slim', 'Five-pocket', 'Washed indigo'],
                'sizes' => ['28', '30', '32', '34', '36'],
                'colors' => [['name' => 'Indigo', 'hex' => '#27407a']],
                'tags' => ['jeans', 'slim'], 'rating' => 4.7, 'review_count' => 260, 'stock' => 64,
                'is_best_seller' => true, 'is_new' => false, 'featured' => true,
            ],
            [
                'pid' => 'p-014', 'sku' => 'RIL-P014', 'slug' => 'multi-pocket-cargo-pants',
                'name' => 'Multi-Pocket Cargo Pants', 'category' => 'pants', 'price' => 1690, 'sale_price' => null,
                'images' => $filter([$img('1542272604-787c3835535d'), $img('1485462537746-965f33f7f6a7')]),
                'description' => 'Utility styling done properly — six pockets, a relaxed taper and a water-resistant twill. Wearable to class, on the train, or straight to a photo shoot.',
                'details' => ['Heavyweight twill', 'Six-pocket utility', 'Tapered leg', 'Water-resistant'],
                'sizes' => ['30', '32', '34', '36'],
                'colors' => [['name' => 'Black', 'hex' => '#111318'], ['name' => 'Khaki', 'hex' => '#8f8260'], ['name' => 'Camo', 'hex' => '#4a4f3a']],
                'tags' => ['cargo', 'utility'], 'rating' => 4.6, 'review_count' => 187, 'stock' => 55,
                'is_best_seller' => true, 'is_new' => false, 'featured' => false,
            ],
            [
                'pid' => 'p-015', 'sku' => 'RIL-P015', 'slug' => 'pleated-chino-trousers',
                'name' => 'Pleated Chino Trousers', 'category' => 'pants', 'price' => 1850, 'sale_price' => 1590,
                'images' => $filter([$img('1473966968600-fa801b869a1a'), $img('1506629082955-511b1aa562c8')]),
                'description' => 'Single-pleat front chinos with a tidy taper. Original pocketing, reinforced belt loops and a garment wash that keeps the drape soft while holding a crease.',
                'details' => ['Stretch cotton twill', 'Single pleat', 'Tapered leg', 'Garment washed'],
                'sizes' => ['30', '32', '34'],
                'colors' => [['name' => 'Stone', 'hex' => '#c4b8a4'], ['name' => 'Navy', 'hex' => '#1c2b47'], ['name' => 'Charcoal', 'hex' => '#3a3d44']],
                'tags' => ['chino', 'smart casual'], 'rating' => 4.5, 'review_count' => 74, 'stock' => 38,
                'is_best_seller' => false, 'is_new' => false, 'featured' => false,
            ],
            [
                'pid' => 'p-016', 'sku' => 'RIL-P016', 'slug' => 'tapered-jogger-pant',
                'name' => 'Tapered Jogger Pant', 'category' => 'pants', 'price' => 1290, 'sale_price' => 1090,
                'images' => $filter([$img('1556905055-8f358a7a47b2'), $img('1554568218-0f1715e72254')]),
                'description' => 'Dropped-crotch jogger with cinched ankles and oversized side pockets. Brushed fleece lining makes it the sweatpant you can actually wear out.',
                'details' => ['Brushed fleece', 'Dropped crotch', 'Cinched ankles', 'Hidden pockets'],
                'sizes' => ['S', 'M', 'L', 'XL'],
                'colors' => [['name' => 'Slate', 'hex' => '#4a4a55'], ['name' => 'Black', 'hex' => '#111318']],
                'tags' => ['jogger', 'streetwear'], 'rating' => 4.6, 'review_count' => 139, 'stock' => 47,
                'is_best_seller' => false, 'is_new' => false, 'featured' => false,
            ],
            [
                'pid' => 'p-017', 'sku' => 'RIL-P017', 'slug' => 'washed-black-straight-jeans',
                'name' => 'Washed Black Straight Jeans', 'category' => 'pants', 'price' => 2090, 'sale_price' => 1790,
                'images' => $filter([$img('1541099649105-f69ad21f3246'), $img('1485462537746-965f33f7f6a7')]),
                'description' => 'A straight-cut jean in a faded-wash black with subtle whiskering. Fits true through the thigh and loosens just enough below the knee. The everyday dark jean.',
                'details' => ['12.5oz comfort denim', 'Straight fit', 'Modern 5-pocket', 'Faded black wash'],
                'sizes' => ['30', '32', '34', '36'],
                'colors' => [['name' => 'Washed Black', 'hex' => '#2c2c31']],
                'tags' => ['jeans', 'black', 'straight'], 'rating' => 4.7, 'review_count' => 112, 'stock' => 42,
                'is_best_seller' => false, 'is_new' => true, 'featured' => false,
            ],
            [
                'pid' => 'p-018', 'sku' => 'RIL-P018', 'slug' => 'quilted-bomber-jacket',
                'name' => 'Quilted Bomber Jacket', 'category' => 'winter', 'price' => 2490, 'sale_price' => 1990,
                'images' => $filter([$img('1542393545-10f5cde2c810'), $img('1434389677669-e08b4cac3105')]),
                'description' => 'A padded quilt bomber with a matte shell that shrugs off the drizzle. Ribbed cuffs and hem trap warmth, and the two-way zip makes layering effortless.',
                'details' => ['Padded quilt shell', 'Water-repellent', 'Ribbed trims', 'Two-way zip'],
                'sizes' => ['M', 'L', 'XL', 'XXL'],
                'colors' => [['name' => 'Black', 'hex' => '#111318'], ['name' => 'Olive', 'hex' => '#5a5a3a']],
                'tags' => ['bomber', 'winter'], 'rating' => 4.7, 'review_count' => 156, 'stock' => 33,
                'is_best_seller' => true, 'is_new' => false, 'featured' => false,
            ],
            [
                'pid' => 'p-019', 'sku' => 'RIL-P019', 'slug' => 'hooded-puffer-jacket',
                'name' => 'Hooded Puffer Jacket', 'category' => 'winter', 'price' => 3590, 'sale_price' => 2990,
                'images' => $filter([$img('1611312449408-fcece27cdbb7'), $img('1543165796-5426273eaab3')]),
                'description' => 'Serious warmth for the cold months. Snug hood, channel-quilted body and a high collar that shrugs off windchill. Reversible zip so you can switch the look on the go.',
                'details' => ['Thermal padding', 'Detachable hood', 'Two-way zip', 'Wind-resistant shell'],
                'sizes' => ['M', 'L', 'XL', 'XXL'],
                'colors' => [['name' => 'Navy', 'hex' => '#1c2b47'], ['name' => 'Forest', 'hex' => '#2c4a34'], ['name' => 'Black', 'hex' => '#111318']],
                'tags' => ['puffer', 'winter'], 'rating' => 4.8, 'review_count' => 201, 'stock' => 28,
                'is_best_seller' => true, 'is_new' => false, 'featured' => true,
            ],
            [
                'pid' => 'p-020', 'sku' => 'RIL-P020', 'slug' => 'fine-knit-sweater',
                'name' => 'Fine Knit Crew Sweater', 'category' => 'winter', 'price' => 1650, 'sale_price' => 1390,
                'images' => $filter([$img('1576871337622-98d48d1cfc24'), $img('1434389677669-e08b4cac3105')]),
                'description' => 'A fine-gauge crew sweater that layers flat under a jacket. Merino-rich blend, clean cuffs and a drape that reads premium from a distance.',
                'details' => ['Merino blend', 'Fine gauge', 'Ribbed cuffs & hem', 'Anti-pill finish'],
                'sizes' => ['S', 'M', 'L', 'XL'],
                'colors' => [['name' => 'Camel', 'hex' => '#b8895a'], ['name' => 'Charcoal', 'hex' => '#3a3d44'], ['name' => 'Grey', 'hex' => '#8b8b8f']],
                'tags' => ['sweater', 'knitwear'], 'rating' => 4.6, 'review_count' => 89, 'stock' => 36,
                'is_best_seller' => false, 'is_new' => false, 'featured' => false,
            ],
            [
                'pid' => 'p-021', 'sku' => 'RIL-P021', 'slug' => 'varsity-letter-jacket',
                'name' => 'Varsity Letter Jacket', 'category' => 'winter', 'price' => 3290, 'sale_price' => 2790,
                'images' => $filter([$img('1611312449412-6cefac5dc3e4'), $img('1441986300917-64674bd600d8')]),
                'description' => 'Collegiate attitude in a wool-blend body with leather-look sleeves. Snap-front closure, applied letter graphic and a lining that\'s buttery smooth.',
                'details' => ['Wool-blend body', 'PU sleeve panels', 'Snap closure', 'Smooth lining'],
                'sizes' => ['M', 'L', 'XL'],
                'colors' => [['name' => 'Black / Red', 'hex' => '#111318'], ['name' => 'Navy / Cream', 'hex' => '#1c2b47']],
                'tags' => ['varsity', 'jacket'], 'rating' => 4.5, 'review_count' => 67, 'stock' => 19,
                'is_best_seller' => false, 'is_new' => true, 'featured' => false,
            ],
            [
                'pid' => 'p-022', 'sku' => 'RIL-P022', 'slug' => 'oversized-heathered-hoodie',
                'name' => 'Oversized Heathered Hoodie', 'category' => 'winter', 'price' => 1750, 'sale_price' => 1450,
                'images' => $filter([$img('1556821840-3a63f95609a7'), $img('1583743814966-8936f5b7be1a')]),
                'description' => 'The cosy heavyweight hoodie with a washed, lived-in feel. Double-lined hood, kangaroo pocket and a drop shoulder that nails the relaxed silhouette.',
                'details' => ['400 GSM fleece', 'Double-lined hood', 'Kangaroo pocket', 'Garment washed'],
                'sizes' => ['S', 'M', 'L', 'XL', 'XXL'],
                'colors' => [['name' => 'Heather Grey', 'hex' => '#9d9d9f'], ['name' => 'Black', 'hex' => '#111318'], ['name' => 'Moss', 'hex' => '#6b6b4c']],
                'tags' => ['hoodie', 'oversized'], 'rating' => 4.8, 'review_count' => 289, 'stock' => 58,
                'is_best_seller' => true, 'is_new' => false, 'featured' => true,
            ],
            [
                'pid' => 'p-023', 'sku' => 'RIL-P023', 'slug' => 'graphic-print-hoodie',
                'name' => 'Graphic Print Hoodie', 'category' => 'winter', 'price' => 1890, 'sale_price' => null,
                'images' => $filter([$img('1554568218-0f1715e72254'), $img('1593032465175-481ac7f401a0')]),
                'description' => 'A statement hoodie with a bold back print. Mid-weight fleece keeps it versatile for layering, with a boxy cut that photographs exactly right.',
                'details' => ['Mid-weight fleece', 'Bold back print', 'Boxy cut', 'Brushed interior'],
                'sizes' => ['M', 'L', 'XL'],
                'colors' => [['name' => 'Black', 'hex' => '#111318']],
                'tags' => ['hoodie', 'graphic'], 'rating' => 4.6, 'review_count' => 77, 'stock' => 31,
                'is_best_seller' => false, 'is_new' => false, 'featured' => false,
            ],
            [
                'pid' => 'p-024', 'sku' => 'RIL-P024', 'slug' => 'leather-derby-shoes',
                'name' => 'Leather Derby Shoes', 'category' => 'footwear', 'price' => 3490, 'sale_price' => 2890,
                'images' => $filter([$img('1507003211169-0a1dd7228f2d'), $img('1542291026-7eec264c27ff')]),
                'description' => 'Open-lacing derbys in genuine leather with a cushioned insole. Worn with suits, chinos or denim — a dress shoe that behaves like a regular one.',
                'details' => ['Genuine leather', 'Cushioned insole', 'Rubber sole', 'Open lacing'],
                'sizes' => ['40', '41', '42', '43', '44'],
                'colors' => [['name' => 'Black', 'hex' => '#111318']],
                'tags' => ['derby', 'leather', 'formal'], 'rating' => 4.7, 'review_count' => 92, 'stock' => 24,
                'is_best_seller' => false, 'is_new' => false, 'featured' => false,
            ],
            [
                'pid' => 'p-025', 'sku' => 'RIL-P025', 'slug' => 'low-top-canvas-sneakers',
                'name' => 'Low Top Canvas Sneakers', 'category' => 'footwear', 'price' => 1890, 'sale_price' => 1590,
                'images' => $filter([$img('1525966222134-fcfa99b8ae77'), $img('1523275335684-37898b6baf30')]),
                'description' => 'The everyday low-top in textured canvas with a vulcanised sole. Goes with literally everything you own — denim, joggers, shorts, all of it.',
                'details' => ['Textured canvas', 'Vulcanised rubber sole', 'Cotton laces', 'Padded collar'],
                'sizes' => ['39', '40', '41', '42', '43', '44'],
                'colors' => [['name' => 'White', 'hex' => '#f4f4f4'], ['name' => 'Black', 'hex' => '#111318']],
                'tags' => ['sneakers', 'canvas'], 'rating' => 4.6, 'review_count' => 148, 'stock' => 66,
                'is_best_seller' => true, 'is_new' => false, 'featured' => false,
            ],
            [
                'pid' => 'p-026', 'sku' => 'RIL-P026', 'slug' => 'retro-running-sneaker',
                'name' => 'Retro Running Sneaker', 'category' => 'footwear', 'price' => 2590, 'sale_price' => 2190,
                'images' => $filter([$img('1595950653106-6c9ebd614d3a'), $img('1542291026-7eec264c27ff')]),
                'description' => 'Chunky retro running silhouettes are back. Suede-and-mesh upper, EVA midsole and a gum-tinted outsole for grip on every surface.',
                'details' => ['Suede & mesh upper', 'EVA cushioning', 'Gum rubber outsole', 'Arch support'],
                'sizes' => ['40', '41', '42', '43'],
                'colors' => [['name' => 'Sand / Gum', 'hex' => '#c4b8a4'], ['name' => 'Navy / White', 'hex' => '#1c2b47']],
                'tags' => ['sneakers', 'retro'], 'rating' => 4.5, 'review_count' => 59, 'stock' => 29,
                'is_best_seller' => false, 'is_new' => true, 'featured' => false,
            ],
            [
                'pid' => 'p-027', 'sku' => 'RIL-P027', 'slug' => 'suede-loafer-slippers',
                'name' => 'Suede Loafer Slippers', 'category' => 'footwear', 'price' => 2290, 'sale_price' => null,
                'images' => $filter([$img('1549298916-b41d501d3772'), $img('1507003211169-0a1dd7228f2d')]),
                'description' => 'Slip-on loafers in soft suede with a subtle stacked heel. The smart-casual shortcut for Friday offices and evening plans alike.',
                'details' => ['Soft suede', 'Stacked heel', 'Leather lining', 'Flexible sole'],
                'sizes' => ['40', '41', '42', '43'],
                'colors' => [['name' => 'Tan', 'hex' => '#a97a42'], ['name' => 'Black', 'hex' => '#111318']],
                'tags' => ['loafer', 'suede'], 'rating' => 4.4, 'review_count' => 48, 'stock' => 21,
                'is_best_seller' => false, 'is_new' => false, 'featured' => false,
            ],
            [
                'pid' => 'p-028', 'sku' => 'RIL-P028', 'slug' => 'dry-fit-gym-tee',
                'name' => 'Dry-Fit Gym Tee', 'category' => 'active', 'price' => 890, 'sale_price' => 690,
                'images' => $filter([$img('1556905055-8f358a7a47b2'), $img('1523275335684-37898b6baf30')]),
                'description' => 'Sweat-wicking training tee with flatlock seams that never chafe. Breathable side panels keep you cool through the last set.',
                'details' => ['Moisture-wicking', 'Flatlock seams', 'Mesh side panels', 'Anti-odour finish'],
                'sizes' => ['S', 'M', 'L', 'XL'],
                'colors' => [['name' => 'Black', 'hex' => '#111318'], ['name' => 'Volt', 'hex' => '#c8f042']],
                'tags' => ['gym', 'active'], 'rating' => 4.6, 'review_count' => 121, 'stock' => 70,
                'is_best_seller' => true, 'is_new' => false, 'featured' => false,
            ],
            [
                'pid' => 'p-029', 'sku' => 'RIL-P029', 'slug' => 'training-track-pants',
                'name' => 'Training Track Pants', 'category' => 'active', 'price' => 1190, 'sale_price' => null,
                'images' => $filter([$img('1552902865-b72c031ac5ea'), $img('1556905055-8f358a7a47b2')]),
                'description' => 'Four-way stretch track pants with zip ankles and a drawstring waist. Move freely through squats, sprints and everything between.',
                'details' => ['Four-way stretch', 'Zip ankles', 'Side zip pockets', 'Quick-dry'],
                'sizes' => ['S', 'M', 'L', 'XL'],
                'colors' => [['name' => 'Black', 'hex' => '#111318'], ['name' => 'Grey', 'hex' => '#8b8b8f']],
                'tags' => ['track', 'active'], 'rating' => 4.5, 'review_count' => 83, 'stock' => 44,
                'is_best_seller' => false, 'is_new' => false, 'featured' => false,
            ],
            [
                'pid' => 'p-030', 'sku' => 'RIL-P030', 'slug' => 'sports-jogging-shorts',
                'name' => 'Sports Jogging Shorts', 'category' => 'active', 'price' => 790, 'sale_price' => null,
                'images' => $filter([$img('1552902865-b72c031ac5ea'), $img('1523275335684-37898b6baf30')]),
                'description' => 'Lightweight training shorts with an inner liner and deep pockets. Built to survive the laundry cycle, season after season.',
                'details' => ['Lightweight fabric', 'Inner brief liner', 'Hidden phone pocket', 'Elastic waist'],
                'sizes' => ['S', 'M', 'L', 'XL'],
                'colors' => [['name' => 'Black', 'hex' => '#111318']],
                'tags' => ['shorts', 'gym'], 'rating' => 4.4, 'review_count' => 52, 'stock' => 39,
                'is_best_seller' => false, 'is_new' => false, 'featured' => false,
            ],
            [
                'pid' => 'p-031', 'sku' => 'RIL-P031', 'slug' => 'genuine-leather-belt',
                'name' => 'Genuine Leather Belt', 'category' => 'accessories', 'price' => 990, 'sale_price' => 790,
                'images' => $filter([$img('1618401471353-b98afee0b2eb'), $img('1524805444758-089113d48a6d')]),
                'description' => 'Full-grain leather belt with a brushed buckle. Cuts cleanly, ages beautifully, and goes with nearly every outfit you own.',
                'details' => ['Full-grain leather', 'Brushed metal buckle', 'Adjustable fit', 'Hand-finished edges'],
                'sizes' => ['One Size', '30-34', '34-38'],
                'colors' => [['name' => 'Brown', 'hex' => '#7a5230'], ['name' => 'Black', 'hex' => '#111318']],
                'tags' => ['belt', 'leather'], 'rating' => 4.6, 'review_count' => 88, 'stock' => 50,
                'is_best_seller' => true, 'is_new' => false, 'featured' => false,
            ],
            [
                'pid' => 'p-032', 'sku' => 'RIL-P032', 'slug' => 'weekender-duffle-bag',
                'name' => 'Weekender Duffle Bag', 'category' => 'accessories', 'price' => 2990, 'sale_price' => 2590,
                'images' => $filter([$img('1553062407-98eeb64c6a62'), $img('1495385794356-15371f348c31')]),
                'description' => 'A structured duffle that fits a weekend — or a full week if you pack smart. Durable canvas shell, padded shoulder strap and a separate shoe compartment.',
                'details' => ['Durable canvas', 'Padded straps', 'Shoe compartment', 'YKK zippers'],
                'sizes' => ['One Size'],
                'colors' => [['name' => 'Khaki', 'hex' => '#8f8260'], ['name' => 'Black', 'hex' => '#111318']],
                'tags' => ['bag', 'travel'], 'rating' => 4.8, 'review_count' => 64, 'stock' => 16,
                'is_best_seller' => false, 'is_new' => true, 'featured' => false,
            ],
            [
                'pid' => 'p-033', 'sku' => 'RIL-P033', 'slug' => 'analog-watch-olive',
                'name' => 'Analog Watch Olive', 'category' => 'accessories', 'price' => 1990, 'sale_price' => 1690,
                'images' => $filter([$img('1524805444758-089113d48a6d'), $img('1618401471353-b98afee0b2eb')]),
                'description' => 'Minimal dial, leather strap and 5ATM water resistance. Wears slim on the wrist and sharp under a cuff — the one-watch collection.',
                'details' => ['Japanese quartz movement', 'Genuine leather strap', '5ATM water resistance', '2-year warranty'],
                'sizes' => ['One Size'],
                'colors' => [['name' => 'Black Face', 'hex' => '#111318'], ['name' => 'White Face', 'hex' => '#f4f4f4']],
                'tags' => ['watch', 'accessory'], 'rating' => 4.7, 'review_count' => 102, 'stock' => 23,
                'is_best_seller' => false, 'is_new' => false, 'featured' => false,
            ],
            [
                'pid' => 'p-034', 'sku' => 'RIL-P034', 'slug' => 'pack-of-3-socks',
                'name' => 'Pack of 3 Breathable Socks', 'category' => 'accessories', 'price' => 390, 'sale_price' => null,
                'images' => $filter([$img('1620577507766-65538ccf17c4'), $img('1583743814966-8936f5b7be1a')]),
                'description' => 'Daily crew socks in a breathable cotton blend with arch support and cushioned heels. Three pairs, three neutral shades.',
                'details' => ['Cotton blend', 'Arch support', 'Cushioned heel', 'Machine washable'],
                'sizes' => ['39-42', '43-46'],
                'colors' => [['name' => 'Multi', 'hex' => '#6b6b6e']],
                'tags' => ['socks', 'essentials'], 'rating' => 4.5, 'review_count' => 71, 'stock' => 120,
                'is_best_seller' => false, 'is_new' => false, 'featured' => false,
            ],
            [
                'pid' => 'p-035', 'sku' => 'RIL-P035', 'slug' => 'slouch-beanie-cap',
                'name' => 'Slouch Beanie Cap', 'category' => 'accessories', 'price' => 690, 'sale_price' => 590,
                'images' => $filter([$img('1576871337622-98d48d1cfc24'), $img('1434389677669-e08b4cac3105')]),
                'description' => 'A chunky-knit slouch beanie with a soft brushed interior. Keeps the cold off without flattening your hair entirely.',
                'details' => ['Chunky acrylic knit', 'Brushed lining', 'Fold-over cuff', 'One size fits most'],
                'sizes' => ['One Size'],
                'colors' => [['name' => 'Cream', 'hex' => '#efe9df'], ['name' => 'Charcoal', 'hex' => '#3a3d44']],
                'tags' => ['beanie', 'winter accessory'], 'rating' => 4.4, 'review_count' => 39, 'stock' => 45,
                'is_best_seller' => false, 'is_new' => false, 'featured' => false,
            ],
            [
                'pid' => 'p-036', 'sku' => 'RIL-P036', 'slug' => 'slim-fit-black-blazer',
                'name' => 'Slim Fit Black Blazer', 'category' => 'blazer', 'price' => 4590, 'sale_price' => 3990,
                'images' => $filter([$img('1552374196-c4e7ffc6e126'), $img('1611312449412-6cefac5dc3e4')]),
                'description' => 'A sharply tailored black blazer with natural-shoulder construction. Structured but breathable — the answer to interviews, evening events and last-minute weddings.',
                'details' => ['Stretch-blend suiting', 'Notch lapels', 'Half-canvas shoulders', 'Three-button sleeve'],
                'sizes' => ['M', 'L', 'XL', 'XXL'],
                'colors' => [['name' => 'Black', 'hex' => '#111318']],
                'tags' => ['blazer', 'formal'], 'rating' => 4.8, 'review_count' => 87, 'stock' => 14,
                'is_best_seller' => true, 'is_new' => false, 'featured' => false,
            ],
            [
                'pid' => 'p-037', 'sku' => 'RIL-P037', 'slug' => 'checker-tailored-blazer',
                'name' => 'Checker Tailored Blazer', 'category' => 'blazer', 'price' => 4990, 'sale_price' => null,
                'images' => $filter([$img('1611312449408-fcece27cdbb7'), $img('1434389677669-e08b4cac3105')]),
                'description' => 'A subtle windowpane check woven through navy suiting. Peak lapels and a double vent finish that keeps its shape all day.',
                'details' => ['Suiting weave', 'Peak lapels', 'Double vent', 'Fully lined'],
                'sizes' => ['M', 'L', 'XL'],
                'colors' => [['name' => 'Navy Check', 'hex' => '#1c2b47']],
                'tags' => ['blazer', 'tailored'], 'rating' => 4.7, 'review_count' => 42, 'stock' => 11,
                'is_best_seller' => false, 'is_new' => true, 'featured' => false,
            ],
            [
                'pid' => 'p-038', 'sku' => 'RIL-P038', 'slug' => 'tee-plus-jogger-combo',
                'name' => 'Tee + Jogger Combo Set', 'category' => 'combo', 'price' => 1980, 'sale_price' => 1690,
                'images' => $filter([$img('1490481651871-ab68de25d43d'), $img('1441986300917-64674bd600d8')]),
                'description' => 'Our best-selling tee matched with the tapered jogger in matching tones. Curated for you so you never have to decide twice.',
                'details' => ['Matching set', '1x oversized tee', '1x tapered jogger', 'Coordinated palette'],
                'sizes' => ['M', 'L', 'XL'],
                'colors' => [['name' => 'Black Set', 'hex' => '#111318']],
                'tags' => ['combo', 'set'], 'rating' => 4.7, 'review_count' => 76, 'stock' => 26,
                'is_best_seller' => true, 'is_new' => false, 'featured' => false,
            ],
            [
                'pid' => 'p-039', 'sku' => 'RIL-P039', 'slug' => 'shirt-tie-office-combo',
                'name' => 'Shirt + Tie Office Combo', 'category' => 'combo', 'price' => 1890, 'sale_price' => 1590,
                'images' => $filter([$img('1591047139829-d91aecb6caea'), $img('1598033129183-c4f50c736f10')]),
                'description' => 'Crisp oxford shirt plus a tonal micro-pattern tie. The morning saves itself — grab it and go.',
                'details' => ['1x oxford shirt', '1x micro-pattern tie', 'Tailored fit', 'Gift-ready box'],
                'sizes' => ['M', 'L', 'XL'],
                'colors' => [['name' => 'White / Navy Tie', 'hex' => '#f4f4f4'], ['name' => 'Blue / Burgundy Tie', 'hex' => '#b9c8dd']],
                'tags' => ['combo', 'office'], 'rating' => 4.6, 'review_count' => 54, 'stock' => 22,
                'is_best_seller' => false, 'is_new' => false, 'featured' => false,
            ],
        ];
    }

    private function seedProducts(): void
    {
        if (Product::count() > 0) {
            return;
        }
        foreach ($this->products() as $p) {
            Product::create(array_merge($p, [
                'images' => $p['images'],
                'details' => $p['details'],
                'sizes' => $p['sizes'],
                'colors' => $p['colors'],
                'size_stock' => [],
                'size_guide_image' => '',
                'tags' => $p['tags'],
            ]));
        }
    }

    private function seedCoupons(): void
    {
        if (Coupon::count() > 0) {
            return;
        }
        Coupon::create(['code' => 'RILITO10', 'type' => 'percent', 'value' => 10, 'active' => true]);
    }

    private function seedSettings(): void
    {
        $heroSlides = [
            ['id' => 'slide-tshirts', 'image' => $this->img('1523381210434-271e8be1f52b'), 'eyebrow' => 'New Season · Street & Classic', 'title' => 'Wear The Moment', 'subtitle' => 'Heavyweight tees, sharp shirts and relaxed fits — cut for the way you actually dress.', 'cta' => ['href' => '/category/t-shirts', 'label' => 'Shop T-Shirts'], 'order' => 1, 'active' => true],
            ['id' => 'slide-panjabi', 'image' => $this->img('1506629082955-511b1aa562c8'), 'eyebrow' => 'Panjabi · Eid & Beyond', 'title' => 'Elegance In Every Thread', 'subtitle' => 'From classic cotton to intricate embroidery, find the panjabi that carries the occasion.', 'cta' => ['href' => '/category/panjabi', 'label' => 'Explore Panjabi'], 'order' => 2, 'active' => true],
            ['id' => 'slide-winter', 'image' => $this->img('1434389677669-e08b4cac3105'), 'eyebrow' => 'Winter Drop · Up to 40% Off', 'title' => 'Bundle Up In Style', 'subtitle' => 'Quilted bombers, puffer jackets and cosy knits that handle the cold without hiding your look.', 'cta' => ['href' => '/category/winter', 'label' => 'Shop Winter'], 'order' => 3, 'active' => true],
        ];

        $homeValues = [
            ['icon' => 'truck', 'title' => 'Fast Nationwide Delivery', 'text' => '1-3 days inside Dhaka. Free on orders over ৳2,000.'],
            ['icon' => 'cash', 'title' => 'Cash on Delivery', 'text' => 'Inspect your parcel, then pay. Simple and safe.'],
            ['icon' => 'refresh', 'title' => '7-Day Easy Exchange', 'text' => 'Wrong size? We swap it for free within a week.'],
            ['icon' => 'shield', 'title' => '100% Authentic', 'text' => 'Every stitch quality-checked before it ships.'],
        ];

        $testimonials = [
            ['name' => 'Tanvir Ahmed', 'role' => 'Verified buyer · T-Shirts', 'text' => 'The oversized tee is better than imported brands at twice the price. Wash after wash, the collar stays perfect.', 'initials' => 'TA'],
            ['name' => 'Sabbir Rahman', 'role' => 'Verified buyer · Panjabi', 'text' => 'Bought the Katkono panjabi for Eid. The cut, the fabric, the fit — I got more compliments than I could count.', 'initials' => 'SR'],
            ['name' => 'Nafis Islam', 'role' => 'Verified buyer · Winter', 'text' => 'Quilted bomber arrived in 2 days, COD. Warm, sharp, and the size guide was spot on. Already ordered the puffer.', 'initials' => 'NI'],
        ];

        $editorialBanner = [
            'eyebrow' => 'The Rilito Edit',
            'title' => "From Eid Day To\nEveryday",
            'subtitle' => 'Panjabi that moves from the prayer mat to the family photo without missing a beat. Classic cottons for the midday sun, silk blends for the evening sessions.',
            'image' => $this->img('1490481651871-ab68de25d43d'),
            'primaryCta' => ['label' => 'Shop Panjabi', 'href' => '/category/panjabi'],
            'secondaryCta' => ['label' => 'View Combo Packs', 'href' => '/products?category=combo'],
        ];

        $newsletter = [
            'title' => 'Get 10% Off Your First Order',
            'subtitle' => 'Join the Rilito insider list — early access to drops, private sales and styling tips. No spam, ever.',
            'placeholder' => 'Enter your email address',
            'buttonLabel' => 'Subscribe',
            'codeIntro' => 'Use code',
            'codeValue' => 'RILITO10',
            'codeOutro' => 'at checkout',
        ];

        $defaults = [
            'payment_method_bkash' => [
                'name' => 'bKash',
                'type' => 'bkash',
                'active' => true,
                // Simulated checkout until real bKash credentials are configured.
                'config' => ['test_mode' => true],
            ],
            'qrImage' => '',
            'paymentNumber' => '01611-773755',
            'paymentNote' => 'Send to this number and keep the transaction ID.',
            'shippingFee' => 100,
            'freeShippingThreshold' => 2000,
            'marqueeTexts' => [
                'FREE DELIVERY ON ORDERS OVER ৳2,000',
                'FLAT 40% OFF SELECTED STYLES — SALE NOW LIVE',
                'CASH ON DELIVERY ACROSS BANGLADESH',
                '7-DAY EASY EXCHANGE ON ALL ORDERS',
            ],
            'heroSlides' => $heroSlides,
            'homeValues' => $homeValues,
            'testimonials' => $testimonials,
            'editorialBanner' => $editorialBanner,
            'blogPosts' => BlogSeeder::posts(),
            'pageContents' => PageSeeder::contents(),
            'faqs' => $this->faqs(),
            'newsletter' => $newsletter,
        ];

        foreach ($defaults as $key => $value) {
            if (! Setting::where('key', $key)->exists()) {
                Setting::create(['key' => $key, 'value' => $value]);
            }
        }
    }

    private function faqs(): array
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

    private function seedReviews(): void
    {
        if (Review::count() > 0) {
            return;
        }
        $reviewData = [];
        $knownProducts = Product::where('deleted', false)->get();
        $stars = ['Excellent fit and quality', 'Better than expected', 'Great value for money', 'Exactly as pictured', 'Would buy again'];
        $bodies = ['Really impressed with the quality.', 'The fabric feels premium.', 'Fast delivery and great fit.', 'Colour matched the photos perfectly.', 'Highly recommend this brand.'];
        $names = ['Tanvir Ahmed', 'Sabbir Rahman', 'Nafis Islam', 'Rafiul Hasan', 'Mahir Chowdhury', 'Sajid Khan', 'Arif Islam', 'Farhan Ahmed'];
        $seed = 1;
        foreach ($knownProducts as $p) {
            $count = min($p->review_count, 5);
            for ($i = 0; $i < $count; $i++) {
                $reviewData[] = [
                    'rid' => 'r-'.str_pad((string) $seed, 4, '0', STR_PAD_LEFT),
                    'product_id' => $p->pid,
                    'product_name' => $p->name,
                    'author' => $names[(($seed + $i) % count($names))],
                    'rating' => $p->rating >= 4.7 ? 5 : 4,
                    'title' => $stars[$i % count($stars)],
                    'body' => $bodies[$i % count($bodies)],
                    'date' => now()->subDays($seed)->toISOString(),
                    'verified' => true,
                    'status' => 'approved',
                ];
                $seed++;
            }
        }
        foreach ($reviewData as $r) {
            Review::create($r);
        }
    }
}
