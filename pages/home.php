<?php
/**
 * Home Page - Assembles all sections
 */
require_once __DIR__ . '/../includes/functions.php';

$pageTitle = 'Wilpattu Safari Tours | ' . SITE_NAME . ' Sri Lanka';
$pageDescription = 'Book a Wilpattu safari with expert naturalists. Half-day, full-day and night jeep safaris in Sri Lanka\'s largest national park.';
$pageCanonical = '/';
$heroImageSrc = image('hero/hero-elephant.webp');
$pageOgImage = file_exists(__DIR__ . '/../assets/images/og-image.jpg')
    ? canonicalUrl('/assets/images/og-image.jpg')
    : canonicalUrl('/assets/images/hero/hero-elephant.webp');
$pageOgImageAlt = 'Leopard in Wilpattu National Park';

// JSON-LD structured data (home page only): the business as a LocalBusiness
// and a TouristAttraction, cross-referenced by @id. Deliberately no
// aggregateRating - self-serving ratings violate search-engine guidelines.
// Geo coordinates are the verified Hunuwilagama Entrance (8.30755, 80.14805).
$jsonLdImage = $pageOgImage;
$jsonLdAddress = [
    '@type' => 'PostalAddress',
    'streetAddress' => 'Wilpattu National Park',
    'addressRegion' => 'North Western Province',
    'addressCountry' => 'LK',
];
$jsonLdGeo = [
    '@type' => 'GeoCoordinates',
    'latitude' => 8.30755,
    'longitude' => 80.14805,
];
$pageJsonLd = [
    '@context' => 'https://schema.org',
    '@graph' => [
        [
            '@type' => 'LocalBusiness',
            '@id' => canonicalUrl('/') . '#business',
            'name' => SITE_NAME,
            'description' => 'Wilpattu Nature is a safari operator at Wilpattu National Park, Sri Lanka, offering expert-guided half-day, full-day and night Safari Packages with a 90%+ leopard sighting rate.',
            'keywords' => ['Wilpattu safari', 'Wilpattu jeep safari', 'Wilpattu National Park safari'],
            'url' => canonicalUrl('/'),
            'telephone' => PHONE_PRIMARY,
            'email' => EMAIL_PRIMARY,
            'address' => $jsonLdAddress,
            'geo' => $jsonLdGeo,
            'openingHoursSpecification' => [
                '@type' => 'OpeningHoursSpecification',
                'dayOfWeek' => ['Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday', 'Sunday'],
                'opens' => '06:00',
                'closes' => '18:00',
            ],
            'priceRange' => '$55–$95',
            'foundingDate' => '2018',
            'image' => $jsonLdImage,
            'sameAs' => [FACEBOOK_URL, INSTAGRAM_URL, TWITTER_URL, YOUTUBE_URL, TIKTOK_URL],
        ],
        [
            '@type' => 'TouristAttraction',
            '@id' => canonicalUrl('/') . '#attraction',
            'name' => SITE_NAME,
            'description' => 'Expert-guided Wilpattu safari tours in Sri Lanka\'s largest national park, departing from the Hunuwilagama Entrance.',
            'url' => canonicalUrl('/'),
            'address' => $jsonLdAddress,
            'geo' => $jsonLdGeo,
            'image' => $jsonLdImage,
            'provider' => ['@id' => canonicalUrl('/') . '#business'],
        ],
    ],
];

include __DIR__ . '/../includes/header.php';
?>

<!-- Hero Section -->
<?php include __DIR__ . '/partials/hero.php'; ?>

<!-- Trust / Proof Strip -->
<?php include __DIR__ . '/partials/trust-strip.php'; ?>

<!-- Why Choose Us Section -->
<?php include __DIR__ . '/partials/why-choose-us.php'; ?>

<!-- Safari Packages Section -->
<?php include __DIR__ . '/partials/packages.php'; ?>

<!-- Safari Operations Section -->
<?php include __DIR__ . '/partials/safari-ops.php'; ?>

<!-- Wildlife Wonders Gallery Section -->
<?php include __DIR__ . '/partials/wildlife-wonders.php'; ?>

<!-- Contact / Booking Section -->
<?php include __DIR__ . '/partials/contact.php'; ?>

<!-- WebMCP: register the create_booking_request tool for AI-capable browsers.
     Deferred, fully feature-detected; a no-op everywhere else (ticket #21). -->
<script defer src="/assets/js/webmcp-booking.js"></script>

<?php include __DIR__ . '/../includes/footer.php'; ?>
