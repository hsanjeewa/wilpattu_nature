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
 * reuses the shared BookingSubmitFlow helper so both paths send the same
 * payload, use the same CSRF token handling, and share the same response
 * parsing.
 */
(function () {
    'use strict';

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

    async function createBookingRequest(input) {
        var bookingFlow = window.BookingSubmitFlow;
        if (!bookingFlow) {
            throw new Error('Booking helper unavailable. Please try again.');
        }

        var result = await bookingFlow.submit(input);

        if (result.success) {
            return 'Booking request submitted successfully for '
                + input.name + ' (' + input.guests + ' guest(s) on ' + input.date
                + '). The Wilpattu Nature team will respond within 24 hours.';
        }

        throw new Error(result.message);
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
