<?php

namespace App\Services;

use App\Contracts\ChatAssistantInterface;
use App\Models\AddOn;
use App\Models\BusinessSetting;
use App\Models\Category;
use App\Models\Conversation;
use App\Models\ConversationMessage;
use App\Models\PersonalizationOption;
use App\Models\Product;
use Illuminate\Support\Str;

class RuleBasedBloomAssistantService implements ChatAssistantInterface
{
    public const MENU_ITEMS = [
        ['key' => '1', 'action' => 'catalog', 'label' => '1. Lihat katalog dan pilih buket'],
        ['key' => '2', 'action' => 'custom', 'label' => '2. Pesan custom bouquet'],
        ['key' => '3', 'action' => 'consultation', 'label' => '3. Konsultasi atau tanya harga'],
        ['key' => '4', 'action' => 'owner', 'label' => '4. Chat langsung dengan owner'],
    ];

    public function __construct(private ChatMessagingService $messaging)
    {
    }

    public function sendWelcomeGreeting(Conversation $conversation): void
    {
        $this->messaging->createMessage($conversation, [
            'sender_type' => ConversationMessage::SENDER_ASSISTANT,
            'message_type' => ConversationMessage::TYPE_MENU,
            'body' => "Hai, selamat datang di BLOOMÉ 🌷\nAku Asisten BLOOMÉ. Aku siap membantu kamu menemukan buket yang paling cocok.\n\nKamu ingin melakukan apa hari ini?",
            'metadata' => [
                'assistant_name' => 'Asisten BLOOMÉ',
                'mode' => 'rule_based',
                'choices' => self::MENU_ITEMS,
            ],
        ]);

        $conversation->update(['bot_state' => 'main_menu']);
    }

    public function handleCustomerMessage(Conversation $conversation, string $message): bool
    {
        $normalized = mb_strtolower(trim($message));

        // Jika sudah terhubung dengan owner atau menunggu owner, asisten tidak menginterupsi kecuali diminta kembali ke menu.
        if (in_array($conversation->status, [Conversation::STATUS_OWNER_ACTIVE, Conversation::STATUS_WAITING_OWNER], true)) {
            if (in_array($normalized, ['menu', 'bantuan', 'asisten'], true)) {
                $this->sendMainMenuPrompt($conversation);
                return true;
            }
            return false;
        }

        $choice = $this->detectChoice($normalized);
        if ($choice !== null) {
            $this->handleMenuChoice($conversation, $choice);
            return true;
        }

        if ($this->looksLikeConsultationQuestion($normalized)) {
            $this->answerConsultationQuestion($conversation, $normalized);
            return true;
        }

        // Jika pertanyaan tidak dapat dijawab rule-based, arahkan secara jujur ke menu atau owner.
        $this->messaging->createMessage($conversation, [
            'sender_type' => ConversationMessage::SENDER_ASSISTANT,
            'message_type' => ConversationMessage::TYPE_MENU,
            'body' => "Terima kasih pesannya! Sebagai asisten berbasis panduan menu BLOOMÉ, aku belum dapat memastikan detail khusus dari pesan tersebut. Kamu bisa pilih salah satu menu di bawah atau langsung terhubung dengan owner ya 🌷",
            'metadata' => [
                'assistant_name' => 'Asisten BLOOMÉ',
                'choices' => self::MENU_ITEMS,
            ],
        ]);

        return true;
    }

    public function handleMenuChoice(Conversation $conversation, string $choice): void
    {
        $choice = match (mb_strtolower(trim($choice))) {
            '1', 'catalog', 'katalog' => 'catalog',
            '2', 'custom', 'custom_bouquet' => 'custom',
            '3', 'consultation', 'konsultasi', 'harga' => 'consultation',
            '4', 'owner', 'admin' => 'owner',
            default => 'menu',
        };

        match ($choice) {
            'catalog' => $this->respondWithCatalog($conversation),
            'custom' => $this->respondWithCustomBouquetPrompt($conversation),
            'consultation' => $this->respondWithConsultationOverview($conversation),
            'owner' => $this->handoffToOwner($conversation),
            default => $this->sendMainMenuPrompt($conversation),
        };
    }

    private function sendMainMenuPrompt(Conversation $conversation): void
    {
        $conversation->update(['bot_state' => 'main_menu']);

        $this->messaging->createMessage($conversation, [
            'sender_type' => ConversationMessage::SENDER_ASSISTANT,
            'message_type' => ConversationMessage::TYPE_MENU,
            'body' => 'Silakan pilih layanan yang kamu butuhkan hari ini:',
            'metadata' => [
                'assistant_name' => 'Asisten BLOOMÉ',
                'choices' => self::MENU_ITEMS,
            ],
        ]);
    }

