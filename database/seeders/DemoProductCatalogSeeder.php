<?php

namespace Database\Seeders;

use App\Models\Categorie;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class DemoProductCatalogSeeder extends Seeder
{
    private const TOTAL = 1000;
    private const PHOTO_PREFIX = 'demo-product-';
    private const DESCRIPTION_MARKER = '[RESTOPRO-DEMO-1000]';

    public function run(): void
    {
        $categories = Categorie::orderBy('id')->pluck('id')->all();

        if ($categories === []) {
            throw new RuntimeException('Ajoutez au moins une catégorie avant de créer le catalogue de démonstration.');
        }

        $bases = [
            'Poulet braisé', 'Poulet rôti', 'Poulet yassa', 'Poulet pané', 'Poulet curry',
            'Brochettes de bœuf', 'Bœuf sauté', 'Bœuf sauce tomate', 'Steak grillé', 'Hamburger maison',
            'Cheeseburger', 'Chawarma au poulet', 'Chawarma au bœuf', 'Sandwich merguez', 'Tacos au poulet',
            'Tacos au bœuf', 'Hot-dog maison', 'Nuggets de poulet', 'Poisson braisé', 'Poisson frit',
            'Filet de capitaine', 'Crevettes sautées', 'Riz au gras', 'Riz cantonais', 'Attiéké au poisson',
            'Frites maison', 'Alloco et poulet', 'Salade composée', 'Salade César', 'Pâtes carbonara',
            'Pâtes bolognaise', 'Lasagnes maison', 'Pizza Margherita', 'Pizza quatre fromages', 'Pizza royale',
            'Omelette garnie', 'Couscous aux légumes', 'Assiette végétarienne', 'Gratin de pommes de terre',
            'Beignets de banane', 'Crêpes maison', 'Gaufres dorées', 'Fondant au chocolat', 'Tarte aux pommes',
            'Salade de fruits frais', 'Jus de bissap', 'Jus de gingembre', 'Jus de mangue', 'Citronnade maison',
        ];

        $variants = [
            'recette classique', 'recette maison', 'signature du chef', 'portion individuelle',
            'grande portion', 'à partager', 'accompagnement salade', 'accompagnement frites',
            'accompagnement riz parfumé', 'sauce maison', 'sauce pimentée', 'sauce douce',
            'légèrement épicé', 'bien relevé', 'préparé minute', 'formule gourmande',
            'spécialité du jour', 'version premium', 'garniture du chef', 'à emporter',
        ];

        $existingPhotos = DB::table('produits')
            ->where('photo', 'like', self::PHOTO_PREFIX . '%.svg')
            ->pluck('photo')
            ->all();
        $existingNumbers = [];
        foreach ($existingPhotos as $photo) {
            if (preg_match('/^demo-product-(\d{4})\.svg$/', $photo, $matches)) {
                $existingNumbers[(int) $matches[1]] = true;
            }
        }

        $photoDirectory = public_path('produits');
        if (! is_dir($photoDirectory) && ! mkdir($photoDirectory, 0755, true) && ! is_dir($photoDirectory)) {
            throw new RuntimeException('Impossible de créer le dossier public/produits.');
        }

        $rows = [];
        $now = now();
        for ($number = 1; $number <= self::TOTAL; $number++) {
            $photo = self::PHOTO_PREFIX . str_pad((string) $number, 4, '0', STR_PAD_LEFT) . '.svg';
            $photoPath = $photoDirectory . DIRECTORY_SEPARATOR . $photo;

            if (! is_file($photoPath) && file_put_contents($photoPath, $this->makeIllustration($number)) === false) {
                throw new RuntimeException("Impossible de créer l'image {$photo}.");
            }

            if (isset($existingNumbers[$number])) {
                continue;
            }

            $base = $bases[($number - 1) % count($bases)];
            $variant = $variants[(intdiv($number - 1, count($bases))) % count($variants)];

            $rows[] = [
                'categorie_id' => $categories[($number - 1) % count($categories)],
                'nom' => sprintf('Démo %04d · %s · %s', $number, $base, $variant),
                'description' => self::DESCRIPTION_MARKER . ' Fiche fictive de démonstration. Produit indisponible tant qu’il n’a pas été validé.',
                'prix' => 500 + (($number * 137) % 7500),
                'photo' => $photo,
                'disponible' => false,
                'gerer_stock' => false,
                'ordre' => 10000 + $number,
                'created_at' => $now,
                'updated_at' => $now,
            ];
        }

        foreach (array_chunk($rows, 250) as $chunk) {
            DB::table('produits')->insert($chunk);
        }

        $this->command?->info(sprintf(
            '%d produits de démonstration prêts (%d nouveaux). Les produits existants ont été conservés.',
            self::TOTAL,
            count($rows),
        ));
    }

    private function makeIllustration(int $number): string
    {
        $hue = ($number * 47) % 360;
        $accentHue = ($hue + 48 + ($number % 35)) % 360;
        $seed = $number * 7919;
        $dots = '';

        for ($point = 0; $point < 9; $point++) {
            $x = 220 + (($seed + $point * 83) % 200);
            $y = 145 + (($seed + $point * 137) % 190);
            $radius = 8 + (($seed + $point * 17) % 13);
            $fill = $point % 3 === 0 ? "hsl({$accentHue} 76% 48%)" : ($point % 3 === 1 ? '#6b8d45' : '#e7b85d');
            $dots .= "<ellipse cx=\"{$x}\" cy=\"{$y}\" rx=\"{$radius}\" ry=\"" . ($radius * 0.68) . "\" fill=\"{$fill}\" transform=\"rotate(" . (($point * 19 + $number) % 90) . " {$x} {$y})\"/>";
        }

        $seedText = str_pad((string) $number, 4, '0', STR_PAD_LEFT);

        return <<<SVG
<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 640 480" role="img" aria-label="Illustration de plat {$seedText}">
 <defs>
  <linearGradient id="bg" x1="0" y1="0" x2="1" y2="1"><stop stop-color="hsl({$hue} 42% 91%)"/><stop offset="1" stop-color="hsl({$accentHue} 48% 78%)"/></linearGradient>
  <radialGradient id="plate" cx="42%" cy="32%"><stop stop-color="#fff"/><stop offset="1" stop-color="#eee9dd"/></radialGradient>
  <filter id="shadow" x="-30%" y="-30%" width="160%" height="170%"><feDropShadow dx="0" dy="13" stdDeviation="13" flood-color="#38281c" flood-opacity=".2"/></filter>
 </defs>
 <rect width="640" height="480" fill="url(#bg)"/>
 <circle cx="86" cy="76" r="50" fill="#fff" opacity=".19"/><circle cx="566" cy="410" r="78" fill="#fff" opacity=".16"/>
 <ellipse cx="320" cy="252" rx="190" ry="174" fill="#57402d" opacity=".16" transform="translate(0 10)"/>
 <ellipse cx="320" cy="240" rx="190" ry="174" fill="url(#plate)" filter="url(#shadow)"/>
 <ellipse cx="320" cy="240" rx="153" ry="139" fill="#f8f3e8" stroke="#ded6c8" stroke-width="3"/>
 <ellipse cx="320" cy="240" rx="127" ry="112" fill="hsl({$hue} 38% 85%)" opacity=".46"/>
 <g>{$dots}</g>
 <path d="M223 224c25-43 64-49 100-22 30 22 45 46 26 75-18 27-63 34-100 14-34-18-44-38-26-67z" fill="hsl({$hue} 68% 43%)" opacity=".88"/>
 <path d="M292 168c33-19 83-2 94 28 9 25-13 42-45 41-35-1-67-23-65-44 1-11 7-18 16-25z" fill="hsl({$accentHue} 78% 49%)" opacity=".8"/>
 <g fill="#527445"><path d="M390 270q32-44 52-18-18 31-52 18z"/><path d="M194 284q-24-36-43-14 11 26 43 14z"/><path d="M338 315q28-28 42-5-17 23-42 5z"/></g>
 <g fill="#fff" opacity=".5"><circle cx="274" cy="214" r="6"/><circle cx="357" cy="227" r="5"/><circle cx="292" cy="290" r="4"/><circle cx="382" cy="287" r="6"/></g>
 <text x="320" y="440" text-anchor="middle" fill="#55483b" opacity=".72" font-family="Arial,sans-serif" font-size="17" letter-spacing="4">RESTOPRO · {$seedText}</text>
</svg>
SVG;
    }
}
