{{-- Hero background slider: 3 Bogor photos auto-rotated inside #beranda
     (6s crossfade + ken-burns, see landing-backdrop.js). Decorative,
     hidden from AT; sections below the hero stay solid without photos. --}}
<div class="hero-background" aria-hidden="true" data-hero-background>
    <img src="{{ asset('images/landing/gunung-salak.webp') }}"
         alt=""
         class="hero-background__photo is-active"
         data-hero-photo
         decoding="async"
         fetchpriority="high">
    <img src="{{ asset('images/landing/pilkades-tps.webp') }}"
         alt=""
         class="hero-background__photo"
         data-hero-photo
         decoding="async"
         fetchpriority="low">
    <img src="{{ asset('images/landing/kantor-bupati-bogor.webp') }}"
         alt=""
         class="hero-background__photo"
         data-hero-photo
         decoding="async"
         fetchpriority="low">
</div>