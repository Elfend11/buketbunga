<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\BusinessSetting;
use App\Models\Conversation;
use App\Models\ConversationMessage;
use App\Models\Order;
use App\Models\Product;
use App\Models\User;
use App\Rules\SafeGoogleMapsUrl;
use App\Services\ChatMessagingService;
use App\Services\FileUploadSanitizerService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use InvalidArgumentException;

class AdminChatController extends Controller
{
    public function __construct(private ChatMessagingService $messaging)
    {
    }

    public function index(Request $request)
    {
        $statusFilter = $request->query('status');
        if (!is_string($statusFilter) || !array_key_exists($statusFilter, Conversation::STATUS_LABELS)) {
            $statusFilter = null;
        }

        $search = trim((string) $request->query('q', ''));

        $customerRows = $this->filteredConversationQuery($statusFilter, $search)
            ->selectRaw('user_id, MAX(last_message_at) as latest_message_at, SUM(owner_unread_count) as unread_total, COUNT(*) as session_count')
            ->groupBy('user_id')
            ->orderByRaw('SUM(owner_unread_count) DESC')
            ->orderByRaw('MAX(last_message_at) DESC')
            ->paginate(15)
            ->withQueryString();

        $users = User::query()
            ->whereIn('id', $customerRows->pluck('user_id')->all())
            ->with(['conversations' => function ($query) use ($statusFilter, $search) {
                $this->filteredConversationQuery($statusFilter, $search, $query)
                    ->with([
                        'latestOrder',
                        'orders' => fn ($orderQuery) => $orderQuery
                            ->select(['id', 'conversation_id', 'order_code', 'status', 'total_amount', 'created_at'])
                            ->orderByDesc('id'),
                    ])
                    ->orderByDesc('last_message_at')
                    ->orderByDesc('id');
            }])
            ->get()
            ->keyBy('id');

        $customers = $customerRows->through(function ($row) use ($users) {
            $user = $users->get((int) $row->user_id);
            $sessions = $user ? $user->conversations : collect();
            $latestOrder = $sessions
                ->pluck('latestOrder')
                ->filter()
                ->sortByDesc(fn (Order $order) => $order->created_at?->getTimestamp() ?? 0)
                ->first();

            return [
                'user' => $user,
                'sessions' => $sessions,
                'latest_session' => $sessions->first(),
                'latest_order' => $latestOrder,
                'latest_at' => $row->latest_message_at,
                'unread_total' => (int) $row->unread_total,
                'session_count' => (int) $row->session_count,
            ];
        });

        $totalUnread = (int) Conversation::sum('owner_unread_count');
        $pendingOrderReviews = Order::where('status', Order::STATUS_PENDING_OWNER)->count();
        $statuses = Conversation::STATUS_LABELS;

        return view('admin.chat.index', compact('customers', 'totalUnread', 'pendingOrderReviews', 'statuses', 'statusFilter', 'search'));
    }

    private function filteredConversationQuery(?string $statusFilter, string $search, $query = null)
    {
        $query ??= Conversation::query();

        if ($statusFilter !== null) {
            $query->where('status', $statusFilter);
        }

        if ($search !== '') {
            $query->where(function ($builder) use ($search) {
                $builder->where('subject', 'like', '%' . $search . '%')
                    ->orWhere('last_message_preview', 'like', '%' . $search . '%')
                    ->orWhereHas('user', function ($userQuery) use ($search) {
                        $userQuery->where('name', 'like', '%' . $search . '%')
                            ->orWhere('email', 'like', '%' . $search . '%');
                    })
                    ->orWhereHas('orders', function ($orderQuery) use ($search) {
                        $orderQuery->where('order_code', 'like', '%' . $search . '%');
                    });
            });
        }

        return $query;
    }

    public function show(Conversation $conversation)
    {
        $this->messaging->markReadForOwner($conversation);

        $conversation->load(['user', 'admin']);
        $messages = $conversation->messages()->get();
        $orders = $conversation->orders()->with(['items.product.category', 'statusHistories', 'user'])->get();
        $catalogProducts = Product::visibleInCatalog()->with('category')->orderBy('name')->get();
        $storeAddress = BusinessSetting::get('shop_address') ?: config('services.bloome.shop_address');
        $orderStatuses = Order::ownerManageableStatuses();

        $serializedMessages = $this->serializeMessages($conversation, $messages, 'owner');
        $messageMetadataById = collect($serializedMessages)
            ->mapWithKeys(fn (array $message) => [$message['id'] => $message['metadata']]);

        return view('admin.chat.show', compact(
            'conversation',
            'messages',
            'serializedMessages',
            'orders',
            'catalogProducts',
            'storeAddress',
            'orderStatuses',
            'messageMetadataById'
        ));
    }

    public function messages(Request $request, Conversation $conversation)
    {
        $afterId = max(0, (int) $request->query('after_id', 0));
        $this->messaging->markReadForOwner($conversation);

        $newMessages = $this->serializeMessages(
            $conversation,
            $conversation->messages()->where('id', '>', $afterId)->get(),
            'owner'
        );
        $productCards = $this->messaging->serializeMessages(
            $conversation->messages()
                ->where('message_type', ConversationMessage::TYPE_PRODUCT_CARD)
                ->get(),
            'owner'
        );

        return response()->json([
            'messages' => $newMessages,
            'product_cards' => $productCards,
            'conversation' => [
                'id' => $conversation->id,
                'status' => $conversation->status,
                'status_label' => $conversation->statusLabel(),
            ],
        ]);
    }

