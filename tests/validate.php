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

// Test 6d: Hero preload stays aligned with the hero image source path.
echo "\n--- Hero Preload Alignment ---\n";
$homeSource = file_get_contents(__DIR__ . '/../pages/home.php');
$headerSource = file_get_contents(__DIR__ . '/../includes/header.php');
$heroSource = file_get_contents(__DIR__ . '/../pages/partials/hero.php');

$validator->test(
    'Home Assembles Hero Image Once',
    substr_count($homeSource, "image('hero/hero-elephant.webp')") === 1,
    'pages/home.php should resolve the hero image exactly once and share it with the head preload and hero render'
);
$validator->test(
    'Header Reuses Shared Hero Image Source',
    strpos($headerSource, '$heroImageSrc') !== false && strpos($headerSource, "image('hero/hero-elephant.webp')") === false,
    'includes/header.php should reuse the shared hero image variable instead of resolving the image itself'
);
$validator->test(
    'Hero Partial Reuses Shared Hero Image Source',
    strpos($heroSource, '$heroImageSrc') !== false && strpos($heroSource, "image('hero/hero-elephant.webp')") === false,
    'pages/partials/hero.php should reuse the shared hero image variable instead of resolving the image itself'
);

// Test 6c: Right-sized assets (ticket #15)
echo "\n--- Right-sized Assets ---\n";
$logoPath = __DIR__ . '/../assets/images/logo.png';
if (file_exists($logoPath)) {
    $logoInfo = getimagesize($logoPath);
    $validator->test(
        'Logo dimensions (longest edge <= 256px)',
        max($logoInfo[0], $logoInfo[1]) <= 256,
        "logo.png is {$logoInfo[0]}x{$logoInfo[1]}; longest edge must be <= 256px"
    );
    $logoBytes = filesize($logoPath);
    $validator->test(
        'Logo file size (<= 20KB)',
        $logoBytes <= 20 * 1024,
        'logo.png is ' . round($logoBytes / 1024, 1) . 'KB; must be <= 20KB'
    );
}

$packageWebps = [
    'assets/images/packages/package-half-day.webp',
    'assets/images/packages/package-full-day.webp',
    'assets/images/packages/package-extended.webp',
    'assets/images/packages/package-night.webp',
    'assets/images/packages/package-ruins.webp'
];
foreach ($packageWebps as $packageWebp) {
    $packagePath = __DIR__ . '/../' . $packageWebp;
    if (!file_exists($packagePath)) {
        continue; // existence already covered by the Image tests above
    }
    $packageInfo = getimagesize($packagePath);
    $validator->test(
        "Package image width <= 800px: " . basename($packageWebp),
        $packageInfo[0] <= 800,
        basename($packageWebp) . " is {$packageInfo[0]}px wide; must be <= 800px"
    );
    $packageBytes = filesize($packagePath);
    $validator->test(
        "Package image size <= 150KB: " . basename($packageWebp),
        $packageBytes <= 150 * 1024,
        basename($packageWebp) . ' is ' . round($packageBytes / 1024, 1) . 'KB; must be <= 150KB'
    );
}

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

// Public pages should not start a session until the booking form needs it.
$validator->test(
    'Session Not Started By Config',
    session_status() === PHP_SESSION_NONE,
    'config.php should not start a session globally'
);

/**
 * Render a page through the router and return the HTML output.
 */
function renderPage($page) {
    return renderPageWithStatus($page)[0];
}

/**
 * Render a page and return its HTML plus the HTTP status code.
 */
function renderPageWithStatus($page) {
    $repoRoot = realpath(__DIR__ . '/..');
    $script = 'chdir(' . var_export($repoRoot, true) . '); $_GET["page"] = ' . var_export($page, true) . '; ob_start(); include "index.php"; $html = ob_get_clean(); echo json_encode(["status" => http_response_code(), "html" => base64_encode($html)]);';
    $output = shell_exec(escapeshellarg(PHP_BINARY) . ' -r ' . escapeshellarg($script));
    $data = json_decode($output ?: 'null', true) ?: [];
    return [base64_decode($data['html'] ?? '') ?: '', $data['status'] ?? null];
}

/**
 * Return the first capture group for $pattern in $html, or null.
 */
