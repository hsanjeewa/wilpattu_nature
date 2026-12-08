<?php
/**
 * Wilpattu Nature - Validation Tests
 * 
 * Run this file to validate the website installation:
 * php tests/validate.php
 */

require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/functions.php';

class Validator {
    private $errors = [];
    private $warnings = [];
    private $passed = [];
    
    public function test($name, $condition, $errorMsg, $isWarning = false) {
        if ($condition) {
            $this->passed[] = $name;
            echo "✓ PASS: $name\n";
            return true;
        } else {
            if ($isWarning) {
                $this->warnings[] = "$name: $errorMsg";
                echo "⚠ WARNING: $name - $errorMsg\n";
            } else {
                $this->errors[] = "$name: $errorMsg";
                echo "✗ FAIL: $name - $errorMsg\n";
            }
            return false;
        }
    }
    
    public function getResults() {
        return [
            'passed' => count($this->passed),
            'warnings' => count($this->warnings),
            'errors' => count($this->errors),
            'total' => count($this->passed) + count($this->warnings) + count($this->errors)
        ];
    }
    
    public function hasErrors() {
        return count($this->errors) > 0;
    }
}

$validator = new Validator();

echo "========================================\n";
echo "  Wilpattu Nature - Validation Tests\n";
echo "========================================\n\n";

// Test 1: PHP Version
echo "--- PHP Environment ---\n";
$validator->test(
    'PHP Version >= 8.0',
    PHP_VERSION_ID >= 80000,
    'PHP version ' . PHP_VERSION . ' is too old. Requires PHP 8.0+'
);

// Test 2: Required Extensions
echo "\n--- Required Extensions ---\n";
$requiredExtensions = ['sqlite3', 'pdo', 'json', 'session'];
foreach ($requiredExtensions as $ext) {
    $validator->test(
        "Extension: $ext",
        extension_loaded($ext),
        "Extension $ext is not loaded"
    );
}

// Test 3: Directory Structure
echo "\n--- Directory Structure ---\n";
$requiredDirs = [
    'database',
    'includes',
    'pages',
    'pages/partials',
    'api',
    'assets',
    'assets/css',
    'assets/js',
    'assets/images',
    'assets/images/hero',
    'assets/images/packages',
    'assets/images/gallery'
];

foreach ($requiredDirs as $dir) {
    $validator->test(
        "Directory: $dir",
        is_dir(__DIR__ . '/../' . $dir),
        "Directory $dir does not exist"
    );
}

// Test 4: Required Files
echo "\n--- Required Files ---\n";
$requiredFiles = [
    'index.php',
    'config.php',
    '.htaccess',
    'includes/db.php',
    'includes/functions.php',
    'includes/header.php',
    'includes/footer.php',
    'api/booking.php',
    'pages/home.php',
    'pages/gallery.php',
    'pages/partials/hero.php',
    'pages/partials/why-choose-us.php',
    'pages/partials/packages.php',
    'pages/partials/safari-ops.php',
    'pages/partials/wildlife-wonders.php',
    'pages/partials/contact.php'
];

foreach ($requiredFiles as $file) {
    $validator->test(
        "File: $file",
        file_exists(__DIR__ . '/../' . $file),
        "File $file does not exist"
    );
}

// Test 5: Database
echo "\n--- Database ---\n";
try {
    $db = Database::getInstance();
    $validator->test(
        'Database Connection',
        true,
        'Failed to connect to database'
    );
    
    // Check tables
    $tables = ['packages', 'gallery_images', 'bookings', 'settings'];
    foreach ($tables as $table) {
        $result = $db->query("SELECT name FROM sqlite_master WHERE type='table' AND name='$table'");
        $validator->test(
            "Table: $table",
            $result->fetchArray() !== false,
            "Table $table does not exist"
        );
    }
    
    // Check packages data
    $packages = $db->getPackages();
    $validator->test(
        'Packages Data',
        count($packages) >= 5,
        'Expected at least 5 packages, found ' . count($packages)
    );
    
    // Check gallery data
    $gallery = $db->getGalleryImages();
    $validator->test(
        'Gallery Images Data',
        count($gallery) >= 7,
        'Expected at least 7 gallery images, found ' . count($gallery)
    );
    
} catch (Exception $e) {
    $validator->test('Database Connection', false, $e->getMessage());
}

