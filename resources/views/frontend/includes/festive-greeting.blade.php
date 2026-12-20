{{-- Season's greeting bar; a visitor who closes it does not see it again until next season --}}
<div class="isange-festive-bar" id="isangeFestiveBar" data-season="{{ $festiveSeason::key() }}">
    <p class="isange-festive-bar__text">
        <svg viewBox="0 0 24 24" aria-hidden="true" focusable="false"><path d="M12 1l5 6h-3l5 6h-3.5l5 6H13.5v4h-3v-4H3.5l5-6H5l5-6H7z" fill="currentColor"/></svg>
        <span>{{ $festiveSeason::greeting(($setting->company ?? '') ?: 'Isange Paradise Resort') }}</span>
    </p>
    <button type="button" class="isange-festive-bar__close" aria-label="Close greeting">&times;</button>
</div>
<script>
(function () {
    var bar = document.getElementById('isangeFestiveBar');
    var key = 'isangeFestiveClosed';
    try {
        if (localStorage.getItem(key) === bar.dataset.season) bar.hidden = true;
    } catch (e) {}
    bar.querySelector('button').addEventListener('click', function () {
        bar.hidden = true;
        try { localStorage.setItem(key, bar.dataset.season); } catch (e) {}
    });
})();
</script>
