{{-- Agrandissement d'une image au clic. Usage : <a href="image.jpg" data-zoom data-caption="Légende"><img …></a> --}}
@once
@push('styles')
<style>
    .tr-zoom-dialog { position: fixed; inset: 0; margin: auto; height: fit-content; border: 0; padding: 0; background: transparent; max-width: 96vw; max-height: 94vh; }
    .tr-zoom-dialog::backdrop { background: rgba(10, 20, 30, .88); }
    .tr-zoom-dialog img { display: block; max-width: 96vw; max-height: 86vh; object-fit: contain; margin: 0 auto; border-radius: 6px; background: #fff; }
    .tr-zoom-dialog p { color: #fff; text-align: center; margin: .5rem 0 0; font-weight: 600; }
    .tr-zoom-close { position: fixed; top: 12px; right: 16px; width: 44px; height: 44px; border: 0; border-radius: 50%; background: #efa425; color: #12344d; font-size: 1.4rem; line-height: 1; }
    a[data-zoom] { cursor: zoom-in; display: block; }
</style>
@endpush
@push('scripts')
<dialog class="tr-zoom-dialog" id="tr-zoom" aria-label="Image agrandie">
    <button type="button" class="tr-zoom-close" data-zoom-close aria-label="Fermer">&times;</button>
    <img src="" alt="">
    <p></p>
</dialog>
<script>
(function () {
    // À l'impression, ouvrir les parties repliées (description, posture)
    window.addEventListener('beforeprint', function () { document.querySelectorAll('details.training-more').forEach(function (d) { d.open = true; }); });
    var dlg = document.getElementById('tr-zoom');
    if (!dlg || typeof dlg.showModal !== 'function') return; // navigateur ancien : le lien ouvre l'image
    var img = dlg.querySelector('img'), cap = dlg.querySelector('p');
    document.addEventListener('click', function (e) {
        var a = e.target.closest('a[data-zoom]');
        if (a) {
            e.preventDefault();
            img.src = a.getAttribute('href');
            img.alt = a.getAttribute('data-caption') || '';
            cap.textContent = a.getAttribute('data-caption') || '';
            dlg.showModal();
            return;
        }
        if (dlg.open && (e.target === dlg || e.target.closest('[data-zoom-close]') || e.target === img)) dlg.close();
    });
})();
</script>
@endpush
@endonce
