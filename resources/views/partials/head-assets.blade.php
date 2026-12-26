<meta charset="utf-8" />
<meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover" />
<link rel="manifest" href="/manifest.webmanifest" />
<meta name="theme-color" content="#faf9f6" />
<meta name="mobile-web-app-capable" content="yes" />
<meta name="apple-mobile-web-app-capable" content="yes" />
<meta name="apple-mobile-web-app-status-bar-style" content="black-translucent" />
<meta name="apple-mobile-web-app-title" content="إفتقاد" />
<link rel="apple-touch-icon" href="{{ \App\Support\Branding::url('apple-touch-icon.png') }}" />
<link rel="icon" href="{{ \App\Support\Branding::url('icon-192.png') }}" />
{{-- Only ship the UI_TEXT sections a page's JS reads; pages declare them with @php($uiSections = [...]). --}}
<script>try{if(localStorage.getItem("eftkad_theme")==="dark"){document.documentElement.classList.add("dark");document.querySelector('meta[name="theme-color"]').setAttribute("content","#1c2428")}}catch(e){}</script>
<script>try{var f=localStorage.getItem("eftkad_font");if(f==="1"||f==="2")document.documentElement.setAttribute("data-font",f)}catch(e){}</script>
<script>window.UI_TEXT = @json(isset($uiSections) ? \Illuminate\Support\Arr::only(__('ui'), $uiSections) : __('ui'));</script>
@vite(['resources/css/app.css'])
