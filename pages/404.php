<?php
/**
 * 404 Not Found Page
 */

$pageTitle = 'Page Not Found | ' . SITE_NAME;
$pageDescription = 'The page you requested could not be found on Wilpattu Nature.';
$pageCanonical = false;
$pageRobots = 'noindex, nofollow';
$pageOgTitle = $pageTitle;
$pageOgDescription = $pageDescription;

include __DIR__ . '/../includes/header.php';
?>

<section class="min-h-screen flex items-center justify-center bg-cream py-20">
    <div class="max-w-2xl mx-auto px-4 sm:px-6 lg:px-8 text-center">
        <span class="text-orange-accent text-sm font-semibold uppercase tracking-widest mb-4 block">404</span>
        <h1 class="font-playfair text-4xl md:text-5xl font-bold text-dark-brown mb-6">
            Page Not Found
        </h1>
        <p class="text-gray-600 text-lg leading-relaxed mb-8">
            The page you’re looking for doesn’t exist or has moved. Return to the home page or browse the Gallery.
        </p>
        <div class="flex flex-col sm:flex-row gap-4 justify-center">
            <a href="/" class="inline-flex items-center justify-center gap-2 bg-primary text-dark-brown font-semibold px-8 py-4 rounded-lg text-lg">
                Back to Home
            </a>
            <a href="/gallery" class="inline-flex items-center justify-center gap-2 border-2 border-primary text-primary font-semibold px-8 py-4 rounded-lg text-lg hover:bg-primary/10">
                View Gallery
            </a>
        </div>
    </div>
</section>

<?php include __DIR__ . '/../includes/footer.php'; ?>