    public function reply(Request $request, Conversation $conversation)
    {
        $validated = $request->validate([
            'body' => ['required', 'string', 'max:2000'],
        ]);

        $lastIdBefore = (int) ($conversation->messages()->max('id') ?? 0);

        $this->messaging->createMessage($conversation, [
            'sender_type' => ConversationMessage::SENDER_OWNER,
            'sender_id' => Auth::guard('admin')->id(),
            'message_type' => ConversationMessage::TYPE_TEXT,
            'body' => trim($validated['body']),
        ]);

        if ($request->expectsJson()) {
            $newMessages = $this->serializeMessages(
                $conversation,
                $conversation->messages()->where('id', '>', $lastIdBefore)->get(),
                'owner'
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

        return redirect()->route('admin.chat.show', $conversation);
    }

    public function sendImage(Request $request, Conversation $conversation, FileUploadSanitizerService $sanitizer)
    {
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
            'sender_type' => ConversationMessage::SENDER_OWNER,
            'sender_id' => Auth::guard('admin')->id(),
            'message_type' => ConversationMessage::TYPE_IMAGE,
            'body' => isset($validated['caption']) ? trim((string) $validated['caption']) : null,
            'attachment_path' => $path,
        ]);

        if ($request->expectsJson()) {
            $newMessages = $this->serializeMessages(
                $conversation,
                $conversation->messages()->where('id', '>', $lastIdBefore)->get(),
                'owner'
            );

            return response()->json(['messages' => $newMessages]);
        }

        return redirect()->route('admin.chat.show', $conversation);
    }

    public function sendProduct(Request $request, Conversation $conversation)
    {
        $validated = $request->validate([
            'product_id' => ['required', 'integer', 'exists:products,id'],
            'intro' => ['nullable', 'string', 'max:500'],
        ]);

        $product = Product::visibleInCatalog()->findOrFail((int) $validated['product_id']);
        $lastIdBefore = (int) ($conversation->messages()->max('id') ?? 0);

        $this->messaging->sendProductCard(
            $conversation,
            $product,
            ConversationMessage::SENDER_OWNER,
            Auth::guard('admin')->id(),
            isset($validated['intro']) && trim((string) $validated['intro']) !== ''
                ? trim((string) $validated['intro'])
                : 'Rekomendasi dari Owner BLOOMÉ:'
        );

        if ($request->expectsJson()) {
            $newMessages = $this->serializeMessages(
                $conversation,
                $conversation->messages()->where('id', '>', $lastIdBefore)->get(),
                'owner'
            );

            return response()->json(['messages' => $newMessages]);
        }

        return redirect()->route('admin.chat.show', $conversation);
    }

    public function sendLocation(Request $request, Conversation $conversation)
    {
        $validated = $request->validate([
            'location_type' => ['required', 'string', 'in:store,delivery'],
            'label' => ['nullable', 'string', 'max:120'],
            'address' => ['nullable', 'string', 'max:500'],
            'maps_url' => ['nullable', 'string', 'max:500', new SafeGoogleMapsUrl()],
        ]);

        $address = trim((string) ($validated['address'] ?? ''));
        $mapsUrl = trim((string) ($validated['maps_url'] ?? ''));

        if ($address === '' && $mapsUrl === '') {
            throw ValidationException::withMessages([
                'address' => 'Isi alamat atau tautan Google Maps sebelum mengirim lokasi.',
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
            'sender_type' => ConversationMessage::SENDER_OWNER,
            'sender_id' => Auth::guard('admin')->id(),
            'message_type' => ConversationMessage::TYPE_LOCATION,
            'body' => $locationLabel . ($address !== '' ? ' — ' . $address : ''),
            'metadata' => [
                'location_type' => $validated['location_type'],
                'label' => $locationLabel,
                'address' => $address !== '' ? $address : null,
                'maps_url' => $resolvedMapsUrl,
            ],
        ]);

        if ($request->expectsJson()) {
            $newMessages = $this->serializeMessages(
                $conversation,
                $conversation->messages()->where('id', '>', $lastIdBefore)->get(),
                'owner'
            );

            return response()->json(['messages' => $newMessages]);
        }

        return redirect()->route('admin.chat.show', $conversation);
    }

    public function updateStatus(Request $request, Conversation $conversation)
    {
        $validated = $request->validate([
            'status' => ['required', 'string', 'in:' . implode(',', [
                Conversation::STATUS_OWNER_ACTIVE,
                Conversation::STATUS_RESOLVED,
            ])],
        ]);

        $conversation->update([
            'status' => $validated['status'],
            'admin_id' => Auth::guard('admin')->id(),
        ]);

        $this->messaging->createMessage($conversation, [
            'sender_type' => ConversationMessage::SENDER_SYSTEM,
            'message_type' => ConversationMessage::TYPE_STATUS_UPDATE,
            'body' => 'Status percakapan diubah oleh owner menjadi: ' . $conversation->fresh()->statusLabel() . '.',
        ]);

        return back()->with('success', 'Status percakapan diperbarui.');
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

    public function attachment(Conversation $conversation, ConversationMessage $message)
    {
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
}
