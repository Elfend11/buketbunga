@extends('layouts.app')

@section('body_class', 'chat-body')

@section('content')
<section class="chat-page">
    <div class="container chat-shell chat-shell--customer"
         data-chat-shell
         data-role="customer"
         data-messages-url="{{ route('chat.messages', $conversation) }}"
         data-last-id="{{ $messages->last()?->id ?? 0 }}"
         data-poll-interval="4000">

        <section class="chat-panel">
            <header class="chat-panel-head">
                <div class="chat-panel-identity">
                    <span class="chat-panel-avatar" aria-hidden="true">B</span>
                    <div class="chat-panel-title">
                        <div class="chat-panel-title-row">
                            <h1>{{ $conversation->subject ?: 'Konsultasi & Pemesanan' }}</h1>
                            <span class="status status--{{ $conversation->status }}" data-chat-status>{{ $conversation->statusLabel() }}</span>
                        </div>
                        <p class="chat-status-line">
                            <span class="chat-status-note">BLOOMÉ · Asisten &amp; owner siap membantu</span>
                        </p>
                    </div>
                </div>
                <div class="chat-head-actions">
                    <form method="POST" action="{{ route('chat.create') }}">
                        @csrf
                        <button class="button button-secondary chat-small-button" type="submit">Chat Baru</button>
                    </form>
                    <a class="button button-secondary chat-small-button" href="{{ route('catalog.index') }}">Lihat Katalog</a>
                    <form method="POST" action="{{ route('chat.menu', $conversation) }}" data-chat-ajax>
                        @csrf
                        <input type="hidden" name="choice" value="menu">
                        <button class="button chat-small-button" type="submit">Menu Layanan</button>
                    </form>
                </div>
            </header>

            <div id="chat-vue-root"
                 data-messages-url="{{ route('chat.messages', $conversation) }}"
                 data-conversation-id="{{ $conversation->id }}"
                 data-last-id="{{ $messages->last()?->id ?? 0 }}"
                 data-poll-interval="4000"
                 data-initial-messages="{{ json_encode($serializedMessages, JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_TAG | JSON_HEX_AMP) }}">
            </div>
        </section>
    </div>
</section>
@endsection

@push('scripts')
    @vite(['resources/js/chat.js'])
@endpush
