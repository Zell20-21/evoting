{{-- Decorative photographic backdrop. Crossfades between photos as the page scrolls. --}}
<div class="landing-backdrop" aria-hidden="true">
    <img src="{{ asset('images/landing/tps-2024.webp') }}"
         alt=""
         class="landing-backdrop__photo"
         data-backdrop-photo
         decoding="async">
    <img src="{{ asset('images/landing/kotak-suara.webp') }}"
         alt=""
         class="landing-backdrop__photo"
         data-backdrop-photo
         loading="lazy"
         decoding="async">
    <img src="{{ asset('images/landing/kantor-bupati-bogor.webp') }}"
         alt=""
         class="landing-backdrop__photo"
         data-backdrop-photo
         loading="lazy"
         decoding="async">
</div>