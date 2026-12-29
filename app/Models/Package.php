<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

class Package extends Model
{
    protected $fillable = [
        'name',
        'description',
        'inclusions_text',
        'is_active',
        'sort_order',
    ];

    protected $casts = [
        'is_active' => 'boolean',
        'sort_order' => 'integer',
    ];

    public function tiers(): HasMany
    {
        return $this->hasMany(PackageTier::class)->orderBy('pax_count');
    }

    public function activeTiers(): HasMany
    {
        return $this->hasMany(PackageTier::class)->where('is_active', true)->orderBy('pax_count');
    }

    public function slug(): string
    {
        return Str::slug($this->name);
    }

    public function derivedCategory(): string
    {
        $lower = strtolower($this->name);
        if (str_contains($lower, 'street') || str_contains($lower, 'kakanin')) {
            return 'Filipino Favorites';
        }
        if (str_contains($lower, 'charcuterie') || str_contains($lower, 'cheese')) {
            return 'Charcuterie';
        }

        return 'Signature Grazing Sets';
    }

    /**
     * @return array<int, string>
     */
    public function inclusionsList(): array
    {
        $raw = trim((string) $this->inclusions_text);
        if ($raw === '') {
            return ['Curated artisanal grazing spread', 'Table styling & serving utensils'];
        }

        return array_values(array_filter(array_map('trim', preg_split('/[\r\n,;]+/', $raw) ?: [])));
    }

    /**
     * Resolve hero & gallery photos from public/assets/images/packages/<slug>/ with brand fallbacks.
     *
     * @return array{hero: string, gallery: array<int, string>, has_custom: bool}
     */
    public function resolveImages(int $fallbackIndex = 0): array
    {
        $slug = $this->slug();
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
            ];
        }

        $pool = [
            asset('assets/images/757665902_122180908688857549_5880551058234479526_n.jpg'),
            asset('assets/images/784351570_122184498842857549_8262113574241140221_n.jpg'),
            asset('assets/images/785080722_122184498818857549_540331355982003667_n.jpg'),
            asset('assets/images/778972730_122184408254857549_8574675546209530012_n.jpg'),
        ];

        $count = count($pool);
        $hero = $pool[$fallbackIndex % $count];
        $gallery = [];
        for ($i = 1; $i <= 3; $i++) {
            $gallery[] = $pool[($fallbackIndex + $i) % $count];
        }

        return [
            'hero' => $hero,
            'gallery' => $gallery,
            'has_custom' => false,
        ];
    }
}
