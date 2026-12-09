<?php
require_once __DIR__ . '/functions.php';

// Per-page head metadata. Pages set these variables before including this file:
//   $pageTitle         - <title> text
//   $pageDescription   - meta description (also the og:description fallback)
//   $pageCanonical     - site path for the canonical URL, e.g. '/gallery'
//                        set to false/null to omit canonical output (404 page)
//   $pageOgTitle       - optional og:title override
//   $pageOgDescription - optional og:description override
//   $pageOgType        - optional og:type override
//   $pageOgImage       - optional og:image absolute URL override
//   $pageOgImageAlt    - optional og:image:alt override
//   $pageRobots        - optional robots meta content (e.g. 'noindex, nofollow')
//   $pageJsonLd        - optional array of schema.org data, rendered as JSON-LD
// Anything left unset falls back to the site-wide defaults below.
$metaTitle = $pageTitle ?? SITE_NAME . ' | ' . SITE_TAGLINE;
$metaDescription = $pageDescription ?? 'Experience Sri Lanka\'s largest national park with Wilpattu Nature. Expert-guided safaris with 90%+ leopard sighting rate. Book your adventure today!';
$metaCanonical = (isset($pageCanonical) && $pageCanonical !== false && $pageCanonical !== null)
    ? canonicalUrl($pageCanonical)
    : null;
$ogTitle = $pageOgTitle ?? $metaTitle;
$ogDescription = $pageOgDescription ?? $metaDescription;
$ogType = $pageOgType ?? 'website';
$ogImage = $pageOgImage ?? (file_exists(__DIR__ . '/../assets/images/og-image.jpg')
    ? canonicalUrl('/assets/images/og-image.jpg')
    : canonicalUrl('/assets/images/hero/hero-elephant.webp'));