    private function respondWithCatalog(Conversation $conversation): void
    {
        $conversation->update(['bot_state' => 'catalog_pick']);

        $products = Product::visibleInCatalog()
            ->with('category')
            ->latest()
            ->take(6)
            ->get();

        if ($products->isEmpty()) {
            $this->messaging->createMessage($conversation, [
                'sender_type' => ConversationMessage::SENDER_ASSISTANT,
                'message_type' => ConversationMessage::TYPE_MENU,
                'body' => 'Saat ini daftar produk aktif di database sedang diperbarui oleh pemilik BLOOMÉ. Kamu bisa memilih "Pesan custom bouquet" (2) atau "Chat langsung dengan owner" (4) untuk menanyakan buket yang tersedia.',
                'metadata' => [
                    'assistant_name' => 'Asisten BLOOMÉ',
                    'choices' => [
                        self::MENU_ITEMS[1],
                        self::MENU_ITEMS[3],
                    ],
                ],
            ]);
            return;
        }

        $this->messaging->createMessage($conversation, [
            'sender_type' => ConversationMessage::SENDER_ASSISTANT,
            'message_type' => ConversationMessage::TYPE_TEXT,
            'body' => 'Berikut rangkaian buket yang tersedia di katalog BLOOMÉ. Tekan "Pilih Buket" untuk langsung memasukkan ke draft pesanan atau "Lihat Detail" untuk memilih variasi & add-on:',
        ]);

        foreach ($products as $product) {
            $this->messaging->sendProductCard($conversation, $product, ConversationMessage::SENDER_ASSISTANT);
        }
    }

    private function respondWithCustomBouquetPrompt(Conversation $conversation): void
    {
        $conversation->update(['bot_state' => 'custom_form']);

        $this->messaging->createMessage($conversation, [
            'sender_type' => ConversationMessage::SENDER_ASSISTANT,
            'message_type' => ConversationMessage::TYPE_MENU,
            'body' => "Dengan senang hati! Untuk memesan custom bouquet, kamu dapat mengisi jenis bunga, tema warna, ukuran, estimasi budget, pesan kartu ucapan, dan catatan khusus melalui form Custom Bouquet.\n\nHasil pilihanmu akan langsung tampil sebagai ringkasan pesanan di chat ini agar bisa kamu konfirmasi atau ubah sebelum diteruskan ke owner.",
            'metadata' => [
                'assistant_name' => 'Asisten BLOOMÉ',
                'open_custom_panel' => true,
                'custom_page_url' => route('custom.create'),
                'choices' => [
                    ['key' => 'open_custom', 'action' => 'open_custom_modal', 'label' => 'Isi Form Custom Bouquet'],
                    self::MENU_ITEMS[3],
                ],
            ],
        ]);
    }

    private function respondWithConsultationOverview(Conversation $conversation): void
    {
        $conversation->update(['bot_state' => 'consultation']);

        $categories = Category::active()->orderBy('name')->pluck('name')->all();
        $priceMin = Product::visibleInCatalog()->min('price');
        $priceMax = Product::visibleInCatalog()->max('price');
        $options = PersonalizationOption::orderBy('name')->pluck('name')->all();
        $addOns = AddOn::where('is_available', true)->orderBy('name')->pluck('name')->all();
        $address = BusinessSetting::get('shop_address') ?: config('services.bloome.shop_address');
        $hours = BusinessSetting::get('operational_hours');

        $lines = ['Berikut informasi resmi dari katalog BLOOMÉ saat ini:'];

        if ($categories !== []) {
            $lines[] = '• Kategori aktif: ' . implode(', ', $categories);
        }
        if ($priceMin !== null && $priceMax !== null) {
            $lines[] = '• Kisaran harga produk katalog: Rp ' . number_format((float) $priceMin, 0, ',', '.')
                . ' – Rp ' . number_format((float) $priceMax, 0, ',', '.');
        } else {
            $lines[] = '• Daftar harga produk katalog sedang diperbarui oleh owner (tersedia pemesanan custom sesuai budgetmu).';
        }
        if ($options !== []) {
            $lines[] = '• Opsi personalisasi: ' . implode(', ', $options);
        }
        if ($addOns !== []) {
            $lines[] = '• Add-on tersedia: ' . implode(', ', $addOns);
        }
        if ($address) {
            $lines[] = '• Lokasi toko: ' . $address;
        }
        if ($hours) {
            $lines[] = '• Jam operasional: ' . $hours;
        }

        $lines[] = '';
        $lines[] = 'Proses pemesanan: pilih buket atau isi custom bouquet → konfirmasi draft pesanan di chat → owner mengonfirmasi ketersediaan & detail pengiriman/pembayaran langsung di chat ini.';
        $lines[] = 'Ketik pertanyaanmu (misal tentang harga, variasi, add-on, atau alamat) atau tekan tombol di bawah untuk langsung chat dengan owner.';

        $this->messaging->createMessage($conversation, [
            'sender_type' => ConversationMessage::SENDER_ASSISTANT,
            'message_type' => ConversationMessage::TYPE_MENU,
            'body' => implode("\n", $lines),
            'metadata' => [
                'assistant_name' => 'Asisten BLOOMÉ',
                'choices' => [
                    self::MENU_ITEMS[0],
                    self::MENU_ITEMS[1],
                    self::MENU_ITEMS[3],
                ],
            ],
        ]);
    }

