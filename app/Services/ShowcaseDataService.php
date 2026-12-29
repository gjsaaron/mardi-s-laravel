<?php

namespace App\Services;

use App\Models\SiteSetting;
use Illuminate\Support\Str;

class ShowcaseDataService
{
    public const EVENT_TYPES = [
        'Wedding',
        'Birthday',
        'Debut',
        'Christening / Baptism',
        'Corporate Event',
        'Bridal / Baby Shower',
        'Anniversary',
        'Intimate Gathering',
        'Other Celebration',
    ];

    /**
     * @return array<int, string>
     */
    public static function fallbackImages(): array
    {
        return [
            asset('assets/images/757665902_122180908688857549_5880551058234479526_n.jpg'),
            asset('assets/images/784351570_122184498842857549_8262113574241140221_n.jpg'),
            asset('assets/images/785080722_122184498818857549_540331355982003667_n.jpg'),
            asset('assets/images/778972730_122184408254857549_8574675546209530012_n.jpg'),
        ];
    }

    /**
     * Resolve hero + gallery photos for a package folder under public/assets/images/packages/<slug>/.
     *
     * @return array{hero:string, gallery:array<int, string>, has_custom:bool, slug:string}
     */
    public static function packageImages(string $packageName, int $index = 0): array
    {
        $slug = Str::slug($packageName);
        $dir = public_path('assets/images/packages/' . $slug);
        $custom = [];

        if ($slug !== '' && is_dir($dir)) {
            $files = glob($dir . '/*.{jpg,jpeg,png,webp,JPG,JPEG,PNG,WEBP}', GLOB_BRACE) ?: [];
            natcasesort($files);
            $heroFile = null;
            $others = [];
            foreach ($files as $file) {
                $base = pathinfo($file, PATHINFO_FILENAME);
                $url = asset('assets/images/packages/' . $slug . '/' . rawurlencode(basename($file)));
                if ($heroFile === null && strtolower($base) === 'hero') {
                    $heroFile = $url;
                } else {
                    $others[] = $url;
                }
            }
            $custom = $heroFile !== null ? array_merge([$heroFile], $others) : $others;
        }

        if (! empty($custom)) {
            return [
                'hero' => $custom[0],
                'gallery' => array_slice($custom, 1),
                'has_custom' => true,
                'slug' => $slug,
            ];
        }

        $pool = self::fallbackImages();
        $count = count($pool);
        $hero = $pool[$index % $count];
        $gallery = [];
        for ($i = 1; $i <= 3; $i++) {
            $gallery[] = $pool[($index + $i) % $count];
        }

        return [
            'hero' => $hero,
            'gallery' => $gallery,
            'has_custom' => false,
            'slug' => $slug,
        ];
    }

    public static function galleryItems(): array
    {
        return [
            [
                'id' => 'gal-1',
                'title' => 'Golden Hour Garden Wedding Graze',
                'category' => 'Weddings',
                'guests' => '80 guests',
                'caption' => '2.6m Grand Celebration Spread styled with eucalyptus, cream roses, and tiered acacia risers.',
                'image' => asset('assets/images/778972730_122184408254857549_8574675546209530012_n.jpg'),
            ],
            [
                'id' => 'gal-2',
                'title' => 'Intimate Condo Birthday Spread',
                'category' => 'Birthdays',
                'guests' => '20 guests',
                'caption' => 'Cozy Intimate Bliss Table featuring Brie, grapes, sourdough slices, and wildflower honey.',
                'image' => asset('assets/images/784351570_122184498842857549_8262113574241140221_n.jpg'),
            ],
            [
                'id' => 'gal-3',
                'title' => 'BGC Studio Brand Launch',
                'category' => 'Corporate',
                'guests' => '50 guests',
                'caption' => 'Clean buffet-style grazing table paired with individual bamboo grazing cups.',
                'image' => asset('assets/images/784617522_122184495818857549_3010024431426571628_n.jpg'),
            ],
            [
                'id' => 'gal-4',
                'title' => 'Rustic Barn Debut Cocktail Table',
                'category' => 'Weddings',
                'guests' => '65 guests',
                'caption' => 'Abundant cheese & charcuterie centerpiece with petite macarons and chocolate strawberries.',
                'image' => asset('assets/images/785080722_122184498818857549_540331355982003667_n.jpg'),
            ],
            [
                'id' => 'gal-5',
                'title' => 'Sunday Bridal Shower Brunch',
                'category' => 'Intimate',
                'guests' => '25 guests',
                'caption' => 'Fresh berries, mini croissants, whipped herb dip, and delicate floral accents.',
                'image' => asset('assets/images/786898999_122184498866857549_3169844674580341687_n.jpg'),
            ],
            [
                'id' => 'gal-6',
                'title' => 'Executive Year-End Mixer',
                'category' => 'Corporate',
                'guests' => '55 guests',
                'caption' => 'Savory sliders, pinwheels, artisanal cheeses, and crisp crackers for effortless mingling.',
                'image' => asset('assets/images/756745457_122180912120857549_345895924846754257_n.jpg'),
            ],
        ];
    }

