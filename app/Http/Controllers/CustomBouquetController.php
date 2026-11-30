<?php

namespace App\Http\Controllers;

use App\Services\WhatsAppLinkGeneratorService;

class CustomBouquetController extends Controller
{
    public function create(WhatsAppLinkGeneratorService $whatsapp)
    {
        $whatsappUrl = $whatsapp->generateCustomConsultationLink();
        return view('customer.custom.create', compact('whatsappUrl'));
    }
}
