{{-- ألوان الهوية: تستبدل الأزرق الافتراضي للقالب بلون المنتج من config/branding.php --}}
@php
    $brand = config('branding.color');
    [$r, $g, $b] = sscanf($brand, '#%02x%02x%02x');
@endphp
<style>
    :root, [data-bs-theme=light] {
        --bs-primary: {{ $brand }};
        --bs-primary-rgb: {{ $r }}, {{ $g }}, {{ $b }};
        --bs-primary-active: color-mix(in srgb, {{ $brand }} 82%, #000);
        --bs-primary-light: color-mix(in srgb, {{ $brand }} 12%, #fff);
        --bs-primary-inverse: #ffffff;
        --bs-text-primary: {{ $brand }};
        --bs-link-color: {{ $brand }};
        --bs-link-hover-color: color-mix(in srgb, {{ $brand }} 82%, #000);
        --bs-component-active-bg: {{ $brand }};
    }
    .btn.btn-primary { background-color: var(--bs-primary); border-color: var(--bs-primary); }
    .btn.btn-primary:hover:not(.btn-active), .btn.btn-primary:focus:not(.btn-active) { background-color: var(--bs-primary-active) !important; }
    .btn.btn-light-primary { background-color: var(--bs-primary-light); color: var(--bs-primary); }
    #toastr-container.toastr-top-right, #toastr-container.toastr-top-left, .toastr-top-right, .toastr-top-left { top: 76px !important; }
</style>
