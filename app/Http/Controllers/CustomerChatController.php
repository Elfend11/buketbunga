<?php

namespace App\Http\Controllers;

use App\Contracts\ChatAssistantInterface;
use App\Models\Conversation;
use App\Models\ConversationMessage;
use App\Models\Product;
use App\Rules\SafeGoogleMapsUrl;
use App\Services\ChatMessagingService;
use App\Services\FileUploadSanitizerService;
use App\Services\OrderChatService;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use InvalidArgumentException;

class CustomerChatController extends Controller
{
    use AuthorizesRequests;

    public function __construct(
        private ChatAssistantInterface $assistant,
        private ChatMessagingService $messaging,
        private OrderChatService $orderChat,
    ) {
    }

    public function index()
    {
        $user = Auth::guard('web')->user();

        $conversation = Conversation::where('user_id', $user->id)
            ->orderByDesc('last_message_at')
            ->orderByDesc('id')
            ->first();

        if (!$conversation) {
            $conversation = $this->createNewConversation($user->id, 'Konsultasi & Pemesanan BLOOMÉ');
        }

        return redirect()->route('chat.show', $conversation);
    }

    public function start(Request $request)
    {
        $user = Auth::guard('web')->user();

        $forceNew = $request->boolean('new');
        $productSlug = $request->query('product');
        $mode = $request->query('mode');
        $menuChoice = $request->query('menu');

        $conversation = null;
        if (!$forceNew) {
            $conversation = Conversation::where('user_id', $user->id)
                ->where('status', '!=', Conversation::STATUS_RESOLVED)
                ->orderByDesc('last_message_at')
                ->orderByDesc('id')
                ->first();
        }

        if (is_string($productSlug) && trim($productSlug) !== '') {
            $product = Product::visibleInCatalog()->where('slug', trim($productSlug))->firstOrFail();

            if (!$conversation) {
                $conversation = $this->createNewConversation($user->id, 'Pesanan: ' . $product->name);
            }

            $optionIds = collect($request->query('option_value_ids', []))
                ->flatten()
                ->filter(fn ($id) => is_numeric($id))
                ->map(fn ($id) => (int) $id)
                ->all();
            $addOnIds = collect($request->query('add_on_ids', []))
                ->flatten()
                ->filter(fn ($id) => is_numeric($id))
                ->map(fn ($id) => (int) $id)
                ->all();
            $quantity = max(1, min(50, (int) $request->query('quantity', 1)));
            $note = is_string($request->query('note')) ? trim((string) $request->query('note')) : null;

            try {
                $this->orderChat->createCatalogDraftOrder(
                    $user,
                    $conversation,
                    $product,
                    $optionIds,
                    $addOnIds,
                    $quantity,
                    $note !== '' ? $note : null
                );
            } catch (ValidationException $exception) {
                return redirect()->route('catalog.show', $product->slug)
                    ->withErrors($exception->errors())
                    ->withInput();
            }

            return redirect()->route('chat.show', $conversation);
        }

        if ($mode === 'custom' && $request->filled('flower_type')) {
            $validated = $request->validate([
                'flower_type' => ['required', 'string', 'max:120'],
                'color_theme' => ['required', 'string', 'max:120'],
                'size' => ['required', 'string', 'max:60'],
                'budget' => ['nullable', 'numeric', 'min:0', 'max:100000000'],
                'greeting_card' => ['nullable', 'string', 'max:500'],
                'special_notes' => ['nullable', 'string', 'max:1000'],
            ]);

            if (!$conversation) {
                $conversation = $this->createNewConversation($user->id, 'Custom Bouquet: ' . $validated['flower_type']);
            }

            $this->orderChat->createCustomDraftOrder($user, $conversation, $validated);

            return redirect()->route('chat.show', $conversation);
        }

        if (!$conversation) {
            $conversation = $this->createNewConversation($user->id, 'Konsultasi & Pemesanan BLOOMÉ');
        }

        if (is_string($menuChoice) && trim($menuChoice) !== '') {
            $this->assistant->handleMenuChoice($conversation, trim($menuChoice));
        } elseif ($mode === 'custom') {
            $this->assistant->handleMenuChoice($conversation, '2');
        }

        return redirect()->route('chat.show', $conversation);
    }

