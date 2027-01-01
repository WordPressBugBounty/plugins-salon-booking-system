/**
 * New booking form design (SLN_Helper_BookingFormV2): small extras on top of salon.js.
 * Loaded only when the setting is on. It only adds elements with sln-v2-* classes
 * and never changes the markup salon.js and the add-ons read (.minute spans, inputs).
 *
 * Time slots: a "Morning / Afternoon / Evening" label before the first shown slot
 * of each part of the day, when the shown slots fall in more than one part.
 * "Shown" counts the fully booked slots Smart Waitlist reveals for its waiting list.
 */
(function () {
    'use strict';

    var txt = window.slnBookingFormV2 || {};
    var groups = [
        { key: 'morning', until: 12, label: txt.morning || 'Morning' },
        { key: 'afternoon', until: 17, label: txt.afternoon || 'Afternoon' },
        { key: 'evening', until: 24, label: txt.evening || 'Evening' }
    ];

    function groupOf(slot) {
        var hours = parseInt(slot.getAttribute('data-ymd') || '', 10);
        if (isNaN(hours)) {
            return null;
        }
        for (var i = 0; i < groups.length; i++) {
            if (hours < groups[i].until) {
                return groups[i];
            }
        }
        return null;
    }

    function label(cell) {
        var old = cell.querySelectorAll('.sln-v2-slotgroup');
        for (var i = 0; i < old.length; i++) {
            old[i].parentNode.removeChild(old[i]);
        }

        // shown = not display:none (free slots, plus waiting-list slots unless hidden)
        var free = Array.prototype.filter.call(cell.querySelectorAll('.minute'), function (m) {
            return window.getComputedStyle(m).display !== 'none';
        });
        var firsts = [];
        var seen = {};
        for (var j = 0; j < free.length; j++) {
            var g = groupOf(free[j]);
            if (g && !seen[g.key]) {
                seen[g.key] = true;
                firsts.push({ slot: free[j], group: g });
            }
        }
        if (firsts.length < 2) {
            return;
        }
        for (var k = 0; k < firsts.length; k++) {
            // a div, not a span: the picker's click handler treats every span as a time or month
            var el = document.createElement('div');
            el.className = 'sln-v2-slotgroup sln-v2-slotgroup--' + firsts[k].group.key;
            el.setAttribute('aria-hidden', 'true');
            el.textContent = firsts[k].group.label;
            firsts[k].slot.parentNode.insertBefore(el, firsts[k].slot);
        }
    }

    var pending = false;
    var observer = null;

    function run() {
        pending = false;
        if (observer) {
            observer.disconnect();
        }
        // the date step, and the reschedule form in Booking My Account
        var cells = document.querySelectorAll('#sln-salon-booking.sln-v2 #sln_time .datetimepicker-minutes td, #sln-salon.sln-v2 .sln-reschedule-form .datetimepicker-minutes td');
        for (var i = 0; i < cells.length; i++) {
            label(cells[i]);
        }
        watch();
    }

    function schedule() {
        if (!pending) {
            pending = true;
            window.requestAnimationFrame(run);
        }
    }

    function watch() {
        // [salon] prints #sln-salon; [salon_booking] used alone only #sln-salon-booking
        var root = document.getElementById('sln-salon') || document.getElementById('sln-salon-booking');
        if (!root || !window.MutationObserver) {
            return;
        }
        if (!observer) {
            observer = new MutationObserver(function (records) {
                for (var i = 0; i < records.length; i++) {
                    var t = records[i].target;
                    // slot classes change, or Smart Waitlist's "Hide unavailable slots" switch
                    if (t.nodeType === 1 && t.closest && (t.closest('#sln_time') || t.closest('.sln-reschedule-form') || t.id === 'salon-step-date')) {
                        schedule();
                        return;
                    }
                    // the whole step is replaced by AJAX: #sln_time comes in as a new node
                    if (records[i].addedNodes.length && root.querySelector('#sln_time')) {
                        schedule();
                        return;
                    }
                }
            });
        }
        observer.observe(root, { childList: true, subtree: true, attributes: true, attributeFilter: ['class'] });
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', schedule);
    } else {
        schedule();
    }
})();

/*
 * Service counters (variable duration / quantity): the "duration · price" line
 * follows the counter, and a service with a count above zero gets the selected frame.
 * salon.js owns the counter; this only reads sln[service_count][ID].
 */