    public static function homeHighlights(): array
    {
        return [
            [
                'icon' => 'bi-sliders2',
                'title' => 'Customizable Menus',
                'description' => 'Tailor cheeses, cold cuts, pork-free options, and add-ons to fit your celebration.',
            ],
            [
                'icon' => 'bi-gem',
                'title' => 'Fresh & Quality Ingredients',
                'description' => 'Hand-picked seasonal fruits, imported cheeses, and freshly baked breads.',
            ],
            [
                'icon' => 'bi-heart',
                'title' => 'Perfect for Any Occasion',
                'description' => 'Styled for weddings, birthdays, corporate mixers, and intimate home gatherings.',
            ],
            [
                'icon' => 'bi-calendar2-check',
                'title' => 'Professional Service',
                'description' => 'On-time setup, thoughtful styling, and effortless coordination from inquiry to event day.',
            ],
        ];
    }

    public static function testimonials(): array
    {
        return [
            [
                'name' => 'Camille & Marco Santos',
                'event' => 'Garden Wedding Cocktail Hour · 70 Guests',
                'quote' => 'Our guests could not stop taking photos of the Grand Celebration Spread before grabbing a plate. Everything tasted as fresh as it looked!',
            ],
            [
                'name' => 'Trisha Reyes',
                'event' => 'Corporate Product Launch · 45 Guests',
                'quote' => 'Booking took five minutes and the team arrived early to style our office lounge. The mini sliders and grazing cups were a huge hit.',
            ],
            [
                'name' => 'Paolo Mendoza',
                'event' => '30th Birthday Dinner · 20 Guests',
                'quote' => 'The Intimate Bliss Table turned our living room into a boutique bistro. Super responsive and accommodating with our nut-free request.',
            ],
        ];
    }

    public static function contactDetails(): array
    {
        $s = SiteSetting::current();

        return [
            'phone' => $s->contact_mobile ?: '+63 917 555 0148',
            'email' => $s->contact_email ?: 'hello@mardisbites.ph',
            'location' => $s->business_address ?: 'Real, Calamba, Laguna',
            'hours' => 'Monday – Sunday, 9:00 AM – 7:00 PM',
            'instagram' => '@mardisbitesandbliss',
        ];
    }

    public static function contactFaqs(): array
    {
        $s = SiteSetting::current();
        $prepDays = (int) $s->prep_lead_days;
        $dpPct = $s->downPaymentPercent();
        $balPct = max(0, 100 - $dpPct);

        return [
            [
                'id' => 'faq-lead-time',
                'question' => 'How early should I book my grazing table?',
                'answer' => "We recommend booking as early as possible. Minimum advance prep notice is {$prepDays} day(s) prior to your celebration.",
            ],
            [
                'id' => 'faq-payment',
                'question' => 'What are the payment terms and accepted methods?',
                'answer' => "A {$dpPct}% down payment secures your date and package. The remaining {$balPct}% balance is settled on or before your event day. We accept GCash, Maya, and Bank Transfer (BPI / BDO).",
            ],
            [
                'id' => 'faq-setup',
                'question' => 'How long does setup take on event day?',
                'answer' => 'Our styling team arrives 1.5 to 2 hours before your event start time. We only need a sturdy table (or we can coordinate table rental) in a cool, shaded area.',
            ],
            [
                'id' => 'faq-dietary',
                'question' => 'Can you accommodate pork-free, vegetarian, or allergy requests?',
                'answer' => 'Yes! You can list allergies and dietary preferences (such as pork-free, nut-free, or vegetarian) during Step 2 of the booking flow and we will customize your board accordingly.',
            ],
            [
                'id' => 'faq-area',
                'question' => 'Which areas do you deliver to?',
                'answer' => 'We are based in Real, Calamba, Laguna and serve Laguna, Cavite, Batangas, Rizal, and Metro Manila. Delivery and styling fees vary slightly for venues outside Calamba.',
            ],
        ];
    }
}
