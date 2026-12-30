(function () {
    'use strict';

    function attachDragRail(ul) {
        if (!ul || ul.getAttribute('data-pill-tabs-drag') === '1') {
            return;
        }
        ul.setAttribute('data-pill-tabs-drag', '1');

        var isDragging = false;
        var didDrag = false;
        var startX = 0;
        var startScroll = 0;
        var suppressUntil = 0;

        ul.addEventListener('mousedown', function (e) {
            if (e.button !== 0) return;
            isDragging = true;
            didDrag = false;
            startX = e.pageX;
            startScroll = ul.scrollLeft;
        });

        document.addEventListener('mousemove', function (e) {
            if (!isDragging) return;
            var dx = e.pageX - startX;
            if (!didDrag && Math.abs(dx) > 5) {
                didDrag = true;
                ul.classList.add('is-dragging');
            }
            if (didDrag) {
                e.preventDefault();
                ul.scrollLeft = startScroll - dx;
            }
        });

        function finishDrag() {
            if (!isDragging) return;
            if (didDrag) {
                suppressUntil = Date.now() + 150;
            }
            isDragging = false;
            didDrag = false;
            ul.classList.remove('is-dragging');
        }

        document.addEventListener('mouseup', finishDrag);
        window.addEventListener('blur', finishDrag);

        ul.addEventListener('dragstart', function (e) {
            e.preventDefault();
        });

        ul.addEventListener('click', function (e) {
            if (Date.now() < suppressUntil) {
                e.preventDefault();
                e.stopPropagation();
            }
        }, true);
    }

    function scrollActiveIntoView(ul, smooth) {
        if (!ul) return;
        var activeLink = ul.querySelector(':scope > li.active > a, li.active > a');
        if (!activeLink) return;
        var ulRect = ul.getBoundingClientRect();
        var linkRect = activeLink.getBoundingClientRect();
        var targetLeft = ul.scrollLeft + (linkRect.left - ulRect.left) - Math.max(0, (ulRect.width - linkRect.width) / 2);
        var maxScroll = Math.max(0, ul.scrollWidth - ul.clientWidth);
        targetLeft = Math.max(0, Math.min(targetLeft, maxScroll));
        if (Math.abs(targetLeft - ul.scrollLeft) < 2) return;
        if (typeof ul.scrollTo === 'function') {
            ul.scrollTo({ left: targetLeft, behavior: smooth ? 'smooth' : 'auto' });
        } else {
            ul.scrollLeft = targetLeft;
        }
    }

    function enhancePillTabs(root) {
        var scope = root && root.querySelectorAll ? root : document;
        var lists = scope.querySelectorAll('ul.nav.nav-tabs:not(.no-pill-tabs)');
        for (var i = 0; i < lists.length; i++) {
            var ul = lists[i];
            if (ul.parentElement && ul.parentElement.classList && ul.parentElement.classList.contains('widget-title')) {
                ul.parentElement.classList.add('mapos-pill-tabs-host');
            }
            attachDragRail(ul);
            scrollActiveIntoView(ul, false);
        }
    }

    window.MaposPillTabs = {
        enhance: enhancePillTabs,
        scrollActive: scrollActiveIntoView
    };

    function boot() {
        enhancePillTabs(document);

        if (window.jQuery) {
            window.jQuery(document).on('shown shown.bs.tab', 'ul.nav.nav-tabs:not(.no-pill-tabs) a[data-toggle="tab"]', function () {
                var ul = this.closest('ul.nav.nav-tabs');
                scrollActiveIntoView(ul, true);
            });
        }
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', boot);
    } else {
        boot();
    }
})();
