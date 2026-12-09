<?php

namespace App\Http\Controllers;

use App\Contracts\ChatAssistantInterface;
use App\Models\Conversation;
use App\Models\ConversationMessage;
use App\Models\Order;
use App\Models\Product;
use App\Rules\SafeGoogleMapsUrl;
use App\Services\ChatMessagingService;
use App\Services\FileUploadSanitizerService;
use App\Services\OrderChatService;
use App\Services\PriceEstimatorService;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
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

        if (!$conversation) return view('customer.chat.start');

        return redirect()->route('chat.show', $conversation);
    }

    public function start(Request $request, PriceEstimatorService $estimator)
    {
        $user = Auth::guard('web')->user();
        $productSlug = $request->query('product');

        if (is_string($productSlug) && trim($productSlug) !== '') {
            $validated = $request->validate([
                'intent' => ['nullable', 'uuid'],
                'option_value_ids' => ['nullable', 'array', 'max:30'],
                'add_on_ids' => ['prohibited'],
                'quantity' => ['nullable', 'integer', 'min:1', 'max:50'],
                'note' => ['nullable', 'string', 'max:1000'],
            ]);
            $intentId = $validated['intent'] ?? null;
            $intents = $request->session()->get('catalog_order_intents', []);
            $intent = $intentId && is_array($intents) ? ($intents[$intentId] ?? null) : null;
            if ($intentId && (!is_array($intent) || ($intent['product'] ?? null) !== trim($productSlug))) {
                abort(404);
            }
            $product = Product::visibleInCatalog()
                ->with([
                    'category',
                    'images',
                    'personalizationOptions.values' => fn ($query) => $query->where('is_available', true),
                ])
                ->where('slug', trim($productSlug))
                ->firstOrFail();
            $optionIds = $intent['option_value_ids'] ?? collect($validated['option_value_ids'] ?? [])->flatten()->all();
            $quantity = (int) ($intent['quantity'] ?? $validated['quantity'] ?? 1);
            $note = trim((string) ($intent['note'] ?? $validated['note'] ?? ''));
            try {
                $estimate = $estimator->estimate($product, $optionIds, []);
            } catch (ValidationException $exception) {
                return redirect()->route('catalog.show', $product->slug)
                    ->withErrors($exception->errors())
                    ->withInput();
            }

            $selectedOptionIds = collect($optionIds)->map(fn ($id) => (int) $id)->all();
            $selectedOptions = $product->personalizationOptions
                ->flatMap(fn ($option) => $option->values
                    ->whereIn('id', $selectedOptionIds)
                    ->map(fn ($value) => [
                        'option_name' => $option->name,
                        'value_name' => $value->value_name,
                        'additional_price' => (float) $value->additional_price,
                    ]))
                ->values();
            $estimate['quantity'] = $quantity;
            $estimate['total'] = (float) $estimate['estimated_total'] * $quantity;

            return view('customer.chat.order-confirmation', compact(
                'product',
                'selectedOptions',
                'optionIds',
                'quantity',
                'note',
                'estimate',
                'intentId'
            ));
        }

        if ($request->query('mode') === 'custom') {
            return redirect()->route('custom.create');
        }

        if ($request->boolean('new')) {
            return view('customer.chat.start');
        }

        $conversation = Conversation::where('user_id', $user->id)
            ->where('status', '!=', Conversation::STATUS_RESOLVED)
            ->orderByDesc('last_message_at')
            ->orderByDesc('id')
            ->first();

        return $conversation
            ? redirect()->route('chat.show', $conversation)
            : view('customer.chat.start');
    }

    public function create()
    {
        $user = Auth::guard('web')->user();
        $conversation = $this->createNewConversation(
            $user->id,
            'Konsultasi & Pemesanan BLOOMÉ'
        );

        return redirect()->route('chat.show', $conversation);
    }

    public function createCatalogOrder(Request $request)
    {
        $validated = $request->validate([
            'product' => ['required', 'string', 'max:180'],
            'intent' => ['nullable', 'uuid'],
            'option_value_ids' => ['nullable', 'array', 'max:30'],
            'option_value_ids.*' => ['integer', 'min:1'],
            'add_on_ids' => ['prohibited'],
            'quantity' => ['required', 'integer', 'min:1', 'max:50'],
            'note' => ['nullable', 'string', 'max:1000'],
        ]);
        $user = Auth::guard('web')->user();
        $product = Product::visibleInCatalog()
            ->where('slug', $validated['product'])
            ->firstOrFail();
        $intentId = $validated['intent'] ?? null;
        $intents = $request->session()->get('catalog_order_intents', []);
        $intent = $intentId && is_array($intents) ? ($intents[$intentId] ?? null) : null;

        if ($intentId && (!is_array($intent) || ($intent['product'] ?? null) !== $product->slug)) {
            return redirect()->route('catalog.show', $product->slug)
                ->withErrors(['order_intent' => 'Pilihan produk sudah kedaluwarsa. Silakan hitung ulang estimasinya.']);
        }

        $optionValueIds = $intent['option_value_ids'] ?? ($validated['option_value_ids'] ?? []);
        $quantity = (int) ($intent['quantity'] ?? $validated['quantity']);
        $note = $intent['note'] ?? ($validated['note'] ?? null);

        try {
            [$conversation, $order] = DB::transaction(function () use (
                $user,
                $product,
                $optionValueIds,
                $quantity,
                $note
            ) {
                $conversation = Conversation::where('user_id', $user->id)
                    ->where('status', '!=', Conversation::STATUS_RESOLVED)
                    ->orderByDesc('last_message_at')
                    ->orderByDesc('id')
                    ->first();
                if (!$conversation) {
                    $conversation = $this->createNewConversation(
                        $user->id,
                        'Pesanan: ' . $product->name
                    );
                }

                $order = $this->orderChat->createCatalogDraftOrder(
                    $user,
                    $conversation,
                    $product,
                    $optionValueIds,
                    [],
                    $quantity,
                    is_string($note) && trim($note) !== '' ? trim($note) : null
                );

                return [$conversation, $order];
            });
        } catch (ValidationException $exception) {
            return redirect()->route('catalog.show', $product->slug)
                ->withErrors($exception->errors())
                ->withInput();
        }

        if ($intentId) {
            $intents = $request->session()->get('catalog_order_intents', []);
            if (is_array($intents)) {
                unset($intents[$intentId]);
                $request->session()->put('catalog_order_intents', $intents);
            }
        }

        return redirect()->route('chat.show', $conversation)
            ->with('success', 'Produk berhasil dimasukkan ke draft pesanan ' . $order->order_code . '.');
    }

    public function startCustom(
        Request $request,
        PriceEstimatorService $estimator,
        FileUploadSanitizerService $sanitizer
    ) {
        $user = Auth::guard('web')->user();
        $validated = $this->validateCustomBouquetDetails($request);
        $validated['catalog_reference_details'] = $this->resolveCustomCatalogReference(
            $validated,
            $estimator
        );

        $conversation = Conversation::where('user_id', $user->id)
            ->where('status', '!=', Conversation::STATUS_RESOLVED)
            ->orderByDesc('last_message_at')
            ->orderByDesc('id')
            ->first();

        if (!$conversation) {
            $conversation = $this->createNewConversation(
                $user->id,
                'Custom Bouquet: ' . $validated['flower_type']
            );
        }

        $referenceImagePath = null;
        if ($request->hasFile('reference_image')) {
            try {
                $referenceImagePath = $sanitizer->storePrivateImage(
                    $request->file('reference_image'),
                    'chat-attachments/' . $conversation->id
                );
            } catch (InvalidArgumentException $exception) {
                throw ValidationException::withMessages([
                    'reference_image' => $exception->getMessage(),
                ]);
            }

            $validated['reference_image_path'] = $referenceImagePath;
            $validated['reference_image_name'] = 'Foto referensi buket';
        }

        try {
            $this->orderChat->createCustomDraftOrder($user, $conversation, $validated);
        } catch (\Throwable $exception) {
            if ($referenceImagePath) {
                Storage::disk('local')->delete($referenceImagePath);
            }

            throw $exception;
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
        $productCards = $this->messaging->serializeMessages(
            $conversation->messages()
                ->where('message_type', ConversationMessage::TYPE_PRODUCT_CARD)
                ->get(),
            'customer'
        );

        return response()->json([
            'messages' => $newMessages,
            'product_cards' => $productCards,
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
            'customer_name' => ['required', 'string', 'max:120'],
            'flower_type' => ['required', 'string', 'max:120'],
            'color_theme' => ['required', 'string', 'max:120'],
            'size' => ['required', 'string', 'max:60'],
            'budget' => ['nullable', 'numeric', 'min:0', 'max:100000000'],
            'occasion' => ['required', 'string', 'max:120'],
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
            'city' => ['nullable', 'string', 'max:100'],
            'maps_url' => ['nullable', 'string', 'max:500', new SafeGoogleMapsUrl()],
        ]);

        $address = trim((string) ($validated['address'] ?? ''));
        $mapsUrl = trim((string) ($validated['maps_url'] ?? ''));
        $city = trim((string) ($validated['city'] ?? ''));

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
                'city' => $city !== '' ? $city : null,
                'maps_url' => $resolvedMapsUrl,
            ],
        ]);

        if ($validated['location_type'] === 'delivery') {
            $latestOrder = $conversation->orders()
                ->whereNotIn('status', [
                    Order::STATUS_COMPLETED,
                    Order::STATUS_CANCELLED,
                    Order::STATUS_REJECTED,
                ])
                ->first();
            if ($latestOrder) {
                $updates = [
                    'delivery_address' => $address !== '' ? $address : $latestOrder->delivery_address,
                    'delivery_map_url' => $resolvedMapsUrl,
                ];
                if ($city !== '') {
                    $updates['delivery_city'] = $city;
                }
                $latestOrder->update($updates);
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
        $messages = collect($messages)->values();
        $payloads = $this->messaging->serializeMessages($messages, $role);

        return $messages
            ->map(function (ConversationMessage $message, int $index) use ($conversation, $payloads, $role) {
                $payload = $payloads[$index];
                $payload['html'] = view('partials.chat-message', [
                    'message' => $message,
                    'role' => $role,
                    'conversation' => $conversation,
                    'messageMetadata' => $payload['metadata'],
                ])->render();

                return $payload;
            })
            ->values()
            ->all();
    }

    private function validateCustomBouquetDetails(Request $request): array
    {
        return $request->validate([
            'customer_name' => ['required', 'string', 'max:120'],
            'flower_type' => ['required', 'string', 'max:120'],
            'color_theme' => ['required', 'string', 'max:120'],
            'size' => ['required', 'string', 'max:60'],
            'budget' => ['nullable', 'numeric', 'min:0', 'max:100000000'],
            'occasion' => ['required', 'string', 'max:120'],
            'needed_date' => ['nullable', 'date', 'after_or_equal:today'],
            'wrapping_request' => ['nullable', 'string', 'max:160'],
            'greeting_card' => ['nullable', 'string', 'max:500'],
            'special_notes' => ['nullable', 'string', 'max:1000'],
            'catalog_reference_key' => ['nullable', 'string', 'max:120'],
            'catalog_option_value_ids' => ['nullable', 'array', 'max:30'],
            'catalog_add_on_ids' => ['prohibited'],
            'reference_image' => ['nullable', 'file', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
        ]);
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

    private function resolveCustomCatalogReference(
        array $details,
        PriceEstimatorService $estimator
    ): array {
        $referenceKey = trim((string) ($details['catalog_reference_key'] ?? ''));
        $rawOptionIds = collect($details['catalog_option_value_ids'] ?? [])->flatten()->all();

        foreach ($rawOptionIds as $id) {
            if (!is_scalar($id) || filter_var($id, FILTER_VALIDATE_INT) === false || (int) $id < 1) {
                throw ValidationException::withMessages([
                    'catalog_option_value_ids' => 'Pilihan personalisasi katalog tidak valid.',
                ]);
            }
        }

        $optionValueIds = collect($rawOptionIds)->map(fn ($id) => (int) $id)->unique()->values()->all();
        if ($referenceKey === '') {
            if ($optionValueIds !== []) {
                throw ValidationException::withMessages([
                    'catalog_reference_key' => 'Pilih referensi katalog sebelum memilih opsi personalisasi.',
                ]);
            }

            return [];
        }

        if (!str_starts_with($referenceKey, 'product:')) {
            throw ValidationException::withMessages([
                'catalog_reference_key' => 'Referensi katalog tidak valid.',
            ]);
        }

        $productId = filter_var(substr($referenceKey, 8), FILTER_VALIDATE_INT);
        $product = $productId
            ? Product::query()
                ->whereHas('category', fn ($query) => $query->active())
                ->with([
                    'personalizationOptions.values' => fn ($query) => $query->where('is_available', true),
                ])
                ->find($productId)
            : null;

        if (!$product) {
            throw ValidationException::withMessages([
                'catalog_reference_key' => 'Produk referensi tidak tersedia di katalog.',
            ]);
        }

        $availableOptionValues = $product->personalizationOptions->flatMap(fn ($option) => $option->values);
        $availableOptionIds = $availableOptionValues->pluck('id')->map(fn ($id) => (int) $id)->all();
        if (array_diff($optionValueIds, $availableOptionIds) !== []) {
            throw ValidationException::withMessages([
                'catalog_option_value_ids' => 'Pilih personalisasi yang tersedia untuk produk referensi.',
            ]);
        }

        foreach ($product->personalizationOptions as $option) {
            if (in_array($option->type, ['select', 'radio'], true)
                && $option->values->whereIn('id', $optionValueIds)->count() > 1) {
                throw ValidationException::withMessages([
                    'catalog_option_value_ids' => 'Pilih satu nilai untuk setiap opsi katalog.',
                ]);
            }
        }

        $selectedValues = $product->personalizationOptions
            ->flatMap(function ($option) use ($optionValueIds) {
                return $option->values
                    ->whereIn('id', $optionValueIds)
                    ->map(fn ($value) => [
                        'option_name' => $option->name,
                        'value_name' => $value->value_name,
                    ]);
            })
            ->values();
        $optionSummary = $selectedValues
            ->map(fn (array $value) => $value['option_name'] . ': ' . $value['value_name'])
            ->implode('; ');

        $allRequiredOptionsSelected = $product->personalizationOptions->every(
            fn ($option) => !$option->is_required
                || $option->values->contains(fn ($value) => in_array((int) $value->id, $optionValueIds, true))
        );

        $referenceDetails = [
            'reference_product' => $product->name,
            'catalog_options' => $optionSummary,
        ];

        if ($allRequiredOptionsSelected && $product->is_available && $product->price_confirmed) {
            $estimate = $estimator->estimate($product, $optionValueIds, []);
            $money = fn (float $value) => 'Rp ' . number_format($value, 0, ',', '.');
            $referenceDetails['reference_price_breakdown'] = 'Dasar ' . $money($estimate['base_price'])
                . ' · variasi ' . $money($estimate['personalization_total']);
            $referenceDetails['reference_estimated_total'] = $money($estimate['estimated_total']);
            $referenceDetails['reference_price_note'] = 'Acuan harga produk katalog; desain custom dan pengiriman belum termasuk. Harga final dikonfirmasi owner.';
        } elseif (!$product->is_available || !$product->price_confirmed) {
            $referenceDetails['reference_price_note'] = 'Harga dan ketersediaan produk referensi perlu dikonfirmasi; owner akan menyiapkan quotation custom.';
        } else {
            $referenceDetails['reference_price_note'] = 'Estimasi katalog belum dihitung karena opsi wajib belum dipilih; owner dapat menyiapkan quotation custom.';
        }

        return $referenceDetails;
    }
}