function firstMatch($pattern, $html) {
    return preg_match($pattern, $html, $m) ? $m[1] : null;
}

$homeHtml = renderPage('home');
$galleryHtml = renderPage('gallery');

$homeHeroPreloadHref = firstMatch('/<link rel="preload" as="image" href="([^"]*)"/', $homeHtml);
$homeHeroImageSrc = firstMatch('/<img src="([^"]*)"[^>]*fetchpriority="high"/', $homeHtml);
$galleryHeroPreloadHref = firstMatch('/<link rel="preload" as="image" href="([^"]*)"/', $galleryHtml);

$validator->test(
    'Home Hero Preload Matches Hero Image',
    $homeHeroPreloadHref !== null
        && $homeHeroImageSrc !== null
        && $homeHeroPreloadHref === $homeHeroImageSrc,
    'Home preload href and hero image src must resolve to the same URL'
);
$validator->test(
    'Gallery Omits Hero Preload',
    $galleryHeroPreloadHref === null,
    'Gallery page must not preload the home hero image'
);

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

// Third-party scripts are pinned to exact versions on cdn.jsdelivr.net (ticket #16)
$scriptSrcsPattern = '/<script[^>]*src="([^"]*)"/';
preg_match_all($scriptSrcsPattern, $homeHtml, $homeScripts);
preg_match_all($scriptSrcsPattern, $galleryHtml, $galleryScripts);
$allScriptSrcs = array_merge($homeScripts[1], $galleryScripts[1]);

$validator->test(
    'No Floating Script Versions',
    count(array_filter($allScriptSrcs, function ($src) {
        return stripos($src, 'latest') !== false || stripos($src, 'unpkg.com') !== false;
    })) === 0,
    'A script URL still contains "latest" or "unpkg.com" (found: ' . implode(', ', array_filter($allScriptSrcs, function ($src) {
        return stripos($src, 'latest') !== false || stripos($src, 'unpkg.com') !== false;
    })) . ')'
);

$alpineTag = firstMatch('/(<script[^>]*src="https:\/\/cdn\.jsdelivr\.net\/npm\/alpinejs@[^"]*"[^>]*>)/', $homeHtml);
$validator->test(
    'AlpineJS Pinned To Exact Version',
    $alpineTag !== null
        && preg_match('/^https:\/\/cdn\.jsdelivr\.net\/npm\/alpinejs@3\.17\.6\/dist\/cdn\.min\.js$/', firstMatch('/src="([^"]*)"/', $alpineTag)) === 1
        && strpos($alpineTag, 'defer') !== false,
    'AlpineJS must load deferred from https://cdn.jsdelivr.net/npm/alpinejs@3.17.6/dist/cdn.min.js (found: ' . ($alpineTag ?: 'none') . ')'
);

$lucideTag = firstMatch('/(<script[^>]*src="https:\/\/cdn\.jsdelivr\.net\/npm\/lucide@[^"]*"[^>]*>)/', $homeHtml);
$validator->test(
    'Lucide Pinned To Exact Version',
    $lucideTag !== null
        && preg_match('/^https:\/\/cdn\.jsdelivr\.net\/npm\/lucide@1\.89\.0\/dist\/umd\/lucide\.min\.js$/', firstMatch('/src="([^"]*)"/', $lucideTag)) === 1
        && strpos($lucideTag, 'defer') !== false,
    'Lucide must load deferred from https://cdn.jsdelivr.net/npm/lucide@1.89.0/dist/umd/lucide.min.js (found: ' . ($lucideTag ?: 'none') . ')'
);