// Test 6: Images
echo "\n--- Images ---\n";
$requiredImageOptions = [
    ['assets/images/logo.png'],
    [
        'assets/images/hero/hero-elephant.jpg',
        'assets/images/hero/hero-elephant.jpeg',
        'assets/images/hero/hero-elephant.webp'
    ],
    [
        'assets/images/packages/package-half-day.jpg',
        'assets/images/packages/package-half-day.jpeg',
        'assets/images/packages/package-half-day.webp'
    ],
    [
        'assets/images/packages/package-full-day.jpg',
        'assets/images/packages/package-full-day.jpeg',
        'assets/images/packages/package-full-day.webp'
    ],
    [
        'assets/images/packages/package-extended.jpg',
        'assets/images/packages/package-extended.jpeg',
        'assets/images/packages/package-extended.webp'
    ],
    [
        'assets/images/packages/package-night.jpg',
        'assets/images/packages/package-night.jpeg',
        'assets/images/packages/package-night.webp'
    ],
    [
        'assets/images/packages/package-ruins.jpg',
        'assets/images/packages/package-ruins.jpeg',
        'assets/images/packages/package-ruins.webp'
    ]
];

foreach ($requiredImageOptions as $options) {
    $label = $options[0];
    $exists = false;
    foreach ($options as $imageOption) {
        if (file_exists(__DIR__ . '/../' . $imageOption)) {
            $exists = true;
            break;
        }
    }
    $validator->test(
        "Image: $label",
        $exists,
        'None of the expected image variants exist: ' . implode(', ', $options)
    );
}

// Count gallery images (including subdirectories)
$galleryDir = __DIR__ . '/../assets/images/gallery';
if (is_dir($galleryDir)) {
    $galleryImages = array_merge(
        glob($galleryDir . '/*.jpg'),
        glob($galleryDir . '/*.jpeg'),
        glob($galleryDir . '/*/*.jpg'),
        glob($galleryDir . '/*/*.jpeg')
    );
    $validator->test(
        'Gallery Images Count',
        count($galleryImages) >= 7,
        'Expected at least 7 gallery images, found ' . count($galleryImages)
    );
}

// Test 6b: Gallery WebP
echo "\n--- Gallery WebP ---\n";
try {
    $db = Database::getInstance();
    $webpMissing = [];
    foreach ($db->getGalleryImages() as $galleryImage) {
        $resolved = image('gallery/' . $galleryImage['filename']);
        if (substr($resolved, -5) !== '.webp' || !file_exists(__DIR__ . '/../' . $resolved)) {
            $webpMissing[] = $galleryImage['filename'];
        }
    }
    $validator->test(
        'Gallery images resolve to WebP',
        count($webpMissing) === 0,
        'Not resolved to an existing .webp: ' . implode(', ', $webpMissing)
    );
} catch (Exception $e) {
    $validator->test('Gallery images resolve to WebP', false, $e->getMessage());
}

$validator->test(
    'Image helper falls back when no WebP exists',
    image('logo.png') === 'assets/images/logo.png',
    'image(\'logo.png\') should return the original path when no .webp sibling exists'
);

$validator->test(
    'Image helper passes WebP paths through unchanged',
    image('hero/hero-elephant.webp') === 'assets/images/hero/hero-elephant.webp',
    'image() should return .webp input unchanged'
);

// Test 7: File Permissions
echo "\n--- File Permissions ---\n";
$validator->test(
    'Database Directory Writable',
    is_writable(__DIR__ . '/../database') || is_writable(dirname(DB_PATH)),
    'Database directory is not writable',
    true // Warning only
);

// Test 8: Configuration
echo "\n--- Configuration ---\n";
$validator->test(
    'Site Name Defined',
    defined('SITE_NAME') && !empty(SITE_NAME),
    'SITE_NAME is not defined'
);

$validator->test(
    'Contact Info Defined',
    defined('PHONE_PRIMARY') && defined('EMAIL_PRIMARY'),
    'Contact information is not defined'
);

// Test 9: Functions
echo "\n--- Functions ---\n";
$requiredFunctions = [
    'e', 'asset', 'image', 'formatPrice', 'csrfField', 
    'verifyCsrfToken', 'isValidEmail', 'getNavigation',
    'getFeatures', 'getSafariInclusions', 'getSafariTimings',
    'canonicalUrl'
];

