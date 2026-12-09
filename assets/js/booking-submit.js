/*
 * Shared booking submission helper for the contact form and WebMCP tool.
 *
 * Keeps the booking endpoint and CSRF token handling in one place so the two
 * entry points stay in sync.
 */
(function () {
    'use strict';

    var BOOKING_ENDPOINT = 'api/booking.php';

    function readCsrfToken() {
        var input = document.querySelector('form input[name="csrf_token"]');
        return input ? input.value : '';
    }

    function buildPayload(input) {
        return {
            name: input.name,
            email: input.email,
            date: input.date,
            guests: input.guests,
            package_id: input.package_id || '',
            message: input.message || '',
            csrf_token: readCsrfToken()
        };
    }

    async function submit(input) {
        var response = await fetch(BOOKING_ENDPOINT, {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify(buildPayload(input))
        });

        return response.json().catch(function () {
            return {};
        });
    }

    window.BookingSubmitFlow = {
        endpoint: BOOKING_ENDPOINT,
        readCsrfToken: readCsrfToken,
        buildPayload: buildPayload,
        submit: submit
    };
})();
