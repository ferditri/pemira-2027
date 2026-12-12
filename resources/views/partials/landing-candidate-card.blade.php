{{--
    Kartu kandidat desain Figma + efek depth 3D (tilt mengikuti kursor, lihat landing.js).
    Variabel: $item (App\Models\LandingCandidate), $small (opsional, untuk kartu BLM)
--}}
<article class="pm-card {{ !empty($small) ? 'pm-card--sm' : '' }}"
         data-depth-card data-max-rotation="{{ !empty($small) ? 9 : 10 }}" data-max-translation="14">
  <span class="pm-card__stack pm-card__stack--2" data-depth="-0.55" aria-hidden="true"></span>
  <span class="pm-card__stack pm-card__stack--1" data-depth="-0.3" aria-hidden="true"></span>

  <div class="pm-card__face" data-depth="0">
    <div class="pm-card__photo">
      <span class="pm-card__initial" aria-hidden="true">{{ strtoupper(substr(trim($item->name), 0, 1)) }}</span>
      @if ($item->photo)
        <img src="{{ $item->photo }}" alt="{{ $item->name }}" loading="lazy" decoding="async" data-depth="0.35"
             onerror="this.style.display='none'">
      @endif
    </div>

    <span class="pm-card__tag">{{ $item->role_label }}</span>

    <div class="pm-card__name">
      <p>{{ $item->name }}</p>
      <i></i>
    </div>

    <button type="button" class="pm-btn pm-btn--sm"
            data-open-candidate="{{ $item->section }}-{{ $item->id }}">
      Visi &amp; Misi
    </button>

    <span class="pm-card__spot" aria-hidden="true"></span>
  </div>
</article>