foreach ($requiredFunctions as $func) {
    $validator->test(
        "Function: $func()",
        function_exists($func),
        "Function $func() does not exist"
    );
}

// Test 10: Head Metadata (per-page title, description, canonical, social)
echo "\n--- Head Metadata ---\n";

/**
 * Render a page through the router and return the HTML output.
 */
function renderPage($page) {
    $_GET['page'] = $page;
    ob_start();
    include __DIR__ . '/../index.php';
    return ob_get_clean();
}

/**
 * Return the first capture group for $pattern in $html, or null.
 */
function firstMatch($pattern, $html) {
    return preg_match($pattern, $html, $m) ? $m[1] : null;
}

$homeHtml = renderPage('home');
$galleryHtml = renderPage('gallery');

// Per-page meta descriptions: present, unique, keyword-aware, sane length
$homeDescription = firstMatch('/<meta name="description" content="([^"]*)"/', $homeHtml);
$galleryDescription = firstMatch('/<meta name="description" content="([^"]*)"/', $galleryHtml);

$validator->test(
    'Home Meta Description',
    !empty($homeDescription) && strlen($homeDescription) <= 160,
    'Home page must render a meta description of 1-160 characters'
);
$validator->test(
    'Gallery Meta Description',
    !empty($galleryDescription) && strlen($galleryDescription) <= 160,
    'Gallery page must render a meta description of 1-160 characters'
);
$validator->test(
    'Meta Descriptions Are Unique',
    $homeDescription !== $galleryDescription,
    'Home and Gallery render identical meta descriptions'
);
$validator->test(
    'Home Description Is Keyword-Aware',
    $homeDescription !== null && stripos($homeDescription, 'Wilpattu') !== false && stripos($homeDescription, 'safari') !== false,
    'Home description should mention Wilpattu and safari'
);
$validator->test(
    'Gallery Description Is Keyword-Aware',
    $galleryDescription !== null && stripos($galleryDescription, 'Wilpattu') !== false,
    'Gallery description should mention Wilpattu'
);

// Canonical URLs: exactly one per page, matching the canonical slug map
// (see docs/adr/0001-canonical-url-strategy.md)
preg_match_all('/<link rel="canonical" href="([^"]*)"/', $homeHtml, $homeCanonicals);
preg_match_all('/<link rel="canonical" href="([^"]*)"/', $galleryHtml, $galleryCanonicals);

$validator->test(
    'Home Canonical URL',
    count($homeCanonicals[1]) === 1 && $homeCanonicals[1][0] === 'https://www.wilpattunature.lk/',
    'Home must emit exactly one canonical link to https://www.wilpattunature.lk/ (found: ' . implode(', ', $homeCanonicals[1]) . ')'
);
$validator->test(
    'Gallery Canonical URL',
    count($galleryCanonicals[1]) === 1 && $galleryCanonicals[1][0] === 'https://www.wilpattunature.lk/gallery',
    'Gallery must emit exactly one canonical link to https://www.wilpattunature.lk/gallery (found: ' . implode(', ', $galleryCanonicals[1]) . ')'
);

// Meta keywords tag is obsolete and must not be rendered
$validator->test(
    'Meta Keywords Removed',
    stripos($homeHtml, 'name="keywords"') === false && stripos($galleryHtml, 'name="keywords"') === false,
    'Meta keywords tag is still rendered'
);

// Open Graph fields are per-page (fall back to the page title/description)
$homeOgTitle = firstMatch('/<meta property="og:title" content="([^"]*)"/', $homeHtml);
$galleryOgTitle = firstMatch('/<meta property="og:title" content="([^"]*)"/', $galleryHtml);
$homeOgDescription = firstMatch('/<meta property="og:description" content="([^"]*)"/', $homeHtml);
$galleryOgDescription = firstMatch('/<meta property="og:description" content="([^"]*)"/', $galleryHtml);

$validator->test(
    'Open Graph Fields Present',
    !empty($homeOgTitle) && !empty($galleryOgTitle) && !empty($homeOgDescription) && !empty($galleryOgDescription),
    'Every page must render og:title and og:description'
);
$validator->test(
    'Open Graph Fields Are Per-Page',
    $homeOgTitle !== $galleryOgTitle && $homeOgDescription !== $galleryOgDescription,
    'Home and Gallery render identical Open Graph fields'
);

