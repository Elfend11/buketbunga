<?php

namespace Database\Seeders;

use App\Models\Category;
use App\Models\Product;
use App\Models\ProductImage;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class CatalogProductSeeder extends Seeder
{
    private const CATEGORY_NAME = 'Buket Bunga';
    private const CATEGORY_SLUG = 'buket-bunga';

    private const PRODUCTS = [
        [
            'name' => 'Buket Pita Kotak Pink',
            'slug' => 'buket-pita-kotak-pink',
            'price' => 190000,
            'description' => 'Buket bernuansa pink dengan pembungkus motif kotak dan pita merah.',
            'image_path' => 'bloome/buket-pita-kotak-pink.jpeg',
        ],
        [
            'name' => 'Buket Lily Burgundy',
            'slug' => 'buket-lily-burgundy',
            'price' => 275000,
            'description' => 'Rangkaian bunga pink dan burgundy dengan lily sebagai bunga utama.',
            'image_path' => 'bloome/buket-lily-burgundy.jpeg',
        ],
        [
            'name' => 'Buket Lily Pink',
            'slug' => 'buket-lily-pink',
            'price' => 215000,
            'description' => 'Buket lily dan mawar pink dengan pembungkus kotak-kotak.',
            'image_path' => 'bloome/buket-lily-pink.jpeg',
        ],
        [
            'name' => 'Buket Bunga Stand',
            'slug' => 'buket-bunga-stand',
            'price' => 300000,
            'description' => 'Rangkaian bunga pink pada stand berwarna emas.',
            'image_path' => 'bloome/buket-bunga-stand.jpeg',
        ],
        [
            'name' => 'Buket Baby Breath Pink',
            'slug' => 'buket-baby-breath-pink',
            'price' => 150000,
            'description' => 'Buket bunga kecil bernuansa pink dengan pita satin.',
            'image_path' => 'bloome/buket-baby-breath-pink.jpeg',
        ],
        [
            'name' => 'Buket Bunga Pita',
            'slug' => 'buket-bunga-pita',
            'price' => 165000,
            'description' => 'Kreasi bunga dari pita warna pink dengan hiasan pita burgundy.',
            'image_path' => 'bloome/buket-bunga-pita.jpeg',
        ],
    ];

    public function run(): void
    {
        foreach (self::PRODUCTS as $product) {
            if (!is_file(public_path('images/' . $product['image_path']))) {
                throw new RuntimeException('Gambar katalog tidak ditemukan: ' . $product['image_path']);
            }
        }

        DB::transaction(function (): void {
            $category = Category::query()
                ->where('slug', self::CATEGORY_SLUG)
                ->orWhere('name', self::CATEGORY_NAME)
                ->first();

            if ($category && ($category->slug !== self::CATEGORY_SLUG || $category->name !== self::CATEGORY_NAME)) {
                throw new RuntimeException('Kategori Buket Bunga sudah ada dengan identitas yang berbeda; impor dibatalkan.');
            }

            if (!$category) {
                $category = Category::create([
                    'name' => self::CATEGORY_NAME,
                    'slug' => self::CATEGORY_SLUG,
                    'description' => 'Koleksi buket bunga untuk berbagai momen istimewa.',
                    'is_active' => true,
                ]);
            }

            foreach (self::PRODUCTS as $attributes) {
                $existing = Product::query()
                    ->where('slug', $attributes['slug'])
                    ->orWhere('name', $attributes['name'])
                    ->first();

                if ($existing) {
                    if ($existing->slug !== $attributes['slug']) {
                        throw new RuntimeException(
                            'Nama produk katalog sudah digunakan dengan slug berbeda: ' . $attributes['name']
                        );
                    }

                    continue;
                }

                $product = Product::create([
                    'category_id' => $category->id,
                    'name' => $attributes['name'],
                    'slug' => $attributes['slug'],
                    'price' => $attributes['price'],
                    'price_confirmed' => false,
                    'description' => $attributes['description'],
                    'image_path' => $attributes['image_path'],
                    'is_available' => false,
                ]);

                ProductImage::create([
                    'product_id' => $product->id,
                    'image_path' => $attributes['image_path'],
                    'sort_order' => 0,
                    'is_primary' => true,
                ]);
            }
        });
    }
}