    public function show(Conversation $conversation)
    {
        $this->authorize('view', $conversation);

        $user = Auth::guard('web')->user();
        $this->messaging->markReadForCustomer($conversation);

        $conversations = Conversation::where('user_id', $user->id)
            ->orderByDesc('last_message_at')
            ->orderByDesc('id')
            ->get();

        $messages = $conversation->messages()->get();
        $orders = $conversation->orders()->with(['items', 'statusHistories'])->get();

        $serializedMessages = $this->serializeMessages($conversation, $messages, 'customer');

        return view('customer.chat.index', compact(
            'conversation',
            'conversations',
            'messages',
            'serializedMessages',
            'orders'
        ));
    }

    public function messages(Request $request, Conversation $conversation)
    {
        $this->authorize('view', $conversation);

        $afterId = max(0, (int) $request->query('after_id', 0));
        $this->messaging->markReadForCustomer($conversation);

        $newMessages = $this->serializeMessages(
            $conversation,
            $conversation->messages()->where('id', '>', $afterId)->get(),
            'customer'
        );

        $orders = $conversation->orders()
            ->with('items')
            ->get()
            ->map(fn ($order) => [
                'id' => $order->id,
                'order_code' => $order->order_code,
                'status' => $order->status,
                'status_label' => $order->statusLabel(),
                'total_amount' => (float) $order->total_amount,
            ]);

        return response()->json([
            'messages' => $newMessages,
            'conversation' => [
                'id' => $conversation->id,
                'status' => $conversation->status,
                'status_label' => $conversation->statusLabel(),
            ],
            'orders' => $orders,
        ]);
    }

    public function sendMessage(Request $request, Conversation $conversation)
    {
        $this->authorize('reply', $conversation);

        $validated = $request->validate([
            'body' => ['required', 'string', 'max:2000'],
        ]);

        $body = trim($validated['body']);
        $lastIdBefore = (int) ($conversation->messages()->max('id') ?? 0);

        $this->messaging->createMessage($conversation, [
            'sender_type' => ConversationMessage::SENDER_CUSTOMER,
            'sender_id' => Auth::guard('web')->id(),
            'message_type' => ConversationMessage::TYPE_TEXT,
            'body' => $body,
        ]);

        $this->assistant->handleCustomerMessage($conversation->fresh(), $body);

        if ($request->expectsJson()) {
            $newMessages = $this->serializeMessages(
                $conversation,
                $conversation->messages()->where('id', '>', $lastIdBefore)->get(),
                'customer'
            );

            return response()->json([
                'messages' => $newMessages,
                'conversation' => [
                    'id' => $conversation->id,
                    'status' => $conversation->fresh()->status,
                    'status_label' => $conversation->fresh()->statusLabel(),
                ],
            ]);
        }

        return redirect()->route('chat.show', $conversation);
    }

    public function selectMenu(Request $request, Conversation $conversation)
    {
        $this->authorize('reply', $conversation);

        $validated = $request->validate([
            'choice' => ['required', 'string', 'in:1,2,3,4,catalog,custom,consultation,owner,menu'],
        ]);

        $labelMap = [
            '1' => '1. Lihat katalog dan pilih buket',
            'catalog' => '1. Lihat katalog dan pilih buket',
            '2' => '2. Pesan custom bouquet',
            'custom' => '2. Pesan custom bouquet',
            '3' => '3. Konsultasi atau tanya harga',
            'consultation' => '3. Konsultasi atau tanya harga',
            '4' => '4. Chat langsung dengan owner',
            'owner' => '4. Chat langsung dengan owner',
            'menu' => 'Tampilkan menu layanan',
        ];

        $lastIdBefore = (int) ($conversation->messages()->max('id') ?? 0);

        $this->messaging->createMessage($conversation, [
            'sender_type' => ConversationMessage::SENDER_CUSTOMER,
            'sender_id' => Auth::guard('web')->id(),
            'message_type' => ConversationMessage::TYPE_TEXT,
            'body' => $labelMap[$validated['choice']] ?? $validated['choice'],
        ]);

        $this->assistant->handleMenuChoice($conversation->fresh(), $validated['choice']);

        if ($request->expectsJson()) {
            $newMessages = $this->serializeMessages(
                $conversation,
                $conversation->messages()->where('id', '>', $lastIdBefore)->get(),
                'customer'
            );

            return response()->json([
                'messages' => $newMessages,
                'conversation' => [
                    'id' => $conversation->id,
                    'status' => $conversation->fresh()->status,
                    'status_label' => $conversation->fresh()->statusLabel(),
                ],
            ]);
        }

        return redirect()->route('chat.show', $conversation);
    }