$ogImageAlt = $pageOgImageAlt ?? SITE_NAME;
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo e($metaTitle); ?></title>
    
    <!-- Meta Tags -->
    <meta name="description" content="<?php echo e($metaDescription); ?>">
    <?php if (!empty($pageRobots)): ?>
    <meta name="robots" content="<?php echo e($pageRobots); ?>">
    <?php endif; ?>
    
    <!-- Google Search Console verification: rendered only when a token is set.
         Owner: paste the token into GSC_VERIFICATION_TOKEN in config.php (instructions there). -->
    <?php if (defined('GSC_VERIFICATION_TOKEN') && GSC_VERIFICATION_TOKEN !== ''): ?>
    <meta name="google-site-verification" content="<?php echo e(GSC_VERIFICATION_TOKEN); ?>">
    <?php endif; ?>
    
    <!-- Canonical URL -->
    <?php if ($metaCanonical !== null): ?>
    <link rel="canonical" href="<?php echo e($metaCanonical); ?>">
    <?php endif; ?>
    
    <!-- Hero image preload: only the home page renders the hero, so only
         it pays for the early fetch. Home sets $heroImageSrc once and the
         preload reuses that same resolved URL. -->
    <?php if (isPage('home') && !empty($heroImageSrc)): ?>
    <link rel="preload" as="image" href="<?php echo e($heroImageSrc); ?>">
    <script defer src="/assets/js/booking-submit.js"></script>
    <?php endif; ?>
    
    <!-- Open Graph -->
    <meta property="og:title" content="<?php echo e($ogTitle); ?>">
    <meta property="og:description" content="<?php echo e($ogDescription); ?>">
    <meta property="og:type" content="<?php echo e($ogType); ?>">
    <meta property="og:site_name" content="<?php echo e(SITE_NAME); ?>">
    <?php if ($metaCanonical !== null): ?>
    <meta property="og:url" content="<?php echo e($metaCanonical); ?>">
    <?php endif; ?>
    <meta property="og:image" content="<?php echo e($ogImage); ?>">
    <meta property="og:image:width" content="1200">
    <meta property="og:image:height" content="630">
    <meta property="og:image:alt" content="<?php echo e($ogImageAlt); ?>">
    <meta property="og:locale" content="en_US">
    <meta name="twitter:card" content="summary_large_image">
    <meta name="twitter:title" content="<?php echo e($ogTitle); ?>">
    <meta name="twitter:description" content="<?php echo e($ogDescription); ?>">
    <meta name="twitter:image" content="<?php echo e($ogImage); ?>">
    <meta name="twitter:image:alt" content="<?php echo e($ogImageAlt); ?>">
    
    <!-- Structured Data (JSON-LD; only when the page sets $pageJsonLd) -->
    <?php if (!empty($pageJsonLd)): ?>
    <script type="application/ld+json"><?php echo json_encode($pageJsonLd, JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT); ?></script>
    <?php endif; ?>
    
    <!-- Favicon -->
    <link rel="icon" type="image/png" sizes="64x64" href="<?php echo asset('images/favicon.png'); ?>">
    <link rel="shortcut icon" href="<?php echo asset('images/favicon.png'); ?>">
    
    <!-- Fonts -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Playfair+Display:wght@400;500;600;700&display=swap" rel="stylesheet">
    
    <!-- TailwindCSS CDN -->
    <script src="https://cdn.tailwindcss.com"></script>
    
    <!-- Tailwind Config -->
    <script>
        tailwind.config = {
            theme: {
                extend: {
                    colors: {
                        primary: '#E5A935',
                        'primary-dark': '#D49A2E',
                        'primary-light': '#F5C94C',
                        'dark-green': '#1E3A2F',
                        'dark-green-light': '#2A4A3C',
                        'dark-brown': '#2D2419',
                        cream: '#F5F0E8',
                        'cream-dark': '#E8E0D4',
                        'orange-accent': '#9A5B21',
                    },
                    fontFamily: {
                        'playfair': ['Playfair Display', 'serif'],
                        'inter': ['Inter', 'sans-serif'],
                    },
                }
            }
        }
    </script>
    
    <!-- AlpineJS (pinned; ticket #16) -->
    <script defer src="https://cdn.jsdelivr.net/npm/alpinejs@3.17.6/dist/cdn.min.js"></script>
    
    <!-- Lucide Icons (pinned + deferred; createIcons() runs on DOMContentLoaded, after deferred scripts; ticket #16) -->
    <script defer src="https://cdn.jsdelivr.net/npm/lucide@1.89.0/dist/umd/lucide.min.js"></script>
    
    <!-- Custom Styles -->
    <style>
        [x-cloak] { display: none !important; }
        
        .font-playfair { font-family: 'Playfair Display', serif; }
        .font-inter { font-family: 'Inter', sans-serif; }
        
        /* Smooth scroll */
        html { scroll-behavior: smooth; }
        
        /* Custom scrollbar */
        ::-webkit-scrollbar { width: 8px; }
        ::-webkit-scrollbar-track { background: #2D2419; }
        ::-webkit-scrollbar-thumb { background: #E5A935; border-radius: 4px; }
        
        /* Animation classes */
        .fade-in { opacity: 0; transform: translateY(20px); transition: opacity 0.6s ease, transform 0.6s ease; }
        .fade-in.visible { opacity: 1; transform: translateY(0); }
        
        /* Hero gradient overlay */
        .hero-overlay {
            background: linear-gradient(to bottom, rgba(30, 58, 47, 0.4) 0%, rgba(30, 58, 47, 0.6) 100%);
        }
        
        /* Package card hover */
        .package-card { transition: transform 0.3s ease, box-shadow 0.3s ease; }
        .package-card:hover { transform: translateY(-8px); box-shadow: 0 20px 40px rgba(0,0,0,0.15); }
        
        /* Gallery image hover */
        .gallery-item { overflow: hidden; }
        .gallery-item img { transition: transform 0.5s ease; }
        .gallery-item:hover img { transform: scale(1.05); }
        
        /* Button animations */
        .btn-primary { transition: all 0.3s ease; }
        .btn-primary:hover { background-color: #D49A2E; transform: translateY(-2px); }
        
        .btn-outline { transition: all 0.3s ease; }
        .btn-outline:hover { background-color: rgba(229, 169, 53, 0.1); }
    </style>
</head>
<body class="font-inter text-gray-800 antialiased" x-data="{ scrolled: false }" @scroll.window="scrolled = window.scrollY > 50">
    
    <!-- Navigation -->
    <nav class="fixed top-0 left-0 right-0 z-50 transition-all duration-300" 
         :class="scrolled ? 'bg-dark-brown/95 backdrop-blur-sm shadow-lg' : 'bg-transparent'">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="flex items-center justify-between h-20">
                
                <!-- Logo -->
                <?php $logoImageSrc = image('logo.png'); ?>
                <a href="/" class="flex items-center gap-3">
                    <div class="w-10 h-10 rounded-full bg-primary flex items-center justify-center overflow-hidden">
                        <img src="<?php echo $logoImageSrc; ?>"<?php echo imageSizeAttrs($logoImageSrc); ?> alt="Wilpattu Nature" class="w-full h-full object-cover" onerror="this.src='https://via.placeholder.com/40?text=WN'">
                    </div>
                    <span class="text-white font-playfair text-xl font-bold">Wilpattu Nature</span>
                </a>
                
                <!-- Desktop Navigation -->
                <div class="hidden md:flex items-center gap-8">
                    <?php foreach (getNavigation() as $nav): ?>
                        <?php if ($nav['page'] !== 'gallery-page'): ?>
                            <a href="<?php echo $nav['url']; ?>" 
                               class="text-white/90 hover:text-primary text-sm font-medium uppercase tracking-wider transition-colors">
                                <?php echo e($nav['label']); ?>
                            </a>
                        <?php else: ?>
                            <a href="<?php echo $nav['url']; ?>" 
                               class="text-white/90 hover:text-primary text-sm font-medium uppercase tracking-wider transition-colors">
                                <?php echo e($nav['label']); ?>
                            </a>
                        <?php endif; ?>
                    <?php endforeach; ?>
                </div>
                
                <!-- Book Now Button -->
                <a href="/#contact" class="hidden md:inline-flex items-center gap-2 bg-primary hover:bg-primary-dark text-dark-brown font-semibold px-6 py-2.5 rounded-lg transition-all duration-300 hover:-translate-y-0.5">
                    <i data-lucide="phone" class="w-4 h-4"></i>
                    Book Now
                </a>
                
                <!-- Mobile Menu Button -->
                <button @click="mobileMenuOpen = !mobileMenuOpen"
                        class="md:hidden text-white p-2"
                        aria-label="Toggle navigation menu"
                        x-data="{ mobileMenuOpen: false }">
                    <i data-lucide="menu" class="w-6 h-6" x-show="!mobileMenuOpen"></i>
                    <i data-lucide="x" class="w-6 h-6" x-show="mobileMenuOpen" x-cloak></i>
                </button>
            </div>
        </div>
        
        <!-- Mobile Menu -->
        <div x-data="{ mobileMenuOpen: false }" 
             x-show="mobileMenuOpen" 
             x-transition:enter="transition ease-out duration-200"
             x-transition:enter-start="opacity-0 -translate-y-4"
             x-transition:enter-end="opacity-100 translate-y-0"
             x-transition:leave="transition ease-in duration-150"
             x-transition:leave-start="opacity-100 translate-y-0"
             x-transition:leave-end="opacity-0 -translate-y-4"
             class="md:hidden bg-dark-brown/98 backdrop-blur-sm border-t border-white/10"
             x-cloak>
            <div class="px-4 py-4 space-y-3">
                <?php foreach (getNavigation() as $nav): ?>
                    <a href="<?php echo $nav['url']; ?>" 
                       @click="mobileMenuOpen = false"
                       class="block text-white/90 hover:text-primary py-2 text-sm font-medium uppercase tracking-wider">
                        <?php echo e($nav['label']); ?>
                    </a>
                <?php endforeach; ?>
                <a href="/#contact" 
                   class="block w-full text-center bg-primary text-dark-brown font-semibold px-6 py-3 rounded-lg mt-4">
                    Book Now
                </a>
            </div>
        </div>
    </nav>