    private function handoffToOwner(Conversation $conversation): void
    {
        $newStatus = $conversation->admin_id
            ? Conversation::STATUS_OWNER_ACTIVE
            : Conversation::STATUS_WAITING_OWNER;

        $conversation->update([
            'status' => $newStatus,
            'bot_state' => 'owner_handoff',
        ]);

        $statusNotice = $newStatus === Conversation::STATUS_OWNER_ACTIVE
            ? 'Kamu sudah terhubung dengan owner BLOOMÉ. Silakan tulis pesan, kirim foto referensi buket, atau bagikan lokasi melalui tombol di bawah.'
            : 'Percakapanmu telah diteruskan ke owner BLOOMÉ (Status: Menunggu balasan owner). Silakan tuliskan detail kebutuhanmu, kirim foto referensi, atau bagikan lokasi pengiriman di sini — owner akan membalas langsung di chat ini.';

        $this->messaging->createMessage($conversation, [
            'sender_type' => ConversationMessage::SENDER_SYSTEM,
            'message_type' => ConversationMessage::TYPE_STATUS_UPDATE,
            'body' => $statusNotice,
            'metadata' => [
                'conversation_status' => $newStatus,
                'conversation_status_label' => $conversation->statusLabel(),
            ],
        ]);
    }

    private function answerConsultationQuestion(Conversation $conversation, string $normalized): void
    {
        if (Str::contains($normalized, ['harga', 'biaya', 'mahal', 'murah', 'budget'])) {
            $priceMin = Product::visibleInCatalog()->min('price');
            $priceMax = Product::visibleInCatalog()->max('price');
            $body = $priceMin !== null && $priceMax !== null
                ? 'Harga produk di katalog BLOOMÉ saat ini berkisar antara Rp ' . number_format((float) $priceMin, 0, ',', '.')
                    . ' hingga Rp ' . number_format((float) $priceMax, 0, ',', '.')
                    . '. Kamu juga bisa memilih personalisasi dan add-on atau memesan custom bouquet sesuai budgetmu.'
                : 'Saat ini belum ada rentang harga katalog aktif yang diterbitkan di database. Kamu bisa berkonsultasi langsung dengan owner atau mengisi perkiraan budget pada form Custom Bouquet.';
        } elseif (Str::contains($normalized, ['variasi', 'wrapping', 'pita', 'warna', 'addon', 'add-on', 'kartu'])) {
            $options = PersonalizationOption::orderBy('name')->pluck('name')->all();
            $addOns = AddOn::where('is_available', true)->get()->map(
                fn ($a) => $a->name . ' (+Rp ' . number_format((float) $a->price, 0, ',', '.') . ')'
            )->all();
            $parts = [];
            if ($options !== []) {
                $parts[] = 'Opsi personalisasi yang tersedia: ' . implode(', ', $options) . '.';
            }
            if ($addOns !== []) {
                $parts[] = 'Add-on yang tersedia: ' . implode(', ', $addOns) . '.';
            }
            $body = $parts !== []
                ? implode("\n", $parts)
                : 'Variasi personalisasi dan add-on dapat disesuaikan langsung bersama owner melalui chat ini.';
        } elseif (Str::contains($normalized, ['alamat', 'lokasi', 'jam', 'buka', 'samarinda'])) {
            $address = BusinessSetting::get('shop_address') ?: config('services.bloome.shop_address');
            $hours = BusinessSetting::get('operational_hours');
            $body = 'Lokasi BLOOMÉ: ' . ($address ?: 'Samarinda')
                . ($hours ? "\nJam operasional: " . $hours : '');
        } else {
            $this->respondWithConsultationOverview($conversation);
            return;
        }

        $this->messaging->createMessage($conversation, [
            'sender_type' => ConversationMessage::SENDER_ASSISTANT,
            'message_type' => ConversationMessage::TYPE_MENU,
            'body' => $body . "\n\nApakah kamu ingin terhubung langsung dengan owner untuk diskusi lebih lanjut?",
            'metadata' => [
                'assistant_name' => 'Asisten BLOOMÉ',
                'choices' => [
                    self::MENU_ITEMS[0],
                    self::MENU_ITEMS[1],
                    self::MENU_ITEMS[3],
                ],
            ],
        ]);
    }

    private function detectChoice(string $normalized): ?string
    {
        if (in_array($normalized, ['1', '2', '3', '4'], true)) {
            return $normalized;
        }
        if (Str::contains($normalized, ['lihat katalog', 'pilih buket', 'katalog'])) {
            return '1';
        }
        if (Str::contains($normalized, ['custom bouquet', 'pesan custom', 'buket custom'])) {
            return '2';
        }
        if (Str::contains($normalized, ['konsultasi', 'tanya harga'])) {
            return '3';
        }
        if (Str::contains($normalized, ['chat dengan owner', 'chat owner', 'hubungi owner', 'langsung dengan owner'])) {
            return '4';
        }

        return null;
    }

    private function looksLikeConsultationQuestion(string $normalized): bool
    {
        return Str::contains($normalized, [
            'harga', 'biaya', 'budget', 'variasi', 'wrapping', 'pita', 'warna',
            'addon', 'add-on', 'kartu', 'alamat', 'lokasi', 'jam', 'buka', 'cara pesan', 'stok',
        ]);
    }
}
