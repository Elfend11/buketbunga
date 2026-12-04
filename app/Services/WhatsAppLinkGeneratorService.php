<?php

namespace App\Services;

use App\Models\BusinessSetting;
use App\Models\Product;

class WhatsAppLinkGeneratorService
{
    private function getDestinationPhone(): ?string
    {
        $phone = BusinessSetting::get('whatsapp_number');
        if (!$phone) {
            $phone = config('services.bloome.whatsapp_number');
        }
        if (!is_string($phone) || trim($phone) === '') {
            return null;
        }
        $phone = preg_replace('/[^0-9]/', '', trim($phone));
        if (!preg_match('/^[0-9]{8,15}$/', $phone)) {
            return null;
        }
        if (str_starts_with($phone, '0')) {
            return '62' . substr($phone, 1);
        }
        if (str_starts_with($phone, '8')) {
            return '62' . $phone;
        }
        return $phone;
    }

    public function generateCatalogOrderLink(Product $product, array $optionNames, array $addOnNames, float $estimatedTotal, ?string $note = null): ?string
    {
        $phone = $this->getDestinationPhone();
        if (!$phone) return null;

        $lines = [
            'Halo BLOOMÉ Samarinda!',
            '',
            'Saya tertarik dengan buket:',
            "*{$product->name}*",
            'Detail produk: ' . route('catalog.show', $product->slug),
            'Estimasi harga: Rp ' . number_format($estimatedTotal, 0, ',', '.'),
        ];
        if ($optionNames !== []) {
            $lines[] = 'Personalisasi:';
            foreach ($optionNames as $name) $lines[] = '- ' . $name;
        }
        if ($addOnNames !== []) {
            $lines[] = 'Add-on:';
            foreach ($addOnNames as $name) $lines[] = '- ' . $name;
        }
        if ($note) $lines[] = 'Catatan: ' . $note;
        $lines[] = '';
        $lines[] = 'Mohon konfirmasi ketersediaan dan harga akhir melalui WhatsApp. Terima kasih.';
        return 'https://wa.me/' . $phone . '?text=' . urlencode(implode("\n", $lines));
    }

    public function generateCustomConsultationLink(): ?string
    {
        $phone = $this->getDestinationPhone();
        if (!$phone) return null;
        $message = "Halo BLOOMÉ Samarinda!\n\n"
            . "Saya ingin berkonsultasi untuk rancangan buket custom.\n"
            . "Mohon bantu membahas desain, ketersediaan, dan estimasi harga.\n\nTerima kasih.";
        return 'https://wa.me/' . $phone . '?text=' . urlencode($message);
    }
}
