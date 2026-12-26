<?php

namespace Tests\Feature;

use App\Models\Categorie;
use App\Models\Produit;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ProductDefaultImageTest extends TestCase
{
    use RefreshDatabase;

    public function test_products_without_an_available_photo_use_the_deployed_default_image(): void
    {
        $category = Categorie::create(['nom' => 'Plats']);
        $withoutPhoto = Produit::create([
            'categorie_id' => $category->id,
            'nom' => 'Produit sans photo',
            'prix' => 500,
            'photo' => null,
        ]);
        $missingPhotoFile = Produit::create([
            'categorie_id' => $category->id,
            'nom' => 'Photo absente',
            'prix' => 500,
            'photo' => 'photo-non-presente.jpg',
        ]);

        $defaultImage = asset('images/default-product.svg');

        $this->assertFileExists(public_path('images/default-product.svg'));
        $this->assertSame($defaultImage, $withoutPhoto->photo_url);
        $this->assertSame($defaultImage, $missingPhotoFile->photo_url);
    }
}
