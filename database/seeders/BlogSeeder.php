<?php

namespace Database\Seeders;

class BlogSeeder
{
    public static function img(string $id): string
    {
        return RilitoSeeder::img($id);
    }

    public static function posts(): array
    {
        $img = function (string $id) {
            return self::img($id);
        };

        return [
            [
                'slug' => 'how-to-pick-the-perfect-panjabi',
                'title' => "How to Pick the Perfect Panjabi for Eid",
                'excerpt' => 'Fabric weight, collar style and the ideal hem — the small decisions that decide whether your panjabi looks intentional or average.',
                'image' => $img('1506629082955-511b1aa562c8'),
                'date' => '2026-03-18',
                'author' => 'Rilito Style Desk',
                'category' => 'Style Guide',
                'readTime' => '5 min read',
                'content' => [
                    "Eid dressing comes down to a handful of choices that most people overthink and some never make at all. Start with occasion: the morning prayer call for a lightweight cotton weave, the family lunch for a structured shirt-collar panjabi, and the photo session for something with a little texture or embroidery.",
                    "Fabric weight matters more than the price tag. A 100% cotton panjabi breathes through a long day of guests and good food. Silk and silk-blends photograph beautifully and drape with more body, but they punish you under a blazing midday sun. Our advice: cotton if you will sweat, silk-blend if you will pose.",
                    "Collar shape is the silent detail everyone notices. The classic mandarin collar frames the face and sits cleanly under a waistcoat. A shirt collar reads western-smart and works for office Eid programmes. Stick to one detail that pops — a tonal motif, a katkono panel or a thin stripe — and keep everything else quiet.",
                    "Finally, fit. Panjabi cuts run from relaxed to slim; our Katkono and Semi Stitched lines are pre-tailored for a clean middle ground. Buy your true size, and if between sizes, size up for the longer Eid day. When the shoulders fit, everything else falls into place.",
                ],
            ],
            [
                'slug' => 'building-a-capsule-linen-wardrobe',
                'title' => 'Building a Capsule Wardrobe That Survives Dhaka Heat',
                'excerpt' => "Five pieces that cover 90% of a Dhaka summer — and the fabric rules you should never break.",
                'image' => $img('1567401893414-76b7b1e5a7a5'),
                'date' => '2026-04-02',
                'author' => 'Rilito Style Desk',
                'category' => 'Trends',
                'readTime' => '6 min read',
                'content' => [
                    "A capsule wardrobe is not about owning less — it is about owning pieces that do more. In Dhaka, that means commissioning your summer wardrobe around breathability, colour coordination and wash-and-wear resilience.",
                    "Start with the fabric rules. Linen and cotton drills breathe; heavy synthetics trap heat. Look for garment-washed finishes, which relax fibres before they reach your drawer so they resist shrinking and fading. A structured linen shirt in sand or light blue pairs with everything darker you own.",
                    "Build upward: two linen shirts, two heavyweight cotton tees, one pair of light-weight chinos and one dark tapered trouser. That is five pieces that generate dozens of outfits. Add the suede loafer or a pair of crisp canvas sneakers and you have the whole script.",
                    "Colour is the final lever. Keep neutrals as the backbone — sand, oat, stone, navy — and use olive as the adventurous accent. Dark bottoms make any top look intentional. Follow these rules and the heat becomes a styling constraint you solve, not a problem you tolerate.",
                ],
            ],
            [
                'slug' => 'why-oversized-tees-rule-streetwear',
                'title' => 'Why Oversized Tees Still Rule Streetwear',
                'excerpt' => "From boxy cuts to heavy GSM cotton — the anatomy of the perfect oversize tee and how to wear it without drowning.",
                'image' => $img('1620799140408-edc6dcb6d633'),
                'date' => '2026-05-10',
                'author' => 'Rilito Style Desk',
                'category' => 'Trends',
                'readTime' => '4 min read',
                'content' => [
                    "The oversized tee has survived every streetwear cycle since the '90s, and the reason is structural. A boxy cut built on heavy cotton does two things at once: it hangs off the shoulders instead of clinging, and it creates volume you can style deliberately rather than compensate for.",
                    "The fabric is everything. Look for 200 GSM and up — that weight lets the tee hold its shape instead of collapsing into a wrinkled sack by noon. Pre-shrunk, garment-washed cotton keeps the drape soft while the silhouette stays crisp.",
                    "Wearing it right is mostly about proportion. If the tee runs oversized, anchor it: tapered joggers or straight-leg jeans keep the lower half clean. Tuck the front hem for a dressier read, or let it fall fully for the weekend uniform. Keep the collar structured and sleeves at a length that still shows your arm.",
                    "Once you have the fit dialled, the oversized tee becomes the loudest basic you own — a graphic front or tonal chest print turns a five-piece wardrobe into a statement. That is the whole trick: a silhouette that does the work, leaving the print to do the talking.",
                ],
            ],
            [
                'slug' => 'winter-layering-the-rilito-way',
                'title' => 'Winter Layering, The Rilito Way',
                'excerpt' => "Hidden in plain sight: the three-layer system that keeps you warm in Dhaka's 'winter' without looking over-prepared.",
                'image' => $img('1434389677669-e08b4cac3105'),
                'date' => '2026-06-22',
                'author' => 'Rilito Style Desk',
                'category' => 'Style Guide',
                'readTime' => '5 min read',
                'content' => [
                    "Dhaka winter is a joke until it is not — and then it is a three-layer problem with a two-week window. The winning system is modular: a base that breathes, a middle that insulates, and an outer shell that blocks wind and drizzle.",
                    "Base layer: a heavyweight tee or slim knit you already own. The key is that it fits beneath everything else without bunching at the shoulder. Our 240 GSM tees are the hidden workhorse of this system.",
                    "Middle layer: the hoodie or fine-gauge sweater. This is where warmth concentrates, so choose the garment-washed fleece or merino blend. If the middle layer is bulky, drop the fit of the outer layer accordingly.",
                    "Outer layer: the shell. A quilted bomber deflects light rain and traps the warmth underneath; a puffer adds serious insulation for the genuinely cold week. Save the wool overcoat for the eve-of-climate occasions. Three layers, one system, and a reversible zip if you want two looks from one jacket.",
                ],
            ],
        ];
    }
}
