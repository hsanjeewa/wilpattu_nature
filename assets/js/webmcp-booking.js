/*
 * WebMCP registration for the Booking Request tool (ticket #21).
 *
 * WebMCP is an EXPERIMENTAL Chrome API (webmachinelearning/webmcp explainer)
 * whose shape has already changed once: navigator.modelContext was renamed to
 * document.modelContext in Chrome 150, and registerTool() now takes a single
 * tool object ({ name, description, inputSchema, execute }) and returns a
 * Promise (Chrome 151+). This file is coded against that current shape, with
 * the API access isolated in resolveModelContext() so a future rename only
 * touches one guarded function. If the API is absent — every conventional
 * browser — this script does nothing: no registration, no network calls, no
 * console output.
 *
 * The tool mirrors the Booking Request form (pages/partials/contact.php) and
 * submits to api/booking.php exactly like the Alpine bookingForm() component:
 * JSON POST with the csrf_token read from the form's hidden csrfField input.
 */
(function () {
    'use strict';

    var BOOKING_ENDPOINT = 'api/booking.php';

    /**
     * Resolve the experimental modelContext surface, or null when unsupported.
     * Kept as the single seam against API-shape churn.
     */
    function resolveModelContext() {
        if ('modelContext' in document
            && document.modelContext !== null
            && typeof document.modelContext.registerTool === 'function') {
            return document.modelContext;
        }
        return null;
    }

    /**
     * Read the CSRF token from the booking form's hidden csrfField input,
     * the same source the Alpine form posts with.
     */
    function readCsrfToken() {
        var input = document.querySelector('form input[name="csrf_token"]');
        return input ? input.value : '';
    }

    /**
     * POST a booking request to the existing endpoint and return a
     * human-readable result for the agent.
     */
    async function createBookingRequest(input) {
        var response = await fetch(BOOKING_ENDPOINT, {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({
                name: input.name,
                email: input.email,
                date: input.date,
                guests: input.guests,
                package_id: input.package_id || '',
                message: input.message || '',
                csrf_token: readCsrfToken()
            })
        });

        var data = await response.json().catch(function () { return {}; });

        if (data.success) {
            return 'Booking request submitted successfully for '
                + input.name + ' (' + input.guests + ' guest(s) on ' + input.date
                + '). The Wilpattu Nature team will respond within 24 hours.';
        }

        var detail = data.message || 'The booking endpoint rejected the request.';
        if (data.errors && typeof data.errors === 'object') {
            detail += ' ' + Object.values(data.errors).join(' ');
        }
        throw new Error(detail);
    }

    /**
     * Register the tool when — and only when — the API exists.
     */
    function registerBookingTool() {
        var modelContext = resolveModelContext();
        if (!modelContext) {
            return;
        }

        var registration = modelContext.registerTool({
            name: 'create_booking_request',
            description: 'Submit a safari booking request to Wilpattu Nature. '
                + 'Use when the user wants to book a safari at Wilpattu National Park. '
                + 'Requires their name, email, preferred date, and guest count; '
                + 'a Safari Package and message are optional.',
            inputSchema: {
                type: 'object',
                properties: {
                    name: {
                        type: 'string',
                        description: 'Full name of the lead guest (minimum 2 characters).'
                    },
                    email: {
                        type: 'string',
                        description: 'Email address for the booking confirmation.'
                    },
                    date: {
                        type: 'string',
                        description: 'Preferred safari date (YYYY-MM-DD, must be today or later).'
                    },
                    guests: {
                        type: 'integer',
                        description: 'Number of guests (1-20).',
                        minimum: 1,
                        maximum: 20
                    },
                    package_id: {
                        type: 'integer',
                        description: 'Optional Safari Package ID from the packages listed on the page.'
                    },
                    message: {
                        type: 'string',
                        description: 'Optional notes or special requests for the team.'
                    }
                },
                required: ['name', 'email', 'date', 'guests']
            },
            annotations: {
                // Booking a safari is a real-world, non-reversible action:
                // let agents enforce a confirmation prompt.
                consequentialHint: true,
                readOnlyHint: false
            },
            execute: createBookingRequest
        });

        // registerTool() returns a Promise from Chrome 151; older builds may
        // not. Never surface a rejection to the page console.
        if (registration && typeof registration.catch === 'function') {
            registration.catch(function () { /* registration declined; stay silent */ });
        }
    }

    registerBookingTool();
})();
