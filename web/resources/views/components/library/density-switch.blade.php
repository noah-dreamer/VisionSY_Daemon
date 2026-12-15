<div {{ $attributes->merge(['class' => 'library-density']) }} role="group" aria-label="网格密度">
    <button type="button"
            class="library-density__btn"
            data-density="medium"
            @click="setDensity('medium')"
            :aria-pressed="density === 'medium' ? 'true' : 'false'"
            aria-label="中图密度"
            title="中图密度">
        <svg viewBox="0 0 20 20" fill="none" aria-hidden="true" focusable="false">
            <rect x="2.5" y="2.5" width="6" height="6" rx="1.2" fill="currentColor"/>
            <rect x="11.5" y="2.5" width="6" height="6" rx="1.2" fill="currentColor"/>
            <rect x="2.5" y="11.5" width="6" height="6" rx="1.2" fill="currentColor"/>
            <rect x="11.5" y="11.5" width="6" height="6" rx="1.2" fill="currentColor"/>
        </svg>
    </button>
    <button type="button"
            class="library-density__btn"
            data-density="large"
            @click="setDensity('large')"
            :aria-pressed="density === 'large' ? 'true' : 'false'"
            aria-label="大图密度"
            title="大图密度">
        <svg viewBox="0 0 20 20" fill="none" aria-hidden="true" focusable="false">
            <rect x="2.5" y="3.5" width="15" height="13" rx="2" stroke="currentColor" stroke-width="1.7"/>
            <path d="m5 14 3.4-3.4 2.4 2.4 2-2 2.7 3" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"/>
            <circle cx="13.3" cy="7.2" r="1.2" fill="currentColor"/>
        </svg>
    </button>
</div>

@once
@push('head')
<script>
(function () {
    try {
        var saved = window.localStorage.getItem('visionsy:library-density:v1');
        if (saved === 'medium' || saved === 'large') {
            document.documentElement.dataset.libraryDensity = saved;
        }
    } catch (error) {
        // 本机存储不可用时保持默认真实网格。
    }
})();
</script>
@endpush

@push('scripts')
<script>
window.libraryDensity = function () {
    var cardAnimations = typeof WeakMap === 'function' ? new WeakMap() : null;
    var runId = 0;

    var cancelCardAnimation = function (card) {
        if (!cardAnimations) return;

        var running = cardAnimations.get(card);
        if (!running) return;

        cardAnimations.delete(card);
        try {
            running.cancel();
        } catch (error) {
            // 动画已结束时忽略。
        }
    };

    return {
        density: 'medium',
        init: function () {
            var saved = document.documentElement.dataset.libraryDensity || 'medium';
            try {
                var stored = window.localStorage.getItem('visionsy:library-density:v1');
                if (stored === 'medium' || stored === 'large') saved = stored;
            } catch (error) {
                // 忽略不可用的本机存储。
            }
            this.density = saved === 'large' ? 'large' : 'medium';
            document.documentElement.dataset.libraryDensity = this.density;
        },
        setDensity: function (value) {
            if (value !== 'medium' && value !== 'large') return;
            if (value === this.density) return;

            var root = document.documentElement;
            var reduce = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
            var canAnimate = !reduce
                && typeof Element !== 'undefined'
                && typeof Element.prototype.animate === 'function'
                && cardAnimations !== null;
            var cards = Array.prototype.slice.call(
                document.querySelectorAll('.library-asset-grid > [data-media-library-card]')
            );
            var targets = [];
            var firstRects = [];

            if (canAnimate) {
                var viewportHeight = window.innerHeight || document.documentElement.clientHeight;
                var viewportWidth = window.innerWidth || document.documentElement.clientWidth;
                var margin = 240;

                cards.forEach(function (card) {
                    var rect = card.getBoundingClientRect();
                    if (rect.width <= 0 || rect.height <= 0) return;
                    if (rect.bottom < -margin || rect.top > viewportHeight + margin) return;
                    if (rect.right < -margin || rect.left > viewportWidth + margin) return;

                    targets.push(card);
                    firstRects.push(rect);
                });
            }

            // 先记录当前画面（含进行中的动画），再取消旧动画，避免快速切换时叠加。
            cards.forEach(cancelCardAnimation);

            this.density = value;
            root.dataset.libraryDensity = value;

            try {
                window.localStorage.setItem('visionsy:library-density:v1', value);
            } catch (error) {
                // 忽略不可用的本机存储。
            }

            if (!canAnimate || targets.length === 0) return;

            var currentRun = ++runId;
            window.requestAnimationFrame(function () {
                if (currentRun !== runId) return;

                targets.forEach(function (card, index) {
                    var from = firstRects[index];
                    var to = card.getBoundingClientRect();
                    if (!to.width || !to.height) return;

                    var dx = from.left - to.left;
                    var dy = from.top - to.top;
                    var sx = from.width / to.width;
                    var sy = from.height / to.height;

                    if (Math.abs(dx) < 0.5 && Math.abs(dy) < 0.5
                        && Math.abs(sx - 1) < 0.01 && Math.abs(sy - 1) < 0.01) {
                        return;
                    }

                    cancelCardAnimation(card);

                    var animation = card.animate([
                        {
                            transform: 'translate(' + dx + 'px, ' + dy + 'px) scale(' + sx + ', ' + sy + ')',
                            transformOrigin: 'top left'
                        },
                        {
                            transform: 'translate(0, 0) scale(1, 1)',
                            transformOrigin: 'top left'
                        }
                    ], {
                        duration: 360,
                        delay: Math.min(index, 7) * 14,
                        easing: 'cubic-bezier(.2,.8,.2,1)',
                        fill: 'backwards'
                    });

                    cardAnimations.set(card, animation);

                    var clear = function () {
                        if (cardAnimations.get(card) === animation) {
                            cardAnimations.delete(card);
                        }
                    };

                    animation.finished.then(clear).catch(clear);
                });
            });
        }
    };
};
</script>
@endpush
@endonce