// Lucide icon library must not block rendering
$lucideTag = firstMatch('/(<script[^>]*src="https:\/\/unpkg\.com\/lucide[^"]*"[^>]*>)/', $homeHtml);
$validator->test(
    'Lucide Script Deferred',
    $lucideTag !== null && strpos($lucideTag, 'defer') !== false,
    'Lucide script tag is missing or loads without defer'
);

// Google Search Console verification placeholder (owner pastes token in config.php)
$headerSource = file_get_contents(__DIR__ . '/../includes/header.php');
$validator->test(
    'GSC Token Constant Defined',
    defined('GSC_VERIFICATION_TOKEN'),
    'GSC_VERIFICATION_TOKEN is not defined in config.php'
);
$validator->test(
    'GSC Placeholder Documented',
    strpos($headerSource, 'google-site-verification') !== false,
    'includes/header.php has no google-site-verification placeholder'
);
$validator->test(
    'GSC Meta Hidden While Token Empty',
    (!defined('GSC_VERIFICATION_TOKEN') || GSC_VERIFICATION_TOKEN === '')
        && stripos($homeHtml, 'google-site-verification') === false
        && stripos($galleryHtml, 'google-site-verification') === false,
    'google-site-verification meta must not render while the token is empty'
);

// Test 11: Structured Data (JSON-LD) - home page only
// The home page must describe the business as a LocalBusiness and a
// TouristAttraction (@graph, cross-referenced by @id). Self-serving
// aggregateRating markup is deliberately forbidden (manual-penalty risk).
echo "\n--- Structured Data (JSON-LD) ---\n";

preg_match_all('/<script type="application\/ld\+json">(.*?)<\/script>/s', $homeHtml, $homeJsonLdBlocks);
preg_match_all('/<script type="application\/ld\+json">(.*?)<\/script>/s', $galleryHtml, $galleryJsonLdBlocks);

$validator->test(
    'Home Renders One JSON-LD Block',
    count($homeJsonLdBlocks[1]) === 1,
    'Home page must render exactly one application/ld+json block (found: ' . count($homeJsonLdBlocks[1]) . ')'
);
$validator->test(
    'Gallery Renders No JSON-LD Block',
    count($galleryJsonLdBlocks[1]) === 0,
    'Gallery page must not render JSON-LD structured data (found: ' . count($galleryJsonLdBlocks[1]) . ')'
);

$jsonLd = null;
if (count($homeJsonLdBlocks[1]) === 1) {
    $jsonLd = json_decode(trim($homeJsonLdBlocks[1][0]), true);
}
$validator->test(
    'JSON-LD Block Parses',
    is_array($jsonLd),
    'Home JSON-LD block is missing or is not valid JSON'
);

