<?php

namespace App\Http\Controllers;

use App\Models\BusinessSetting;
use App\Services\CatalogPhotoService;
use App\Services\WhatsAppLinkGeneratorService;

class StaticPageController extends Controller
{
    /**
     * Halaman Profil & Kisah Florist BLOOMÉ
     * Task ID: ARC-006 / UX-023
     * Catatan: Informasi dan tautan WhatsApp owner pada halaman ini dipertahankan sesuai keputusan pemilik.
     */
    public function about(WhatsAppLinkGeneratorService $whatsapp, CatalogPhotoService $catalogPhotoService)
    {
        $contact = [
            'email' => config('services.bloome.contact_email'),
            'whatsapp_number' => $whatsapp->getConfiguredNumber(),
            'whatsapp_url' => $whatsapp->generateCustomConsultationLink(),
            'address' => 'Jl. Cipto Mangunkusumo, Simpang Tiga, Kec. Loa Janan Ilir, Kota Samarinda, Kalimantan Timur 75132',
        ];

        $photoSlides = $catalogPhotoService->slides(5);

        return view('customer.static.about', compact('contact', 'photoSlides'));
    }

    /**
     * Halaman Kontak, Lokasi, dan Arah Chat Pemesanan BLOOMÉ
     * Task ID: ARC-006 / UX-024
     */
    public function contact(WhatsAppLinkGeneratorService $whatsapp)
    {
        $contact = [
            'address' => BusinessSetting::get('shop_address') ?: config('services.bloome.shop_address'),
            'hours' => BusinessSetting::get('operational_hours'),
            'email' => config('services.bloome.contact_email'),
            'whatsapp_number' => $whatsapp->getConfiguredNumber(),
            'whatsapp_url' => $whatsapp->generateCustomConsultationLink(),
            'chat_url' => route('chat.start'),
        ];

        return view('customer.static.contact', compact('contact'));
    }
}
