{{--
    Lecture automatique des vidéos d'exercice (muettes, en boucle) quand elles sont visibles à l'écran,
    pause quand elles sortent de l'écran. Usage : <video data-loop muted loop playsinline preload="none" src="…"></video>
    Si l'utilisateur a demandé moins d'animations, la vidéo garde ses contrôles et ne démarre pas seule.
--}}
@once
@push('scripts')
<script>
(function () {
    var reduce = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;
    function setup(root) {
        var videos = (root || document).querySelectorAll('video[data-loop]:not([data-loop-ready])');
        if (!videos.length) return;
        videos.forEach(function (v) {
            v.setAttribute('data-loop-ready', '1');
            v.muted = true;
            if (reduce) { v.controls = true; v.preload = 'metadata'; }
        });
        if (reduce) return;
        if (!('IntersectionObserver' in window)) { videos.forEach(function (v) { v.preload = 'auto'; v.play().catch(function () {}); }); return; }
        var io = new IntersectionObserver(function (entries) {
            entries.forEach(function (e) {
                var v = e.target;
                if (e.isIntersecting) { if (v.preload === 'none') v.preload = 'auto'; var p = v.play(); if (p) p.catch(function () {}); }
                else if (!v.paused) v.pause();
            });
        }, { threshold: 0.35 });
        videos.forEach(function (v) { io.observe(v); });
    }
    if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', function () { setup(); }); else setup();
    window.cnbbLoopVideos = setup;
})();
</script>
@endpush
@endonce
