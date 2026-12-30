/*
 * MaposScrollHint — Utilitário global opt-in para indicativo leve de arraste horizontal.
 * Suporta clique-e-arraste no desktop, swipe no mobile, fade/seta lateral e animação
 * única de peek nudge ao entrar na viewport (via IntersectionObserver).
 */
(function (window, document) {
    'use strict';

    var tracked = [];
    var resizeTimer = null;
    var prefersReduced = false;
    try {
        prefersReduced = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;
    } catch (e) {}

    var observer = null;
    if ('IntersectionObserver' in window && !prefersReduced) {
        observer = new IntersectionObserver(function (entries) {
            entries.forEach(function (entry) {
                if (!entry.isIntersecting) return;
                var track = entry.target;
                observer.unobserve(track);
                if (track._mshNudged) return;
                refreshTrack(track);
                var wrap = track._mshWrap;
                if (!wrap || !wrap.classList.contains('is-scrollable')) return;
                track._mshNudged = true;
                track.classList.add('is-msh-nudge');
            });
        }, { threshold: 0.35 });
    }

    function stopNudge(track) {
        if (track && track.classList.contains('is-msh-nudge')) {
            track.classList.remove('is-msh-nudge');
        }
    }

    function ensureWrap(track) {
        if (track._mshWrap && track._mshWrap.parentNode) return track._mshWrap;
        var parent = track.parentElement;
        if (parent && parent.classList.contains('mapos-scroll-hint-wrap')) {
            track._mshWrap = parent;
            return parent;
        }
        var wrap = document.createElement('div');
        wrap.className = 'mapos-scroll-hint-wrap';
        if (parent) {
            parent.insertBefore(wrap, track);
            wrap.appendChild(track);
        }
        track._mshWrap = wrap;
        return wrap;
    }

    function refreshTrack(track) {
        if (!track) return;
        var wrap = ensureWrap(track);
        var scrollable = track.scrollWidth > track.clientWidth + 3;
        var atStart = track.scrollLeft <= 3;
        var atEnd = (track.scrollLeft + track.clientWidth) >= (track.scrollWidth - 4);
        wrap.classList.toggle('is-scrollable', scrollable);
        wrap.classList.toggle('is-scrolled', scrollable && !atStart);
        wrap.classList.toggle('is-scroll-end', !scrollable || atEnd);
        if (track._mshDragEnabled) {
            track.classList.toggle('is-msh-draggable', scrollable);
        }
    }

    function attachDrag(track) {
        var isDown = false;
        var startX = 0;
        var startScroll = 0;
        var dragged = false;

        track.addEventListener('mousedown', function (e) {
            if (e.button !== 0) return;
            var innerTrack = e.target && e.target.closest ? e.target.closest('[data-mapos-scroll-hint]') : null;
            if (innerTrack && innerTrack !== track) return;
            stopNudge(track);
            if (!track._mshWrap || !track._mshWrap.classList.contains('is-scrollable')) return;
            isDown = true;
            dragged = false;
            startX = e.pageX;
            startScroll = track.scrollLeft;
        });

        window.addEventListener('mousemove', function (e) {
            if (!isDown) return;
            var dx = e.pageX - startX;
            if (Math.abs(dx) > 5) {
                dragged = true;
                track.classList.add('is-msh-dragging');
                track.scrollLeft = startScroll - dx;
            }
        });

        window.addEventListener('mouseup', function () {
            if (!isDown) return;
            isDown = false;
            track.classList.remove('is-msh-dragging');
        });

        track.addEventListener('click', function (e) {
            if (dragged) {
                e.preventDefault();
                e.stopPropagation();
                dragged = false;
            }
        }, true);
    }

    function attach(track, opts) {
        if (!track || track._mshAttached) return;
        track._mshAttached = true;
        opts = opts || {};

        if (!track.hasAttribute('data-mapos-scroll-hint')) {
            track.setAttribute('data-mapos-scroll-hint', '1');
        }

        var wrap = ensureWrap(track);
        var dist = opts.distance || track.getAttribute('data-msh-distance');
        if (dist) {
            track.style.setProperty('--msh-peek', dist);
        }

        var wantCue = opts.cue === true || track.getAttribute('data-msh-cue') === '1';
        if (wantCue && !wrap.querySelector('.mapos-scroll-hint-cue')) {
            var cue = document.createElement('span');
            cue.className = 'mapos-scroll-hint-cue';
            cue.setAttribute('aria-hidden', 'true');
            cue.innerHTML = '<i class="bx bx-chevron-right"></i>';
            wrap.appendChild(cue);
        }

        var wantDrag = opts.drag !== false && track.getAttribute('data-msh-drag') !== '0';
        track._mshDragEnabled = wantDrag;
        if (wantDrag) {
            attachDrag(track);
        }

        track.addEventListener('scroll', function () {
            stopNudge(track);
            refreshTrack(track);
        }, { passive: true });
        track.addEventListener('touchstart', function () { stopNudge(track); }, { passive: true });
        track.addEventListener('pointerdown', function () { stopNudge(track); }, { passive: true });
        track.addEventListener('animationend', function () { stopNudge(track); });

        tracked.push(track);
        refreshTrack(track);

        if (observer && track.getAttribute('data-msh-nudge') !== '0' && opts.nudge !== false) {
            observer.observe(track);
        }
    }

    function scan(root) {
        var scope = root || document;
        var nodes = scope.querySelectorAll('[data-mapos-scroll-hint]');
        for (var i = 0; i < nodes.length; i++) {
            attach(nodes[i]);
        }
    }

    function refreshAll() {
        for (var i = 0; i < tracked.length; i++) {
            refreshTrack(tracked[i]);
        }
    }

    window.addEventListener('resize', function () {
        clearTimeout(resizeTimer);
        resizeTimer = setTimeout(refreshAll, 120);
    });

    window.MaposScrollHint = {
        attach: attach,
        scan: scan,
        refresh: refreshTrack,
        refreshAll: refreshAll
    };

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', function () { scan(document); });
    } else {
        scan(document);
    }
    window.addEventListener('load', refreshAll);
})(window, document);