$validator->test(
    'Lucide Icons Still Rendered',
    preg_match_all('/data-lucide="([^"]*)"/', $homeHtml, $homeIcons) > 0
        && preg_match_all('/data-lucide="([^"]*)"/', $galleryHtml, $galleryIcons) > 0,
    'data-lucide icon placeholders must still render on home and gallery pages'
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

// Internal links should already use slug URLs.
$validator->test(
    'Rendered Pages Use Slug Links',
    stripos($homeHtml, 'index.php?page=') === false && stripos($galleryHtml, 'index.php?page=') === false,
    'Rendered pages still contain legacy query-string links'
);

// Share metadata should be complete and absolute.
$homeOgImage = firstMatch('/<meta property="og:image" content="([^"]*)"/', $homeHtml);
$galleryOgImage = firstMatch('/<meta property="og:image" content="([^"]*)"/', $galleryHtml);
$homeOgUrl = firstMatch('/<meta property="og:url" content="([^"]*)"/', $homeHtml);
$galleryOgUrl = firstMatch('/<meta property="og:url" content="([^"]*)"/', $galleryHtml);
$homeOgSiteName = firstMatch('/<meta property="og:site_name" content="([^"]*)"/', $homeHtml);
$homeOgLocale = firstMatch('/<meta property="og:locale" content="([^"]*)"/', $homeHtml);
$homeOgImageWidth = firstMatch('/<meta property="og:image:width" content="([^"]*)"/', $homeHtml);
$homeOgImageHeight = firstMatch('/<meta property="og:image:height" content="([^"]*)"/', $homeHtml);
$homeOgImageAlt = firstMatch('/<meta property="og:image:alt" content="([^"]*)"/', $homeHtml);
$twitterCard = firstMatch('/<meta name="twitter:card" content="([^"]*)"/', $homeHtml);
$twitterImage = firstMatch('/<meta name="twitter:image" content="([^"]*)"/', $homeHtml);

$validator->test(
    'Open Graph Image Present',
    !empty($homeOgImage) && !empty($galleryOgImage),
    'Every page must render og:image'
);
$validator->test(
    'Open Graph Image Is Absolute',
    strpos($homeOgImage, 'https://www.wilpattunature.lk/') === 0 && strpos($galleryOgImage, 'https://www.wilpattunature.lk/') === 0,
    'og:image must use absolute canonical-origin URLs'
);
$validator->test(
    'Twitter Card Present',
    $twitterCard === 'summary_large_image',
    'twitter:card must be summary_large_image'
);
$validator->test(
    'Open Graph URL Matches Canonical',
    $homeOgUrl === 'https://www.wilpattunature.lk/' && $galleryOgUrl === 'https://www.wilpattunature.lk/gallery',
    'og:url must match the canonical slug URLs'
);
$validator->test(
    'Open Graph Site Data Present',
    $homeOgSiteName === SITE_NAME && $homeOgLocale === 'en_US' && !empty($homeOgImageWidth) && !empty($homeOgImageHeight) && !empty($homeOgImageAlt),
    'og:site_name, og:locale, and og:image size/alt tags must be present'
);
$validator->test(
    'Twitter Image Present',
    strpos($twitterImage, 'https://www.wilpattunature.lk/') === 0,
    'twitter:image must use an absolute canonical-origin URL'
);

// 404 page should exist, return 404, and noindex itself.
[$missingHtml, $missingStatus] = renderPageWithStatus('does-not-exist');
$validator->test(
    'Missing Route Returns 404',
    $missingStatus === 404,
    'Unknown routes must return HTTP 404'
);
$validator->test(
    'Missing Route Renders 404 Content',
    stripos($missingHtml, 'Page Not Found') !== false,
    'Unknown routes must render the branded 404 page'
);
$validator->test(
    '404 Page Is Noindex',
    stripos($missingHtml, 'name="robots" content="noindex, nofollow"') !== false,
    '404 page must noindex itself'
);
$validator->test(
    '404 Page Omits Canonical',
    stripos($missingHtml, 'rel="canonical"') === false,
    '404 page must not emit a canonical link'
);

// robots.txt and sitemap.xml should be present and point at the canonical URLs.
$robotsTxt = file_get_contents(__DIR__ . '/../robots.txt');
$sitemapXml = file_get_contents(__DIR__ . '/../sitemap.xml');
$validator->test(
    'robots.txt Exists',
    $robotsTxt !== false && stripos($robotsTxt, 'Sitemap: https://www.wilpattunature.lk/sitemap.xml') !== false,
    'robots.txt must exist and reference the sitemap'
);
$validator->test(
    'sitemap.xml Exists',
    $sitemapXml !== false && stripos($sitemapXml, 'https://www.wilpattunature.lk/') !== false && stripos($sitemapXml, 'https://www.wilpattunature.lk/gallery') !== false,
    'sitemap.xml must list the canonical Home and Gallery URLs'
);

// llms.txt should be served at the site root as a static file, following the
// llmstxt.org convention (H1, blockquote summary, H2 sections), so AI
// assistants can accurately describe and quote the site's offerings.
$llmsTxt = file_exists(__DIR__ . '/../llms.txt') ? file_get_contents(__DIR__ . '/../llms.txt') : false;
$validator->test(
    'llms.txt Exists',
    $llmsTxt !== false,
    'llms.txt must exist at the site root (static file, robots.txt precedent)'
);
$validator->test(
    'llms.txt Starts With H1',
    $llmsTxt !== false && preg_match('/^\s*#\s+\S/', $llmsTxt) === 1,
    'llms.txt must begin with an H1 site name'
);
$validator->test(
    'llms.txt Has Blockquote Summary',
    $llmsTxt !== false && preg_match('/^>\s+\S/m', $llmsTxt) === 1,
    'llms.txt must contain a blockquote summary of the operator'
);

$llmsMissingPackages = [];
foreach (($packages ?? []) as $package) {
    if (stripos($llmsTxt, $package['name']) === false
        || stripos($llmsTxt, $package['duration']) === false
        || stripos($llmsTxt, formatPrice($package['price'])) === false) {
        $llmsMissingPackages[] = $package['name'];
    }
}
$validator->test(
    'llms.txt Lists Every Package',
    $llmsTxt !== false && count($llmsMissingPackages) === 0,
    'llms.txt must list every Safari Package by name with duration and per-person price; missing: ' . implode(', ', $llmsMissingPackages)
);
$validator->test(
    'llms.txt Lists Both Canonical Pages',
    $llmsTxt !== false
        && strpos($llmsTxt, 'https://www.wilpattunature.lk/') !== false
        && strpos($llmsTxt, 'https://www.wilpattunature.lk/gallery') !== false,
    'llms.txt must link both canonical page URLs (home and gallery)'
);
$validator->test(
    'llms.txt Lists Booking Channels',
    $llmsTxt !== false
        && stripos($llmsTxt, PHONE_PRIMARY) !== false
        && stripos($llmsTxt, EMAIL_PRIMARY) !== false
        && stripos($llmsTxt, 'wa.me/94711833590') !== false
        && stripos($llmsTxt, 'Hunuwilagama') !== false
        && stripos($llmsTxt, 'Eluwankulama') !== false,
    'llms.txt must include phone, email, WhatsApp link, and both Entrances'
);

// Booking submission flow (ticket #24): the contact form and WebMCP tool
// should share one helper so endpoint, payload, CSRF handling, and response
// parsing stay in one place.
$bookingHelperPath = __DIR__ . '/../assets/js/booking-submit.js';
$bookingHelperJs = file_exists($bookingHelperPath) ? file_get_contents($bookingHelperPath) : false;
$contactBookingSource = file_get_contents(__DIR__ . '/../pages/partials/contact.php');

$bookingHelperTag = null;
preg_match_all('/<script[^>]*>/', $homeHtml, $homeScriptTags);
foreach ($homeScriptTags[0] as $tag) {
    if (stripos($tag, 'booking-submit.js') !== false) {
        $bookingHelperTag = $tag;
    }
}

$validator->test(
    'Shared Booking Helper File Exists',
    $bookingHelperJs !== false,
    'assets/js/booking-submit.js must exist and define the shared booking submit helper'
);
$validator->test(
    'Home Emits Shared Booking Helper',
    $bookingHelperTag !== null,
    'Home page must emit the shared booking submit helper'
);
$validator->test(
    'Gallery Omits Shared Booking Helper',
    stripos($galleryHtml, 'booking-submit.js') === false,
    'Gallery page must not emit the home-only booking helper'
);
$validator->test(
    'Shared Booking Helper Handles Endpoint',
    $bookingHelperJs !== false && strpos($bookingHelperJs, 'api/booking.php') !== false,
    'The shared helper must own the booking endpoint'
);
$validator->test(
    'Shared Booking Helper Handles CSRF',
    $bookingHelperJs !== false && strpos($bookingHelperJs, 'csrf_token') !== false,
    'The shared helper must own the CSRF token handling'
);
$validator->test(
    'Contact Form References Shared Booking Helper',
    $contactBookingSource !== false && strpos($contactBookingSource, 'BookingSubmitFlow') !== false,
    'pages/partials/contact.php must call the shared booking submit helper'
);
$validator->test(
    'Contact Form Does Not Duplicate Endpoint Or CSRF Handling',
    $contactBookingSource !== false
        && strpos($contactBookingSource, "fetch('api/booking.php'") === false
        && strpos($contactBookingSource, 'document.querySelector(\'input[name="csrf_token"]\')') === false,
    'pages/partials/contact.php should not duplicate the booking endpoint or direct CSRF lookup'
);

// WebMCP: an experimental Chrome API that lets an AI agent in the browser
// submit a Booking Request conversationally (ticket #21). The registration
// script is external, deferred, and emitted on the home page only; browsers
// without the API must see zero change (no registration, no console errors).
// The API shape is in flux (navigator.modelContext was renamed to
// document.modelContext in Chrome 150), so the guard below pins the
// feature-detection pattern rather than any specific browser version.
$webmcpScriptPath = __DIR__ . '/../assets/js/webmcp-booking.js';
$webmcpJs = file_exists($webmcpScriptPath) ? file_get_contents($webmcpScriptPath) : false;

$validator->test(
    'WebMCP Script File Exists',
    $webmcpJs !== false,
    'assets/js/webmcp-booking.js must exist (vanilla JS, no dependencies)'
);

$webmcpTag = null;
preg_match_all('/<script[^>]*>/', $homeHtml, $homeScriptTags);
foreach ($homeScriptTags[0] as $tag) {
    if (stripos($tag, 'webmcp-booking.js') !== false) {
        $webmcpTag = $tag;
    }
}

$validator->test(
    'Home Emits WebMCP Script',
    $webmcpTag !== null,
    'Home page must emit the WebMCP registration script'
);
$validator->test(
    'WebMCP Script Is Deferred',
    $webmcpTag !== null && preg_match('/\bdefer\b/', $webmcpTag) === 1,
    'WebMCP registration script must load with defer and never block rendering'
);
$validator->test(
    'Gallery Omits WebMCP Script',
    stripos($galleryHtml, 'webmcp') === false,
    'Gallery page must not emit the WebMCP registration script'
);
$validator->test(
    'WebMCP Guard Feature-Detects API',
    $webmcpJs !== false
        && preg_match('/[\'"]modelContext[\'"]\s+in\s+document/', $webmcpJs) === 1,
    'Script must existence-check the experimental API before registering anything'
);
$validator->test(
    'WebMCP References Shared Booking Helper',
    $webmcpJs !== false && strpos($webmcpJs, 'BookingSubmitFlow') !== false,
    'Tool handler must call the shared booking submit helper'
);
$validator->test(
    'WebMCP Does Not Duplicate Endpoint Or CSRF Handling',
    $webmcpJs !== false
        && strpos($webmcpJs, 'api/booking.php') === false
        && strpos($webmcpJs, 'csrf_token') === false,
    'WebMCP submit flow should not duplicate the booking endpoint or CSRF handling'
);
$validator->test(
    'WebMCP Guests Use Integer Semantics',
    $webmcpJs !== false && preg_match("/guests:\\s*\\{\\s*type:\\s*'integer'/s", $webmcpJs) === 1,
    'guests must be declared as an integer input in the WebMCP schema'
);
$validator->test(
    'WebMCP Package Uses Integer Semantics',
    $webmcpJs !== false && preg_match("/package_id:\\s*\\{\\s*type:\\s*'integer'/s", $webmcpJs) === 1,
    'package_id must be declared as an integer input in the WebMCP schema'
);
$validator->test(
    'WebMCP Required Fields Are Exact',
    $webmcpJs !== false && preg_match("/required:\\s*\\['name',\\s*'email',\\s*'date',\\s*'guests'\\]/", $webmcpJs) === 1,
    'WebMCP required fields must be exactly name/email/date/guests'
);

// Deployment guardrails: redirects and access blocks should be codified in .htaccess.
$htaccess = file_get_contents(__DIR__ . '/../.htaccess');
$validator->test(
    '.htaccess Has Canonical Redirects',
    $htaccess !== false
        && stripos($htaccess, 'www.wilpattunature.lk') !== false
        && stripos($htaccess, 'RewriteRule ^gallery/?$ index.php?page=gallery') !== false,
    '.htaccess must contain host canonicalization and gallery rewrite rules'
);
$validator->test(
    '.htaccess Routes 404s To App',
    $htaccess !== false
        && stripos($htaccess, 'ErrorDocument 404 /index.php?page=404') !== false,
    '.htaccess must route unknown paths to the branded noindex 404 page'
);
$testsHtaccess = file_get_contents(__DIR__ . '/.htaccess');
$validator->test(
    'tests/.htaccess Blocks Public Access',
    $testsHtaccess !== false && stripos($testsHtaccess, 'Require all denied') !== false,
    'tests/.htaccess must deny public access to the test helpers'
);

// Security / caching.
$validator->test(
    'Display Errors Disabled',
    in_array(strtolower((string) ini_get('display_errors')), ['0', '', 'off', 'false'], true),
    'display_errors must be off in production'
);

// Image loading priority & dimensions (ticket #14): below-fold Safari
// Package cards lazy-load with async decoding, the hero photograph is
// prioritized (fetchpriority + preload) and never competes with lazy
// images, and every content image carries explicit width/height matching
// its intrinsic dimensions so layout cannot shift.
echo "\n--- Image Loading & Dimensions ---\n";

$heroImageUrl = image('hero/hero-elephant.webp');

$validator->test(
    'Hero Image Preload In Head',
    preg_match('/<link rel="preload" as="image" href="' . preg_quote($heroImageUrl, '/') . '"/', $homeHtml) === 1,
    'Home <head> must contain <link rel="preload" as="image"> for ' . $heroImageUrl
);

preg_match('/<img\b[^>]*src="' . preg_quote($heroImageUrl, '/') . '"[^>]*>/', $homeHtml, $heroImgMatches);
$heroImgTag = $heroImgMatches[0] ?? '';
$validator->test(
    'Hero Image Prioritized',
    strpos($heroImgTag, 'fetchpriority="high"') !== false,
    'Hero <img> must render fetchpriority="high"'
);

preg_match_all('/<img\b[^>]*src="assets\/images\/packages\/[^"]+"[^>]*>/', $homeHtml, $packageImgMatches);
$packageImgTags = $packageImgMatches[0] ?? [];
$packageImgLazy = array_filter($packageImgTags, function ($tag) {
    return strpos($tag, 'loading="lazy"') !== false && strpos($tag, 'decoding="async"') !== false;
});
$validator->test(
    'Package Card Images Lazy-Load',
    count($packageImgTags) >= 5 && count($packageImgLazy) === count($packageImgTags),
    'Every Safari Package card <img> must render loading="lazy" and decoding="async" (found ' . count($packageImgLazy) . ' of ' . count($packageImgTags) . ')'
);

// Every content image on the home page (hero, package cards,
// Gallery-featured, logo) carries width/height equal to the intrinsic
// size of the file the src actually resolves to.
preg_match_all('/<img\b[^>]*src="(assets\/images\/[^"]+)"[^>]*>/', $homeHtml, $contentImgMatches);
$imagesMissingDims = [];
$imagesWithWrongDims = [];
foreach ($contentImgMatches[0] as $index => $imgTag) {
    $imgSrc = $contentImgMatches[1][$index];
    if (!preg_match('/width="(\d+)"[^>]*height="(\d+)"/', $imgTag, $dimMatches)) {
        $imagesMissingDims[] = $imgSrc;
        continue;
    }
    $imgFile = realpath(__DIR__ . '/../' . $imgSrc);
    $intrinsic = $imgFile ? getimagesize($imgFile) : false;
    if ($intrinsic === false || (int) $dimMatches[1] !== $intrinsic[0] || (int) $dimMatches[2] !== $intrinsic[1]) {
        $imagesWithWrongDims[] = $imgSrc;
    }
}
$validator->test(
    'Content Images Have Intrinsic Dimensions',
    count($contentImgMatches[0]) >= 14 && count($imagesMissingDims) === 0 && count($imagesWithWrongDims) === 0,
    'Content images missing width/height: ' . implode(', ', $imagesMissingDims)
        . '; dimensions not matching intrinsic size: ' . implode(', ', $imagesWithWrongDims)
);

// Test 12a: Form Accessibility - every control in the contact section has an
// associated label (for/id pair or aria-label), so screen readers and PSI
// label/select-name audits pass.
echo "\n--- Form Accessibility ---\n";

preg_match('/<section id="contact".*?<\/section>/s', $homeHtml, $contactSection);
$contactHtml = $contactSection[0] ?? '';

$unlabelledControls = [];
if ($contactHtml !== '') {
    preg_match_all('/<(input|select|textarea)\b[^>]*>/i', $contactHtml, $controlMatches, PREG_SET_ORDER);
    $labelFors = [];
    preg_match_all('/<label\b[^>]*\bfor="([^"]*)"/i', $contactHtml, $forMatches);
    foreach ($forMatches[1] as $forValue) {
        $labelFors[] = $forValue;
    }

    foreach ($controlMatches as $controlMatch) {
        $tag = $controlMatch[0];
        $tagName = strtolower($controlMatch[1]);

        // Hidden inputs (e.g. the CSRF token) are not user-facing controls.
        if ($tagName === 'input' && preg_match('/\btype="hidden"/i', $tag)) {
            continue;
        }
        // Submit buttons are named by their visible text.
        if ($tagName === 'input' && preg_match('/\btype="submit"/i', $tag)) {
            continue;
        }

        $hasAriaLabel = preg_match('/\baria-label="[^"]+"/i', $tag) === 1;
        $id = preg_match('/\bid="([^"]*)"/', $tag, $idMatch) ? $idMatch[1] : null;
        $hasLabelForId = $id !== null && in_array($id, $labelFors, true);

        if (!$hasAriaLabel && !$hasLabelForId) {
            $unlabelledControls[] = "<$tagName>" . ($id !== null ? " (id: $id)" : ' (no id)');
        }
    }
} else {
    $unlabelledControls[] = 'contact section not found in rendered home page';
}

$validator->test(
    'Booking Form Controls Have Associated Labels',
    empty($unlabelledControls),
    'Controls without a label: ' . implode('; ', $unlabelledControls)
);

// Test 12b: Icon-Only Controls Have Accessible Names - the mobile menu
// button and the six icon-only anchors (five footer socials + floating
// WhatsApp) must each carry a non-empty aria-label, so PSI button-name and
// link-name audits pass. Assertions run against rendered home page HTML.
echo "\n--- Icon-Only Control Names ---\n";

// Mobile menu toggle: the only <button> wired to mobileMenuOpen.
preg_match('/<button\b[^>]*@click="mobileMenuOpen[^"]*"[^>]*>/i', $homeHtml, $menuButtonMatch);
$validator->test(
    'Mobile Menu Button Has Accessible Name',
    $menuButtonMatch !== []
        && preg_match('/\baria-label="[^"]+"/i', $menuButtonMatch[0]) === 1,
    'The mobile navigation toggle <button> must have a non-empty aria-label'
);

$iconOnlyLinks = [
    'facebook' => FACEBOOK_URL,
    'instagram' => INSTAGRAM_URL,
    'twitter' => TWITTER_URL,
    'youtube' => YOUTUBE_URL,
    'tiktok' => TIKTOK_URL,
];
$unnamedIconLinks = [];
foreach ($iconOnlyLinks as $platform => $url) {
    if (!preg_match('/<a\b[^>]*href="' . preg_quote($url, '/') . '"[^>]*>/i', $homeHtml, $linkMatch)) {
        $unnamedIconLinks[] = "$platform link not found (href: $url)";
        continue;
    }
    $ariaLabel = preg_match('/\baria-label="([^"]*)"/i', $linkMatch[0], $labelMatch) ? trim($labelMatch[1]) : '';
    if ($ariaLabel === '' || stripos($ariaLabel, $platform) === false) {
        $unnamedIconLinks[] = "$platform link aria-label must be non-empty and name the platform";
    }
}
$validator->test(
    'Footer Social Links Have Accessible Names',
    empty($unnamedIconLinks),
    'Icon-only social anchors without a naming aria-label: ' . implode('; ', $unnamedIconLinks)
);

// Floating WhatsApp chat link.
preg_match('/<a\b[^>]*href="https:\/\/wa\.me\/[^"]*"[^>]*>/i', $homeHtml, $whatsAppLinkMatch);
$validator->test(
    'WhatsApp Floating Link Has Accessible Name',
    $whatsAppLinkMatch !== []
        && preg_match('/\baria-label="([^"]*)"/i', $whatsAppLinkMatch[0], $whatsAppLabelMatch) === 1
        && trim($whatsAppLabelMatch[1]) !== ''
        && stripos($whatsAppLabelMatch[1], 'whatsapp') !== false,
    'The floating WhatsApp <a> must have a non-empty aria-label describing the WhatsApp chat action'
);

// Test 12c: Text Contrast Tokens (WCAG AA; ticket #19) - the orange-accent
// theme token must be dark enough to pass >= 4.5:1 on cream (#F5F0E8) and on
// white, and no text-gray-500 may remain on light backgrounds in rendered
// page HTML. Assertions run against rendered home page HTML.
echo "\n--- Text Contrast Tokens ---\n";

/**
 * WCAG 2.x relative luminance for a #RRGGBB colour.
 */
function wcagLuminance($hex) {
    $hex = ltrim($hex, '#');
    $channel = function($i) {
        $c = hexdec(substr($GLOBALS['__wcag_hex'], $i * 2, 2)) / 255;
        return $c <= 0.03928 ? $c / 12.92 : pow(($c + 0.055) / 1.055, 2.4);
    };
    $GLOBALS['__wcag_hex'] = $hex;
    return 0.2126 * $channel(0) + 0.7152 * $channel(1) + 0.0722 * $channel(2);
}

/**
 * WCAG contrast ratio between two #RRGGBB colours.
 */
function wcagContrast($hexA, $hexB) {
    $la = wcagLuminance($hexA);
    $lb = wcagLuminance($hexB);
    if ($la < $lb) {
        [$la, $lb] = [$lb, $la];
    }
    return ($la + 0.05) / ($lb + 0.05);
}

$oldOrangeHex = '#C97C3B';
$newOrangeHex = '#9A5B21';
$tailwindSource = file_get_contents(__DIR__ . '/../assets/css/tailwind.css');
$compiledTailwind = file_get_contents(__DIR__ . '/../assets/css/app.css');
$orangeToken = firstMatch('/--color-orange-accent:\s*(#[0-9A-Fa-f]{6})/i', $tailwindSource);

$validator->test(
    'Orange Accent Token Replaced',
    $orangeToken !== null
        && strtoupper($orangeToken) === strtoupper($newOrangeHex)
        && stripos($tailwindSource, $oldOrangeHex) === false
        && stripos($compiledTailwind, $oldOrangeHex) === false,
    "Tailwind source must set orange-accent to $newOrangeHex and no longer contain $oldOrangeHex (found: " . ($orangeToken ?: 'none') . ")"
);

if ($orangeToken !== null) {
    $creamContrast = wcagContrast($orangeToken, '#F5F0E8');
    $whiteContrast = wcagContrast($orangeToken, '#FFFFFF');
    $validator->test(
        'Orange Accent Passes WCAG AA On Cream And White',
        $creamContrast >= 4.5 && $whiteContrast >= 4.5,
        sprintf(
            'orange-accent %s must reach >= 4.5:1 on cream #F5F0E8 and white (computed: %.2f:1 on cream, %.2f:1 on white)',
            $orangeToken,
            $creamContrast,
            $whiteContrast
        )
    );
} else {
    $validator->test('Orange Accent Passes WCAG AA On Cream And White', false, 'orange-accent token not found in Tailwind source');
}

$homeGray500Count = substr_count($homeHtml, 'text-gray-500');
$galleryGray500Count = substr_count($galleryHtml, 'text-gray-500');
$validator->test(
    'No text-gray-500 On Light Backgrounds',
    $homeGray500Count === 0 && $galleryGray500Count === 0,
    "text-gray-500 must be gone from rendered light-background page HTML (home: $homeGray500Count, gallery: $galleryGray500Count occurrences)"
);

// Test 12: Structured Data (JSON-LD) - home page only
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
