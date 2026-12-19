/**
 * Year in review (pilot/recap): reveal animations, animated counters and the 3D globe.
 * The page is fully rendered by the server; this script only adds motion and the globe.
 */
(function () {
    'use strict';

    var root = document.getElementById('year-recap');
    if (!root) {
        return;
    }

    var reducedMotion = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;
    var lang = document.documentElement.lang || undefined;
    var numberFormat = new Intl.NumberFormat(lang);

    /* ------------------------------------------------------------------
     * Counters
     * ------------------------------------------------------------------ */

    function formatValue(value, format) {
        if (format === 'hm') {
            var hours = Math.floor(value / 60);
            var minutes = Math.round(value % 60);
            return hours + ':' + (minutes < 10 ? '0' : '') + minutes;
        }
        return numberFormat.format(Math.round(value));
    }

    function animateCounter(el) {
        var target = parseInt(el.getAttribute('data-count-to'), 10);
        var finalText = el.textContent;
        if (!target || reducedMotion) {
            return;
        }
        var format = el.getAttribute('data-format');
        var duration = 1400;
        var start = null;

        function step(timestamp) {
            if (start === null) {
                start = timestamp;
            }
            var progress = Math.min((timestamp - start) / duration, 1);
            var eased = 1 - Math.pow(1 - progress, 3);
            el.textContent = formatValue(target * eased, format);
            if (progress < 1) {
                window.requestAnimationFrame(step);
            } else {
                // Keep the server formatted value
                el.textContent = finalText;
            }
        }

        el.textContent = formatValue(0, format);
        window.requestAnimationFrame(step);
    }

    /* ------------------------------------------------------------------
     * Reveal on scroll
     * ------------------------------------------------------------------ */

    if (!reducedMotion && 'IntersectionObserver' in window) {
        root.classList.add('js-animate');
        var revealObserver = new IntersectionObserver(function (entries) {
            entries.forEach(function (entry) {
                if (!entry.isIntersecting) {
                    return;
                }
                entry.target.classList.add('is-visible');
                entry.target.querySelectorAll('[data-count-to]').forEach(animateCounter);
                revealObserver.unobserve(entry.target);
            });
        }, {threshold: 0.15});

        root.querySelectorAll('.yr-reveal').forEach(function (el) {
            revealObserver.observe(el);
        });
    }

    /* ------------------------------------------------------------------
     * Globe
     * ------------------------------------------------------------------ */

    var container = document.getElementById('yr-globe');
    if (!container) {
        return;
    }

    var data = JSON.parse(container.getAttribute('data-globe') || '{"arcs":[],"airports":[]}');
    var labels = JSON.parse(container.getAttribute('data-labels') || '{}');

    function showMessage(text) {
        var message = document.createElement('div');
        message.className = 'yr-globe-message';
        message.textContent = text;
        container.appendChild(message);
    }

    function hasWebGl() {
        try {
            var canvas = document.createElement('canvas');
            return !!(window.WebGLRenderingContext && (canvas.getContext('webgl2') || canvas.getContext('webgl')));
        } catch (e) {
            return false;
        }
    }

    if (typeof window.Globe !== 'function' || !hasWebGl()) {
        showMessage(labels.noWebgl || '');
        return;
    }

    function escapeHtml(text) {
        var div = document.createElement('div');
        div.textContent = text == null ? '' : String(text);
        return div.innerHTML;
    }

    // Resolve the theme accent (any CSS colour) into its RGB components
    function accentRgb() {
        var probe = document.createElement('span');
        probe.style.color = getComputedStyle(root).getPropertyValue('--recap-accent').trim() || '#0d6efd';
        probe.style.display = 'none';
        root.appendChild(probe);
        var rgb = getComputedStyle(probe).color.match(/\d+(\.\d+)?/g) || [13, 110, 253];
        root.removeChild(probe);
        return rgb.slice(0, 3).map(Number);
    }

    var rgb = accentRgb();
    function accent(alpha) {
        return 'rgba(' + rgb[0] + ',' + rgb[1] + ',' + rgb[2] + ',' + alpha + ')';
    }

    function plural(n, one, many) {
        return n + ' ' + (n === 1 ? one : many);
    }

    var maxCount = data.arcs.reduce(function (max, arc) { return Math.max(max, arc.count); }, 1);
    var maxVisits = data.airports.reduce(function (max, ap) { return Math.max(max, ap.visits); }, 1);
    var topAirport = data.airports[0] || null;

    var globe = new window.Globe(container, {animateIn: !reducedMotion})
        .backgroundColor('rgba(0,0,0,0)')
        .showAtmosphere(true)
        .atmosphereColor(accent(1))
        .atmosphereAltitude(0.18)
        // Flights
        .arcsData(data.arcs)
        .arcColor(function (arc) {
            var strength = 0.55 + 0.45 * (arc.count / maxCount);
            return [accent(0.35 * strength), accent(strength), 'rgba(255,255,255,' + (0.85 * strength) + ')'];
        })
        .arcStroke(function (arc) { return Math.min(0.5 + 0.25 * Math.log2(arc.count + 1), 1.4); })
        .arcAltitudeAutoScale(0.42)
        .arcDashLength(reducedMotion ? 1 : 0.55)
        .arcDashGap(reducedMotion ? 0 : 0.18)
        .arcDashInitialGap(function () { return reducedMotion ? 0 : Math.random(); })
        .arcDashAnimateTime(reducedMotion ? 0 : function (arc) { return 2600 + 400 * Math.min(arc.count, 5); })
        .arcLabel(function (arc) {
            return '<div class="yr-globe-tooltip"><strong>' + escapeHtml(arc.from) + ' → ' + escapeHtml(arc.to) + '</strong><br>' +
                escapeHtml(plural(arc.count, labels.flight, labels.flights)) + '</div>';
        })
        // Airports
        .pointsData(data.airports)
        .pointLat('lat')
        .pointLng('lng')
        .pointColor(function () { return 'rgba(255,255,255,0.95)'; })
        .pointAltitude(function (ap) { return 0.01 + 0.06 * (ap.visits / maxVisits); })
        .pointRadius(function (ap) { return 0.22 + 0.25 * (ap.visits / maxVisits); })
        .pointsMerge(false)
        .pointLabel(function (ap) {
            return '<div class="yr-globe-tooltip"><strong>' + escapeHtml(ap.icao) + '</strong> ' + escapeHtml(ap.name) + '<br>' +
                escapeHtml(plural(ap.visits, labels.visit, labels.visits)) + '</div>';
        })
        // Pulse on the most visited airport
        .ringsData(topAirport && !reducedMotion ? [topAirport] : [])
        .ringLat('lat')
        .ringLng('lng')
        .ringColor(function () { return function (t) { return accent(1 - t); }; })
        .ringMaxRadius(3.5)
        .ringPropagationSpeed(2.5)
        .ringRepeatPeriod(1400);

    // Dark ocean
    var material = globe.globeMaterial();
    material.color.set('#16203a');
    material.emissive.set('#0b1226');
    material.emissiveIntensity = 0.6;
    material.shininess = 0.4;

    // Land as dots (countries from Natural Earth via world-atlas)
    if (window.topojson) {
        fetch('https://cdn.jsdelivr.net/npm/world-atlas@2.0.2/countries-110m.json')
            .then(function (response) { return response.json(); })
            .then(function (world) {
                var countries = window.topojson.feature(world, world.objects.countries).features;
                globe
                    .hexPolygonsData(countries)
                    .hexPolygonResolution(3)
                    .hexPolygonMargin(0.35)
                    .hexPolygonUseDots(true)
                    .hexPolygonAltitude(0.004)
                    .hexPolygonColor(function () { return 'rgba(255,255,255,0.45)'; });
            })
            .catch(function () {
                // The globe still works without the land layer
            });
    }

    // Camera: start over the most visited airport and spin slowly until the user interacts
    // Closer on wide screens, where the card is taller
    var altitude = container.clientWidth >= 768 ? 1.55 : 1.8;
    if (topAirport) {
        globe.pointOfView({lat: topAirport.lat, lng: topAirport.lng, altitude: altitude}, 0);
    }

    var controls = globe.controls();
    controls.enableZoom = false; // keeps the page scrollable with the mouse wheel
    controls.autoRotate = !reducedMotion;
    controls.autoRotateSpeed = 0.5;
    controls.addEventListener('start', function () {
        controls.autoRotate = false;
    });

    root.querySelectorAll('[data-globe-zoom]').forEach(function (button) {
        button.addEventListener('click', function () {
            var pov = globe.pointOfView();
            var factor = button.getAttribute('data-globe-zoom') === 'in' ? 0.75 : 1.33;
            var next = Math.min(Math.max(pov.altitude * factor, 0.6), 4);
            controls.autoRotate = false;
            globe.pointOfView({lat: pov.lat, lng: pov.lng, altitude: next}, 600);
        });
    });

    // Fit the canvas to its container
    function resize() {
        globe.width(container.clientWidth).height(container.clientHeight);
    }
    resize();
    if ('ResizeObserver' in window) {
        new ResizeObserver(resize).observe(container);
    } else {
        window.addEventListener('resize', resize);
    }

    // Save battery: stop rendering while the globe is off screen
    if ('IntersectionObserver' in window) {
        new IntersectionObserver(function (entries) {
            entries.forEach(function (entry) {
                if (entry.isIntersecting) {
                    globe.resumeAnimation();
                } else {
                    globe.pauseAnimation();
                }
            });
        }).observe(container);
    }
})();