    public function pickProduct(Request $request, Conversation $conversation)
    {
        $this->authorize('reply', $conversation);

        $validated = $request->validate([
            'product_id' => ['required', 'integer', 'exists:products,id'],
            'quantity' => ['nullable', 'integer', 'min:1', 'max:50'],
            'note' => ['nullable', 'string', 'max:1000'],
        ]);

        $product = Product::visibleInCatalog()->findOrFail((int) $validated['product_id']);
        $user = Auth::guard('web')->user();

        $lastIdBefore = (int) ($conversation->messages()->max('id') ?? 0);

        $order = $this->orderChat->createCatalogDraftOrder(
            $user,
            $conversation,
            $product,
            [],
            [],
            (int) ($validated['quantity'] ?? 1),
            $validated['note'] ?? null
        );

        if ($request->expectsJson()) {
            $newMessages = $this->serializeMessages(
                $conversation,
                $conversation->messages()->where('id', '>', $lastIdBefore)->get(),
                'customer'
            );

            return response()->json([
                'order' => ['id' => $order->id, 'order_code' => $order->order_code],
                'messages' => $newMessages,
            ]);
        }

        return redirect()->route('chat.show', $conversation)
            ->with('success', 'Produk berhasil dimasukkan ke draft pesanan ' . $order->order_code . '.');
    }

    public function storeCustomOrder(Request $request, Conversation $conversation)
    {
        $this->authorize('reply', $conversation);

        $validated = $request->validate([
            'flower_type' => ['required', 'string', 'max:120'],
            'color_theme' => ['required', 'string', 'max:120'],
            'size' => ['required', 'string', 'max:60'],
            'budget' => ['nullable', 'numeric', 'min:0', 'max:100000000'],
            'greeting_card' => ['nullable', 'string', 'max:500'],
            'special_notes' => ['nullable', 'string', 'max:1000'],
        ]);

        $user = Auth::guard('web')->user();
        $lastIdBefore = (int) ($conversation->messages()->max('id') ?? 0);
        $order = $this->orderChat->createCustomDraftOrder($user, $conversation, $validated);

        if ($request->expectsJson()) {
            $newMessages = $this->serializeMessages(
                $conversation,
                $conversation->messages()->where('id', '>', $lastIdBefore)->get(),
                'customer'
            );

            return response()->json([
                'order' => ['id' => $order->id, 'order_code' => $order->order_code],
                'messages' => $newMessages,
            ]);
        }

        return redirect()->route('chat.show', $conversation)
            ->with('success', 'Ringkasan custom bouquet ' . $order->order_code . ' telah ditambahkan ke chat.');
    }