if (is_array($jsonLd)) {
    $validator->test(
        'JSON-LD Context Is Schema.org',
        ($jsonLd['@context'] ?? null) === 'https://schema.org',
        'JSON-LD @context must be https://schema.org'
    );

    $nodesByType = [];
    foreach ((array)($jsonLd['@graph'] ?? []) as $node) {
        foreach ((array)($node['@type'] ?? []) as $type) {
            $nodesByType[$type] = $node;
        }
    }
    $business = $nodesByType['LocalBusiness'] ?? null;
    $attraction = $nodesByType['TouristAttraction'] ?? null;

    $validator->test(
        '@graph Contains LocalBusiness Node',
        is_array($business),
        '@graph must contain a LocalBusiness node'
    );
    $validator->test(
        '@graph Contains TouristAttraction Node',
        is_array($attraction),
        '@graph must contain a TouristAttraction node'
    );

    if (is_array($business)) {
        $requiredKeys = ['@id', 'name', 'description', 'url', 'telephone', 'email', 'address',
            'geo', 'openingHoursSpecification', 'priceRange', 'foundingDate', 'image', 'sameAs'];
        $missingKeys = array_diff($requiredKeys, array_keys($business));
        $validator->test(
            'LocalBusiness Has Required Keys',
            empty($missingKeys),
            'LocalBusiness node is missing keys: ' . implode(', ', $missingKeys)
        );

        $validator->test(
            'LocalBusiness URL Is Canonical Origin',
            ($business['url'] ?? null) === 'https://www.wilpattunature.lk/',
            'LocalBusiness url must be https://www.wilpattunature.lk/'
        );
        $validator->test(
            'LocalBusiness Contact Matches Site',
            ($business['telephone'] ?? null) === '+94711833590'
                && ($business['email'] ?? null) === 'booking@wilpattunature.lk',
            'LocalBusiness telephone/email must match the published contact details'
        );
        $validator->test(
            'LocalBusiness Address Is PostalAddress',
            ($business['address']['@type'] ?? null) === 'PostalAddress'
                && stripos($business['address']['streetAddress'] ?? '', 'Wilpattu National Park') !== false
                && ($business['address']['addressRegion'] ?? null) === 'North Western Province'
                && ($business['address']['addressCountry'] ?? null) === 'LK',
            'LocalBusiness address must be a PostalAddress for Wilpattu National Park, North Western Province, LK'
        );
        $validator->test(
            'Geo Coordinates Are Hunuwilagama Entrance',
            abs((float)($business['geo']['latitude'] ?? 0) - 8.30755) < 0.00001
                && abs((float)($business['geo']['longitude'] ?? 0) - 80.14805) < 0.00001,
            'geo must be the verified Hunuwilagama Entrance coordinates (8.30755, 80.14805)'
        );

        $hours = $business['openingHoursSpecification'] ?? [];
        $validator->test(
            'Opening Hours Daily 06:00-18:00',
            ($hours['opens'] ?? null) === '06:00'
                && ($hours['closes'] ?? null) === '18:00'
                && count((array)($hours['dayOfWeek'] ?? [])) === 7,
            'openingHoursSpecification must cover all 7 days, 06:00-18:00'
        );
        $validator->test(
            'Price Range Covers Safari Packages',
            ($business['priceRange'] ?? null) === '$55–$95',
            'priceRange must be $55–$95 (the published Safari Package range)'
        );
        $validator->test(
            'Founding Year Is 2018',
            ($business['foundingDate'] ?? null) === '2018',
            'foundingDate must be 2018 (the "7+ years" claim)'
        );
        $validator->test(
            'Image Is Absolute Site URL',
            in_array($business['image'] ?? null, [
                'https://www.wilpattunature.lk/assets/images/og-image.jpg',
                'https://www.wilpattunature.lk/assets/images/hero/hero-elephant.webp',
            ], true),
            'image must be an absolute canonical-origin URL to an existing site image'
        );

        $expectedSameAs = [
            'https://www.facebook.com/share/1GUNBWJ8fD/',
            'https://instagram.com/wilpattunature',
            'https://twitter.com/wilpattunature',
            'https://youtube.com/wilpattunature',
            'https://www.tiktok.com/@wilpattuchamodsf',
        ];
        $sameAs = (array)($business['sameAs'] ?? []);
        $validator->test(
            'sameAs Lists All Five Social Profiles',
            count(array_diff($expectedSameAs, $sameAs)) === 0 && count($sameAs) === 5,
            'sameAs must list exactly the five social profiles (Facebook, Instagram, Twitter/X, YouTube, TikTok)'
        );
    }

    if (is_array($business) && is_array($attraction)) {
        $validator->test(
            'Nodes Cross-Referenced By @id',
            !empty($business['@id'])
                && ($attraction['provider']['@id'] ?? null) === $business['@id'],
            'TouristAttraction node must reference the LocalBusiness node by @id'
        );
    }

    $validator->test(
        'No aggregateRating Markup',
        stripos($homeJsonLdBlocks[1][0] ?? '', 'aggregateRating') === false,
        'aggregateRating must not be present (self-serving ratings violate structured-data guidelines)'
    );
}

// Summary
echo "\n========================================\n";
echo "  Test Results Summary\n";
echo "========================================\n";

$results = $validator->getResults();
echo "Total Tests: {$results['total']}\n";
echo "Passed: {$results['passed']} ✓\n";
echo "Warnings: {$results['warnings']} ⚠\n";
echo "Errors: {$results['errors']} ✗\n";

if ($validator->hasErrors()) {
    echo "\n❌ VALIDATION FAILED - Please fix the errors above.\n";
    exit(1);
} else {
    echo "\n✅ VALIDATION PASSED - Website is ready for deployment!\n";
    exit(0);
}
