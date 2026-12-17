/**
 * Booking forms on the public site: date pairing, strict email check, and the
 * home page "Request your stay" form, which only submits when every field is valid.
 * The server checks the same rules again (StayBookingController).
 */
(function (global) {
    'use strict';

    // name@domain.tld — no spaces, one @, no empty or doubled dots, 2+ letter TLD.
    var EMAIL_RE = /^[A-Za-z0-9.!#$%&'*+/=?^_`{|}~-]+@[A-Za-z0-9](?:[A-Za-z0-9-]{0,61}[A-Za-z0-9])?(?:\.[A-Za-z0-9](?:[A-Za-z0-9-]{0,61}[A-Za-z0-9])?)*\.[A-Za-z]{2,}$/;

    function isValidEmail(value) {
        var email = String(value || '').trim();
        if (email.length > 255 || email.indexOf('..') !== -1) return false;
        var local = email.split('@')[0] || '';
        if (local.charAt(0) === '.' || local.charAt(local.length - 1) === '.') return false;
        return EMAIL_RE.test(email);
    }

    function addDays(iso, days) {
        var d = new Date(iso + 'T12:00:00');
        if (isNaN(d.getTime())) return '';
        d.setDate(d.getDate() + days);
        return d.toISOString().slice(0, 10);
    }

    function pairDates(scope) {
        var dateIn = scope.querySelector('.js-date-in');
        var dateOut = scope.querySelector('.js-date-out');
        if (!dateIn || !dateOut) return;
        function sync() {
            if (!dateIn.value) return;
            var next = addDays(dateIn.value, 1);
            dateOut.min = next;
            if (!dateOut.value || dateOut.value <= dateIn.value) {
                dateOut.value = next;
            }
        }
        dateIn.addEventListener('change', sync);
        sync();
    }

    function setInvalid(el, invalid, message) {
        if (!el) return;
        el.classList.toggle('is-invalid', invalid);
        if (invalid) {
            el.setAttribute('aria-invalid', 'true');
            var fb = el.parentElement && el.parentElement.querySelector('.invalid-feedback');
            if (fb && message) fb.textContent = message;
        } else {
            el.removeAttribute('aria-invalid');
        }
    }

    function bindStrictEmail(input) {
        if (!input || input.dataset.strictEmailBound) return;
        input.dataset.strictEmailBound = '1';
        function check(showEmpty) {
            var value = input.value.trim();
            if (!value) {
                input.classList.remove('is-valid');
                setInvalid(input, !!showEmpty, 'Please enter your email address.');
                return false;
            }
            var ok = isValidEmail(value);
            setInvalid(input, !ok, 'Enter a valid email address, like name@example.com.');
            input.classList.toggle('is-valid', ok);
            return ok;
        }
        input.addEventListener('blur', function () { check(false); });
        input.addEventListener('input', function () {
            if (input.classList.contains('is-invalid') || input.classList.contains('is-valid')) check(false);
        });
        input._strictEmailCheck = check;
    }

    function capacityMessage(form) {
        var room = form.querySelector('[name="room_id"]');
        var opt = room && room.options[room.selectedIndex];
        var max = opt ? parseInt(opt.getAttribute('data-max-guests'), 10) : 0;
        if (!max) return '';
        var adults = parseInt((form.querySelector('[name="adults"]') || {}).value, 10) || 0;
        var children = parseInt((form.querySelector('[name="children"]') || {}).value, 10) || 0;
        if (adults + children <= max) return '';
        return opt.textContent.split('—')[0].trim() + ' sleeps up to ' + max + ' guest' + (max === 1 ? '' : 's') +
            ' in total. Reduce the guests, or use the full booking page to add another room.';
    }

    function syncCapacity(form) {
        var box = form.querySelector('[data-qb-capacity]');
        var msg = capacityMessage(form);
        if (box) {
            box.classList.toggle('d-none', !msg);
            box.querySelector('.alert').textContent = msg;
        }
        return msg;
    }

    function bindQuickBooking(form) {
        if (form.dataset.quickBound) return;
        form.dataset.quickBound = '1';
        var email = form.querySelector('.js-strict-email');
        bindStrictEmail(email);

        ['room_id', 'adults', 'children'].forEach(function (name) {
            var el = form.querySelector('[name="' + name + '"]');
            if (el) el.addEventListener('change', function () { syncCapacity(form); });
            if (el) el.addEventListener('input', function () { syncCapacity(form); });
        });
        form.querySelectorAll('input, select, textarea').forEach(function (el) {
            el.addEventListener('change', function () {
                if (el !== email && el.classList.contains('is-invalid')) setInvalid(el, false);
            });
        });

        form.addEventListener('submit', function (e) {
            var first = null;
            function fail(el, message) {
                setInvalid(el, true, message);
                if (!first) first = el;
            }
            var room = form.querySelector('[name="room_id"]');
            var dateIn = form.querySelector('[name="check_in"]');
            var dateOut = form.querySelector('[name="check_out"]');
            var fname = form.querySelector('[name="guest_first_name"]');
            var lname = form.querySelector('[name="guest_last_name"]');
            var terms = form.querySelector('[name="terms_accepted"]');
            var adults = form.querySelector('[name="adults"]');
            var today = new Date().toISOString().slice(0, 10);

            if (!room.value) fail(room, 'Please choose a room.');
            if (!dateIn.value || dateIn.value < today) fail(dateIn, 'Choose a check-in date from today.');
            if (!dateOut.value || dateOut.value <= dateIn.value) fail(dateOut, 'Check-out must be after check-in.');
            if (!(parseInt(adults.value, 10) >= 1)) fail(adults, 'At least 1 adult.');
            if (!fname.value.trim()) fail(fname, 'Please enter your first name.');
            if (!lname.value.trim()) fail(lname, 'Please enter your last name.');
            if (!email._strictEmailCheck(true)) {
                if (!first) first = email;
            }
            if (!terms.checked) fail(terms, 'Please accept the hotel policy and terms.');
            var capacity = syncCapacity(form);
            if (capacity && !first) first = adults;

            if (first) {
                e.preventDefault();
                first.focus({ preventScroll: true });
                first.scrollIntoView({ behavior: 'smooth', block: 'center' });
                return;
            }
            var btn = form.querySelector('[type="submit"]');
            if (btn) {
                btn.disabled = true;
                btn.innerHTML = 'Sending… <i class="fas fa-spinner fa-spin" aria-hidden="true"></i>';
            }
        });
        syncCapacity(form);
    }

    function init() {
        document.querySelectorAll('form').forEach(function (form) {
            if (form.querySelector('.js-date-in')) pairDates(form);
        });
        document.querySelectorAll('.js-strict-email').forEach(bindStrictEmail);
        document.querySelectorAll('.js-quick-booking').forEach(bindQuickBooking);
    }

    global.IsangeEmail = { isValid: isValidEmail };

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', init);
    } else {
        init();
    }
})(window);
