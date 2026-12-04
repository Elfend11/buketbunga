<?php

namespace App\Http\Controllers;

use App\Models\BusinessSetting;
use App\Services\WhatsAppLinkGeneratorService;

class StaticPageController extends Controller
{
    /**
     * Halaman Profil & Kisah Florist BLOOMÉ
     * Task ID: ARC-006 / UX-023
     */
    public function about()
    {
        $contact = [
            'email' => config('services.bloome.contact_email'),
            'whatsapp_number' => '081545075771',
            'whatsapp_url' => 'https://wa.me/628154075771',
            'address' => 'Jl. Cipto Mangunkusumo, Simpang Tiga, Kec. Loa Janan Ilir, Kota Samarinda, Kalimantan Timur 75132',
        ];

        return view('customer.static.about', compact('contact'));
    }

    /**
     * Halaman Kontak, Peta Lokasi, Jam Operasional Toko Bunga
     * Task ID: ARC-006 / UX-024
     */
    public function contact(WhatsAppLinkGeneratorService $whatsapp)
    {
        $contact = [
            'address' => BusinessSetting::get('shop_address') ?: config('services.bloome.shop_address'),
            'hours' => BusinessSetting::get('operational_hours'),
            'email' => config('services.bloome.contact_email'),
            'whatsapp_url' => $whatsapp->generateCustomConsultationLink(),
        ];

        return view('customer.static.contact', compact('contact'));
    }
}