    public function sendImage(Request $request, Conversation $conversation, FileUploadSanitizerService $sanitizer)
    {
        $this->authorize('reply', $conversation);

        $validated = $request->validate([
            'image' => ['required', 'file', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
            'caption' => ['nullable', 'string', 'max:500'],
        ]);

        try {
            $path = $sanitizer->storePrivateImage($request->file('image'), 'chat-attachments/' . $conversation->id);
        } catch (InvalidArgumentException $exception) {
            throw ValidationException::withMessages(['image' => $exception->getMessage()]);
        }

        $lastIdBefore = (int) ($conversation->messages()->max('id') ?? 0);

        $this->messaging->createMessage($conversation, [
            'sender_type' => ConversationMessage::SENDER_CUSTOMER,
            'sender_id' => Auth::guard('web')->id(),
            'message_type' => ConversationMessage::TYPE_IMAGE,
            'body' => isset($validated['caption']) ? trim((string) $validated['caption']) : null,
            'attachment_path' => $path,
        ]);

        if ($request->expectsJson()) {
            $newMessages = $this->serializeMessages(
                $conversation,
                $conversation->messages()->where('id', '>', $lastIdBefore)->get(),
                'customer'
            );

            return response()->json(['messages' => $newMessages]);
        }

        return redirect()->route('chat.show', $conversation);
    }

    public function sendLocation(Request $request, Conversation $conversation)
    {
        $this->authorize('reply', $conversation);

        $validated = $request->validate([
            'location_type' => ['required', 'string', 'in:delivery,store'],
            'label' => ['nullable', 'string', 'max:120'],
            'address' => ['nullable', 'string', 'max:500'],
            'maps_url' => ['nullable', 'string', 'max:500', new SafeGoogleMapsUrl()],
        ]);

        $address = trim((string) ($validated['address'] ?? ''));
        $mapsUrl = trim((string) ($validated['maps_url'] ?? ''));

        if ($address === '' && $mapsUrl === '') {
            throw ValidationException::withMessages([
                'address' => 'Isi alamat lengkap atau tautan Google Maps sebelum membagikan lokasi.',
            ]);
        }

        $resolvedMapsUrl = $this->messaging->buildMapsUrl($address, $mapsUrl);
        if (!$resolvedMapsUrl) {
            throw ValidationException::withMessages([
                'maps_url' => 'Tautan Google Maps tidak valid.',
            ]);
        }

        $locationLabel = trim((string) ($validated['label'] ?? ''));
        if ($locationLabel === '') {
            $locationLabel = $validated['location_type'] === 'store'
                ? 'Lokasi Toko BLOOMÉ'
                : 'Lokasi Pengantaran';
        }

        $lastIdBefore = (int) ($conversation->messages()->max('id') ?? 0);

        $this->messaging->createMessage($conversation, [
            'sender_type' => ConversationMessage::SENDER_CUSTOMER,
            'sender_id' => Auth::guard('web')->id(),
            'message_type' => ConversationMessage::TYPE_LOCATION,
            'body' => $locationLabel . ($address !== '' ? ' — ' . $address : ''),
            'metadata' => [
                'location_type' => $validated['location_type'],
                'label' => $locationLabel,
                'address' => $address !== '' ? $address : null,
                'maps_url' => $resolvedMapsUrl,
            ],
        ]);

        if ($validated['location_type'] === 'delivery') {
            $latestOrder = $conversation->orders()->first();
            if ($latestOrder) {
                $latestOrder->update([
                    'delivery_address' => $address !== '' ? $address : $latestOrder->delivery_address,
                    'delivery_map_url' => $resolvedMapsUrl,
                ]);
            }
        }

        if ($request->expectsJson()) {
            $newMessages = $this->serializeMessages(
                $conversation,
                $conversation->messages()->where('id', '>', $lastIdBefore)->get(),
                'customer'
            );

            return response()->json(['messages' => $newMessages]);
        }

        return redirect()->route('chat.show', $conversation);
    }

    public function attachment(Conversation $conversation, ConversationMessage $message)
    {
        $this->authorize('view', $conversation);

        if ((int) $message->conversation_id !== (int) $conversation->id || !$message->attachment_path) {
            abort(404);
        }

        if (!Storage::disk('local')->exists($message->attachment_path)) {
            abort(404);
        }

        return Storage::disk('local')->response($message->attachment_path, null, [
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    private function serializeMessages(Conversation $conversation, $messages, string $role): array
    {
        $conversation->loadMissing('user');

        return $messages
            ->map(function (ConversationMessage $message) use ($conversation, $role) {
                $payload = $this->messaging->serializeMessage($message, $role);
                $payload['html'] = view('partials.chat-message', [
                    'message' => $message,
                    'role' => $role,
                    'conversation' => $conversation,
                ])->render();

                return $payload;
            })
            ->values()
            ->all();
    }

    private function createNewConversation(int $userId, string $subject): Conversation
    {
        $conversation = Conversation::create([
            'user_id' => $userId,
            'subject' => $subject,
            'status' => Conversation::STATUS_BOT_ACTIVE,
            'bot_state' => 'main_menu',
            'last_message_at' => now(),
        ]);

        $this->assistant->sendWelcomeGreeting($conversation);

        return $conversation->fresh();
    }
}
