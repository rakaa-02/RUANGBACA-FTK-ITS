{{-- Hanya di komputer pengembang, saat `npx vite --config vite.reload.config.mjs` berjalan --}}
@if (app()->environment('local') && is_file(public_path('muat-ulang')))
    <script type="module" src="{{ trim(file_get_contents(public_path('muat-ulang'))) }}/@@vite/client"></script>
@endif
