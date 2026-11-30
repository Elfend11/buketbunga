@extends('layouts.app')

@section('content')
<section class="page-header">
    <div class="container">
        <h1>{{ $product->name }}</h1>
        <p>{{ $product->category->name }}</p>
    </div>
</section>
<section class="container" style="padding-top:32px">
    @if($product->images->isNotEmpty())
        <div class="grid" style="margin-bottom:24px">
            @foreach($product->images as $image)
                <img src="{{ \Illuminate\Support\Facades\Storage::disk('public')->url($image->image_path) }}" alt="{{ $product->name }}" style="width:100%;height:260px;object-fit:cover;border-radius:14px">
            @endforeach
        </div>
    @elseif($product->image_path)
        <img src="{{ \Illuminate\Support\Facades\Storage::disk('public')->url($product->image_path) }}" alt="{{ $product->name }}" style="width:100%;max-height:420px;object-fit:cover;border-radius:14px;margin-bottom:24px">
    @endif
    <p>{{ $product->description }}</p>
    <p><strong>Harga dasar: Rp {{ number_format((float) $product->price, 0, ',', '.') }}</strong></p>

    <form data-estimator-form action="{{ route('catalog.estimate', $product->slug) }}" method="POST">
        @csrf
        <div class="form-grid">
            @foreach($product->personalizationOptions as $option)
                <fieldset>
                    <legend>{{ $option->name }}{{ $option->is_required ? ' (wajib)' : '' }}</legend>
                    @foreach($option->values as $value)
                        <label>
                            <input type="{{ in_array($option->type, ['select', 'radio'], true) ? 'radio' : 'checkbox' }}"
                                   name="option_value_ids[]"
                                   value="{{ $value->id }}">
                            {{ $value->value_name }}
                            @if((float) $value->additional_price > 0)
                                (+Rp {{ number_format((float) $value->additional_price, 0, ',', '.') }})
                            @endif
                        </label>
                    @endforeach
                </fieldset>
            @endforeach

            @foreach($product->addOns as $addOn)
                <label>
                    <input type="checkbox" name="add_on_ids[]" value="{{ $addOn->id }}">
                    {{ $addOn->name }} (+Rp {{ number_format((float) $addOn->price, 0, ',', '.') }})
                </label>
            @endforeach

            <label>
                Catatan khusus
                <textarea name="note" maxlength="1000" placeholder="Pesan kartu, warna, atau instruksi khusus"></textarea>
            </label>

            <div>
                <strong>Estimasi harga: <span data-estimated-total>Rp {{ number_format((float) $product->price, 0, ',', '.') }}</span></strong>
                <p>Harga akhir dikonfirmasi pemilik melalui WhatsApp.</p>
                <a class="button" data-whatsapp-link href="{{ $whatsappUrl ?? '#' }}" target="_blank" rel="noopener" @if(!$whatsappUrl)aria-disabled="true"@endif>Pesan via WhatsApp</a>
                <p data-whatsapp-message class="muted">
                    @if($hasRequiredOptions && !$whatsappUrl)
                        Pilih personalisasi wajib sebelum melanjutkan ke WhatsApp.
                    @elseif(!$whatsappUrl)
                        Nomor WhatsApp bisnis belum dikonfigurasi.
                    @endif
                </p>
            </div>
        </div>
    </form>
</section>
@endsection