(function () {
    'use strict';

    var pending = false;

    function sync() {
        pending = false;
        var items = document.querySelectorAll('.sln-v2 .sln-service');
        for (var i = 0; i < items.length; i++) {
            var input = items[i].querySelector('.sln-service-count-input');
            if (!input) {
                continue;
            }
            var n = parseInt(input.value, 10) || 0;
            items[i].classList.toggle('sln-v2-has-count', n > 0);
            var meta = items[i].querySelector('.sln-v2-svc__meta[data-sln-v2-texts]');
            if (meta) {
                var texts;
                try {
                    texts = JSON.parse(meta.getAttribute('data-sln-v2-texts'));
                } catch (e) {
                    continue;
                }
                var text = texts[String(Math.max(1, n))];
                if (text && meta.textContent !== text) {
                    meta.textContent = text;
                }
            }
        }
    }

    function schedule() {
        if (!pending) {
            pending = true;
            window.requestAnimationFrame(sync);
        }
    }

    document.addEventListener('click', function (e) {
        if (e.target.closest && e.target.closest('.sln-service-variable-duration')) {
            window.setTimeout(schedule, 0);
        }
    });

    function start() {
        schedule();
        var root = document.getElementById('sln-salon') || document.getElementById('sln-salon-booking');
        if (root && window.MutationObserver) {
            var counterObserver = new MutationObserver(schedule);
            counterObserver.observe(root, { childList: true, subtree: true });
        }
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', start);
    } else {
        start();
    }
})();

/*
 * Service categories: a row of filter pills ("All" + one per category) in place
 * of the classic accordion. The classic markup stays as it is (panels, headings,
 * fields); the pills only show or hide whole panels. Services without a category
 * (outside the panels) show under "All".
 */
(function () {
    'use strict';

    var allLabel = (window.slnBookingFormV2 && window.slnBookingFormV2.all) || 'All';
    var current = 'all';
    var pending = false;

    function apply(list) {
        var panels = list.querySelectorAll(':scope > .sln-panel');
        for (var i = 0; i < panels.length; i++) {
            panels[i].hidden = current !== 'all' && panels[i].getAttribute('data-sln-v2-cat') !== current;
        }
        var loose = list.querySelectorAll(':scope > .sln-service');
        for (var j = 0; j < loose.length; j++) {
            loose[j].hidden = current !== 'all';
        }
        list.classList.toggle('sln-v2-cats-filtered', current !== 'all');
        var bar = list.previousElementSibling;
        if (bar && bar.classList.contains('sln-v2-cats')) {
            var pills = bar.querySelectorAll('button');
            for (var k = 0; k < pills.length; k++) {
                var on = pills[k].getAttribute('data-cat') === current;
                pills[k].classList.toggle('is-active', on);
                pills[k].setAttribute('aria-pressed', on ? 'true' : 'false');
            }
        }
    }

    function pill(label, cat) {
        var b = document.createElement('button');
        b.type = 'button';
        b.className = 'sln-v2-cats__pill';
        b.setAttribute('data-cat', cat);
        b.textContent = label;
        return b;
    }

    function build() {
        pending = false;
        var lists = document.querySelectorAll('.sln-v2 .sln-service-list');
        for (var i = 0; i < lists.length; i++) {
            var list = lists[i];
            if (list.getAttribute('data-sln-v2-cats')) {
                continue;
            }
            var panels = list.querySelectorAll(':scope > .sln-panel');
            if (panels.length < 2) {
                continue;
            }
            list.setAttribute('data-sln-v2-cats', '1');
            list.classList.add('sln-v2-cats-on');

            var bar = document.createElement('div');
            bar.className = 'sln-v2-cats';
            bar.setAttribute('role', 'toolbar');
            bar.appendChild(pill(allLabel, 'all'));
            for (var p = 0; p < panels.length; p++) {
                var h = panels[p].querySelector('.sln-panel-heading');
                var name = h ? h.textContent.trim() : '';
                if (!name) {
                    continue;
                }
                var id = h.getAttribute('href') || ('cat' + p);
                panels[p].setAttribute('data-sln-v2-cat', id);
                bar.appendChild(pill(name, id));
            }
            bar.setAttribute('aria-label', allLabel);
            list.parentNode.insertBefore(bar, list);

            // the selected category survives the AJAX redraw only if it still exists
            if (current !== 'all' && !list.querySelector('[data-sln-v2-cat="' + current.replace(/"/g, '') + '"]')) {
                current = 'all';
            }
            apply(list);
        }
    }

    function schedule() {
        if (!pending) {
            pending = true;
            window.requestAnimationFrame(build);
        }
    }

    document.addEventListener('click', function (e) {
        var b = e.target.closest && e.target.closest('.sln-v2-cats__pill');
        if (!b) {
            return;
        }
        e.preventDefault();
        current = b.getAttribute('data-cat');
        var list = b.parentNode.nextElementSibling;
        if (list) {
            apply(list);
        }
        b.scrollIntoView({ block: 'nearest', inline: 'nearest' });
    });

    function start() {
        schedule();
        var root = document.getElementById('sln-salon') || document.getElementById('sln-salon-booking');
        if (root && window.MutationObserver) {
            var catObserver = new MutationObserver(schedule);
            catObserver.observe(root, { childList: true, subtree: true });
        }
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', start);
    } else {
        start();
    }
})();
