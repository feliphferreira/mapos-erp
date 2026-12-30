(function (window, document) {
    'use strict';

    var registry = [];
    var listenersBound = false;

    function isValidChart(ch) {
        return !!(ch && ch.canvas && typeof ch.update === 'function');
    }

    function pruneDead() {
        for (var i = registry.length - 1; i >= 0; i--) {
            if (!isValidChart(registry[i]) || !registry[i].ctx) {
                registry.splice(i, 1);
            }
        }
    }

    function clearTooltips(exceptCanvas) {
        pruneDead();
        for (var i = 0; i < registry.length; i++) {
            var ch = registry[i];
            if (exceptCanvas && ch.canvas === exceptCanvas) continue;
            var hasActive = false;
            if (ch.tooltip && typeof ch.tooltip.getActiveElements === 'function' && ch.tooltip.getActiveElements().length > 0) {
                hasActive = true;
            } else if (ch.tooltip && ch.tooltip.opacity > 0) {
                hasActive = true;
            } else if (typeof ch.getActiveElements === 'function' && ch.getActiveElements().length > 0) {
                hasActive = true;
            }
            if (!hasActive) continue;
            if (ch.tooltip && typeof ch.tooltip.setActiveElements === 'function') {
                ch.tooltip.setActiveElements([], { x: 0, y: 0 });
            }
            if (typeof ch.setActiveElements === 'function') {
                ch.setActiveElements([]);
            }
            ch.update('none');
        }
    }

    function handleOutsidePointer(e) {
        pruneDead();
        if (!registry.length) return;
        var target = e.target;
        var matched = null;
        for (var i = 0; i < registry.length; i++) {
            var ch = registry[i];
            if (ch.canvas && (target === ch.canvas || (ch.canvas.contains && ch.canvas.contains(target)))) {
                matched = ch;
                break;
            }
        }
        if (!matched) {
            clearTooltips(null);
            return;
        }
        clearTooltips(matched.canvas);
        if (!matched.chartArea || typeof matched.canvas.getBoundingClientRect !== 'function') return;
        var pt = (e.touches && e.touches[0]) || (e.changedTouches && e.changedTouches[0]) || e;
        if (typeof pt.clientX !== 'number' || typeof pt.clientY !== 'number') return;
        var rect = matched.canvas.getBoundingClientRect();
        var x = pt.clientX - rect.left;
        var y = pt.clientY - rect.top;
        var area = matched.chartArea;
        if (x < area.left || x > area.right || y < area.top || y > area.bottom) {
            clearTooltips(null);
        }
    }

    function bindGlobalListeners() {
        if (listenersBound) return;
        listenersBound = true;
        document.addEventListener('pointerdown', handleOutsidePointer, { passive: true });
        document.addEventListener('touchstart', handleOutsidePointer, { passive: true });
        document.addEventListener('click', handleOutsidePointer, { passive: true });
        window.addEventListener('scroll', function () {
            clearTooltips(null);
        }, { passive: true });
    }

    function register(chart) {
        if (!isValidChart(chart)) return chart;
        bindGlobalListeners();
        for (var i = registry.length - 1; i >= 0; i--) {
            if (!isValidChart(registry[i]) || registry[i].canvas === chart.canvas) {
                registry.splice(i, 1);
            }
        }
        registry.push(chart);
        return chart;
    }

    function unregister(chart) {
        if (!chart) return;
        for (var i = registry.length - 1; i >= 0; i--) {
            if (registry[i] === chart || (chart.canvas && registry[i].canvas === chart.canvas)) {
                registry.splice(i, 1);
            }
        }
    }

    /**
     * Anexa zoom interativo horizontal (brush no desktop, dblclick reset e pinça 2 dedos no mobile)
     * sem jamais capturar scroll vertical de 1 dedo ou roda do mouse.
     */
    function attachDailyZoom(opts) {
        if (!opts || !opts.canvas) return;
        var canvas = opts.canvas;
        if (canvas.getAttribute('data-mapos-zoom-bound') === '1') return;
        canvas.setAttribute('data-mapos-zoom-bound', '1');

        var brushEl = opts.brushOverlay || null;
        var getChart = opts.getChart || function () { return null; };
        var getRange = opts.getRange || function () { return { start: 0, end: 0 }; };
        var getTotal = opts.getTotal || function () { return 0; };
        var isEnabled = opts.isEnabled || function () { return true; };
        var onZoom = opts.onZoom || function () {};

        var brushActive = false;
        var brushStartX = 0;
        var brushCurX = 0;

        canvas.addEventListener('dblclick', function () {
            if (!isEnabled()) return;
            var total = getTotal();
            if (total > 1) onZoom(0, total - 1);
        });

        canvas.addEventListener('mousedown', function (e) {
            if (e.button !== 0 || !isEnabled()) return;
            var ch = getChart();
            if (!ch || !ch.chartArea) return;
            var rect = canvas.getBoundingClientRect();
            var x = e.clientX - rect.left;
            if (x < ch.chartArea.left || x > ch.chartArea.right) return;
            brushActive = true;
            brushStartX = x;
            brushCurX = x;
        });

        document.addEventListener('mousemove', function (e) {
            if (!brushActive) return;
            var ch = getChart();
            if (!ch || !ch.chartArea) return;
            var rect = canvas.getBoundingClientRect();
            var area = ch.chartArea;
            brushCurX = Math.max(area.left, Math.min(area.right, e.clientX - rect.left));
            var left = Math.min(brushStartX, brushCurX);
            var width = Math.abs(brushCurX - brushStartX);
            if (brushEl) {
                if (width >= 6) {
                    brushEl.style.display = 'block';
                    brushEl.style.left = left + 'px';
                    brushEl.style.width = width + 'px';
                } else {
                    brushEl.style.display = 'none';
                }
            }
        });

        document.addEventListener('mouseup', function () {
            if (!brushActive) return;
            brushActive = false;
            if (brushEl) brushEl.style.display = 'none';
            var width = Math.abs(brushCurX - brushStartX);
            var ch = getChart();
            if (width < 14 || !ch || !ch.scales || !ch.scales.x) return;
            var xScale = ch.scales.x;
            var minX = Math.min(brushStartX, brushCurX);
            var maxX = Math.max(brushStartX, brushCurX);
            var relA = xScale.getValueForPixel(minX);
            var relB = xScale.getValueForPixel(maxX);
            if (typeof relA !== 'number' || typeof relB !== 'number') return;
            var cur = getRange();
            var iStart = cur.start + Math.max(0, Math.round(relA));
            var iEnd = cur.start + Math.max(0, Math.round(relB));
            if (iEnd > iStart) onZoom(iStart, iEnd);
        });

        var pinchStartDist = 0;
        var pinchStartSpan = 0;
        var pinchCenterRatio = 0.5;

        canvas.addEventListener('touchstart', function (e) {
            if (!isEnabled() || !e.touches || e.touches.length !== 2) {
                pinchStartDist = 0;
                return;
            }
            var dx = e.touches[1].clientX - e.touches[0].clientX;
            var dy = e.touches[1].clientY - e.touches[0].clientY;
            pinchStartDist = Math.hypot(dx, dy);
            var cur = getRange();
            pinchStartSpan = Math.max(1, cur.end - cur.start);
            var rect = canvas.getBoundingClientRect();
            var midX = ((e.touches[0].clientX + e.touches[1].clientX) / 2) - rect.left;
            pinchCenterRatio = rect.width > 0 ? Math.max(0, Math.min(1, midX / rect.width)) : 0.5;
        }, { passive: true });

        canvas.addEventListener('touchmove', function (e) {
            if (!isEnabled() || pinchStartDist <= 0 || !e.touches || e.touches.length !== 2) return;
            e.preventDefault();
            var dx = e.touches[1].clientX - e.touches[0].clientX;
            var dy = e.touches[1].clientY - e.touches[0].clientY;
            var dist = Math.hypot(dx, dy);
            if (dist <= 0) return;
            var total = getTotal();
            var maxIdx = Math.max(0, total - 1);
            if (maxIdx < 1) return;
            var cur = getRange();
            var newSpan = Math.max(1, Math.min(maxIdx, Math.round(pinchStartSpan * (pinchStartDist / dist))));
            var centerIdx = cur.start + Math.round(pinchStartSpan * pinchCenterRatio);
            var ns = Math.max(0, Math.min(maxIdx - newSpan, centerIdx - Math.round(newSpan * pinchCenterRatio)));
            onZoom(ns, ns + newSpan);
        }, { passive: false });

        canvas.addEventListener('touchend', function () {
            pinchStartDist = 0;
        }, { passive: true });
    }

    window.MaposCharts = {
        register: register,
        unregister: unregister,
        clearTooltips: clearTooltips,
        attachDailyZoom: attachDailyZoom
    };
})(window, document);
