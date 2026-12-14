// Cards that move by groups after a short pause: three by three on a wide screen, two by two on a
// tablet, one by one on a phone. Without JavaScript, the cards stay in a grid.
(() => {
    const DELAY = 5000;
    const reducedMotion = window.matchMedia('(prefers-reduced-motion: reduce)');

    document.querySelectorAll('[data-cards-slider]').forEach((slider) => {
        const track = slider.querySelector('.cards');
        const controls = slider.querySelector('.cards-slider-controls');
        const toggle = slider.querySelector('[data-slider-toggle]');
        let playing = !reducedMotion.matches;
        let timer = null;

        const move = (step) => {
            const direction = getComputedStyle(track).direction === 'rtl' ? -1 : 1;
            const max = track.scrollWidth - track.clientWidth;
            // scrollLeft is negative in a right-to-left page.
            const position = Math.abs(track.scrollLeft);
            const group = track.clientWidth + parseFloat(getComputedStyle(track).columnGap);

            let target = Math.min(max, Math.max(0, position + step * group));
            if (step > 0 && position >= max - 2) {
                target = 0;
            } else if (step < 0 && position <= 2) {
                target = max;
            }
            track.scrollTo({ left: direction * target, behavior: reducedMotion.matches ? 'auto' : 'smooth' });
        };

        const schedule = () => {
            clearTimeout(timer);
            if (!playing) {
                return;
            }
            timer = setTimeout(() => {
                // The cards do not move while the visitor reads them or uses the keyboard in them.
                if (!document.hidden && !track.matches(':hover') && !slider.querySelector(':focus-visible')) {
                    move(1);
                }
                schedule();
            }, DELAY);
        };

        const showState = () => {
            toggle.setAttribute('aria-label', playing ? toggle.dataset.pauseLabel : toggle.dataset.playLabel);
            toggle.querySelector('[data-icon-pause]').hidden = !playing;
            toggle.querySelector('[data-icon-play]').hidden = playing;
        };

        slider.querySelector('[data-slider-previous]').addEventListener('click', () => move(-1));
        slider.querySelector('[data-slider-next]').addEventListener('click', () => move(1));
        toggle.addEventListener('click', () => {
            playing = !playing;
            showState();
            schedule();
        });

        // The full pause starts again after each move and when the visitor leaves the cards.
        track.addEventListener('scroll', schedule, { passive: true });
        track.addEventListener('pointerleave', schedule);
        slider.addEventListener('focusout', schedule);

        slider.classList.add('is-active');
        controls.hidden = false;
        showState();
        schedule();
    });
})();
