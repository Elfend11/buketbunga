@php($slideCount = count($slides))
<div class="photo-slideshow"
     data-photo-slideshow
     data-interval="7000"
     role="region"
     aria-label="{{ $label }}"
     aria-roledescription="carousel">
    <div class="photo-slideshow-slides" aria-live="off">
        @foreach($slides as $index => $slide)
            <div class="photo-slide {{ $index === 0 ? 'is-active' : '' }}"
                 data-photo-slide
                 role="group"
                 aria-roledescription="slide"
                 aria-label="Foto {{ $index + 1 }} dari {{ $slideCount }}"
                 aria-hidden="{{ $index === 0 ? 'false' : 'true' }}">
                <img src="{{ asset('images/' . $slide['path']) }}"
                     alt="{{ $slide['alt'] }}"
                     decoding="async"
                     @if($index === 0) fetchpriority="high" @else loading="lazy" @endif>
            </div>
        @endforeach
    </div>
    <div class="photo-slideshow-controls">
        <button class="photo-slideshow-arrow" type="button" data-photo-prev aria-label="Foto sebelumnya">
            <svg viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="m14.5 5-7 7 7 7"></path></svg>
        </button>
        <div class="photo-slideshow-dots" role="group" aria-label="Pilih foto">
            @foreach($slides as $index => $slide)
                <button class="photo-slideshow-dot"
                        type="button"
                        data-photo-to="{{ $index }}"
                        aria-label="Tampilkan foto {{ $index + 1 }}"
                        aria-pressed="{{ $index === 0 ? 'true' : 'false' }}"></button>
            @endforeach
        </div>
        <button class="photo-slideshow-arrow" type="button" data-photo-next aria-label="Foto berikutnya">
            <svg viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="m9.5 5 7 7-7 7"></path></svg>
        </button>
    </div>
</div>
