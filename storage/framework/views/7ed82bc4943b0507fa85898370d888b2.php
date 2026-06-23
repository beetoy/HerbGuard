<?php $__env->startSection('title', 'HerbGuard'); ?>

<?php $__env->startSection('content'); ?>
    <?php echo $__env->make('components.navbar', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>

    <section class="hero" aria-labelledby="hero-title">
        <div class="hero-bg-mark">
            <img src="<?php echo e(asset('images/herb_logo.png')); ?>" alt="">
        </div>
        <div class="container hero-inner">
            <div class="hero-eyebrow">
                <span class="hero-eyebrow-dot"></span>
                AI-powered herbal plant identification
            </div>
            <h1 id="hero-title" class="hero-title">HerbGuard</h1>
            <p class="hero-sub">
                Point your camera at any herb. Instantly know its name, medicinal properties, how to prepare it, and whether it's safe for you.
            </p>
            <div class="hero-cta">
                <?php if(auth()->guard()->check()): ?>
                    <a href="<?php echo e(route(auth()->user()->homeRoute())); ?>" class="btn-hero">Open HerbGuard</a>
                <?php else: ?>
                    <a href="<?php echo e(route('register')); ?>" class="btn-hero">Get started free</a>
                    <a href="<?php echo e(route('login')); ?>" class="btn-hero-outline">Sign in</a>
                <?php endif; ?>
            </div>
            <div class="hero-proof" aria-label="HerbGuard highlights">
                <div>
                    <strong>Instant ID</strong>
                    <span>Snap a photo, get a match in seconds</span>
                </div>
                <div>
                    <strong>Safety first</strong>
                    <span>Dosage, prep notes & contraindications</span>
                </div>
                <div>
                    <strong>Track & log</strong>
                    <span>Personal intake schedules & reminders</span>
                </div>
            </div>
        </div>
    </section>

    <main>
        
        <section class="section section-tight" id="how-it-works">
            <div class="container">
                <div class="section-heading">
                    <div>
                        <p class="section-eyebrow">How it works</p>
                        <h2 class="section-title">From leaf to knowledge in three steps</h2>
                    </div>
                    <p class="section-sub">No botany degree needed. HerbGuard guides you from an uncertain photo to confident, actionable plant knowledge.</p>
                </div>

                <div class="steps-grid">
                    <article class="step-card">
                        <span class="step-num">01</span>
                        <div class="step-icon">
                            <svg viewBox="0 0 18 18" fill="none" stroke="currentColor" stroke-width="1.4" stroke-linecap="round"><rect x="2" y="3" width="14" height="12" rx="2"/><circle cx="9" cy="9" r="3"/><path d="M12.5 3.5l1-1M14 7h1M12.5 11.5l1 1"/></svg>
                        </div>
                        <h3 class="step-title">Photograph the plant</h3>
                        <p class="step-desc">Open the scanner and take a clear photo of any herb — leaves, stems, or flowers all work. The AI analyses shape, colour, and texture patterns.</p>
                    </article>
                    <article class="step-card">
                        <span class="step-num">02</span>
                        <div class="step-icon">
                            <svg viewBox="0 0 18 18" fill="none" stroke="currentColor" stroke-width="1.4" stroke-linecap="round"><path d="M2 9h14M9 2l4 7-4 7"/><circle cx="4" cy="9" r="1.5"/></svg>
                        </div>
                        <h3 class="step-title">Explore its profile</h3>
                        <p class="step-desc">See the plant's scientific and local names, family, known conditions it addresses, which part to use, and how to prepare it — all in one clean view.</p>
                    </article>
                    <article class="step-card">
                        <span class="step-num">03</span>
                        <div class="step-icon">
                            <svg viewBox="0 0 18 18" fill="none" stroke="currentColor" stroke-width="1.4" stroke-linecap="round"><path d="M4 9l4 4 6-6"/><circle cx="9" cy="9" r="7"/></svg>
                        </div>
                        <h3 class="step-title">Build a safe routine</h3>
                        <p class="step-desc">Add the herb to your personal intake tracker, set a duration and notes, and revisit your history any time to stay informed and consistent.</p>
                    </article>
                </div>
            </div>
        </section>

        
        <section class="section feature-band">
            <div class="container">
                <div class="feature-layout">
                    <div>
                        <p class="section-eyebrow">Everything you need</p>
                        <h2 class="section-title">One place for all your herbal knowledge</h2>
                        <p class="section-sub">
                            HerbGuard organises scanning, plant research, intake scheduling, and account security into separate, focused workspaces — so you never feel overwhelmed.
                        </p>
                    </div>
                    <div class="features-grid">
                        <article class="feat-card">
                            <h3 class="feat-title">AI Plant Scanner</h3>
                            <p class="feat-desc">Upload a photo or use your camera. The model returns a confidence score, scientific classification, and a full match summary saved to your scan history.</p>
                        </article>
                        <article class="feat-card">
                            <h3 class="feat-title">Herb Library</h3>
                            <p class="feat-desc">Browse hundreds of Philippine herbal plants filtered by family, region, or province. Tap any card to read preparation methods, dosages, and local names.</p>
                        </article>
                        <article class="feat-card">
                            <h3 class="feat-title">Intake Tracker</h3>
                            <p class="feat-desc">Log what you take, when you take it, and why. Set a start date, duration, and personal notes so your herbal routine stays organised and intentional.</p>
                        </article>
                        <article class="feat-card">
                            <h3 class="feat-title">Secure Account</h3>
                            <p class="feat-desc">Two-factor authentication, login-attempt lockout, profile photo, and role-based access controls keep your data private and your account protected.</p>
                        </article>
                    </div>
                </div>
            </div>
        </section>

        
        <section class="section trust-section">
            <div class="container">
                <div class="section-heading" style="margin-bottom:2.5rem;">
                    <div>
                        <p class="section-eyebrow">Why HerbGuard</p>
                        <h2 class="section-title">Built around safety and clarity</h2>
                    </div>
                    <p class="section-sub">
                        Traditional herbal knowledge is valuable — but only when it's accurate and responsibly applied. HerbGuard brings that care into every feature.
                    </p>
                </div>
                <div class="trust-grid">
                    <div class="trust-item">
                        <div class="trust-icon">
                            <svg viewBox="0 0 18 18" fill="none" stroke="currentColor" stroke-width="1.4" stroke-linecap="round"><path d="M9 2l1.5 4.5H15l-3.75 2.75L12.75 14 9 11.25 5.25 14l1.5-4.75L3 6.5h4.5L9 2z"/></svg>
                        </div>
                        <h4>Confidence scores</h4>
                        <p>Every scan shows how certain the AI is, so you always know when to double-check before acting on a result.</p>
                    </div>
                    <div class="trust-item">
                        <div class="trust-icon">
                            <svg viewBox="0 0 18 18" fill="none" stroke="currentColor" stroke-width="1.4" stroke-linecap="round"><path d="M9 1l2 6h6l-5 3.5L14 17 9 13.5 4 17l2-6.5L1 7h6L9 1z"/><path d="M9 7v4M9 13h.01"/></svg>
                        </div>
                        <h4>Preparation guidance</h4>
                        <p>Each plant entry details which part to use, how to prepare it (decoction, poultice, infusion), and the suggested dosage range.</p>
                    </div>
                    <div class="trust-item">
                        <div class="trust-icon">
                            <svg viewBox="0 0 18 18" fill="none" stroke="currentColor" stroke-width="1.4" stroke-linecap="round"><rect x="2" y="2" width="14" height="14" rx="3"/><path d="M6 9h6M9 6v6"/></svg>
                        </div>
                        <h4>Scan history</h4>
                        <p>Every scan you run is saved. Review past identifications, re-open plant details, or track when you first discovered a specific herb.</p>
                    </div>
                    <div class="trust-item">
                        <div class="trust-icon">
                            <svg viewBox="0 0 18 18" fill="none" stroke="currentColor" stroke-width="1.4" stroke-linecap="round"><circle cx="9" cy="9" r="7"/><path d="M9 5v4l3 2"/></svg>
                        </div>
                        <h4>Intake reminders</h4>
                        <p>Set a start and end date for each herb in your tracker so you stay consistent with routines instead of forgetting mid-course.</p>
                    </div>
                </div>
            </div>
        </section>

        
        <section class="section" style="padding-top:0;">
            <div class="container">
                <div class="disclaimer-banner">
                    <div class="disclaimer-icon">
                        <svg viewBox="0 0 18 18" fill="none" stroke="currentColor" stroke-width="1.4" stroke-linecap="round"><circle cx="9" cy="9" r="7"/><path d="M9 8v4M9 6h.01"/></svg>
                    </div>
                    <p class="disclaimer-text">
                        <strong>Health disclaimer:</strong> HerbGuard provides informational guidance only. It does not replace professional medical advice, diagnosis, or treatment. Always consult a qualified healthcare provider before starting any herbal regimen.
                    </p>
                </div>
            </div>
        </section>

        
        <section class="section section-final">
            <div class="container">
                <div class="cta-banner">
                    <p class="cta-eyebrow">Ready when you are</p>
                    <h2 class="cta-title">Start with one scan</h2>
                    <p class="cta-sub">Create a free account, point your camera at any herb, and build a safe, informed plant routine — all in one place.</p>
                    <div class="cta-btns">
                        <?php if(auth()->guard()->check()): ?>
                            <a href="<?php echo e(route(auth()->user()->homeRoute())); ?>" class="btn-hero">Open HerbGuard</a>
                        <?php else: ?>
                            <a href="<?php echo e(route('register')); ?>" class="btn-hero">Create account</a>
                            <a href="<?php echo e(route('login')); ?>" class="btn-hero-outline">Sign in</a>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </section>
    </main>

    <footer class="footer">
        <div class="container footer-inner">
            <div class="nav-logo">
                <div class="nav-logo-mark">
                    <img src="<?php echo e(asset('images/herb_logo.png')); ?>" alt="HerbGuard" style="width:18px; height:18px; border-radius:50%; object-fit:contain;">
                </div>
                <span class="nav-logo-name">HerbGuard</span>
            </div>
            <p class="footer-copy">AI-powered herbal identification — informed, safe, and always in your hands.</p>
        </div>
    </footer>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('layouts.welcome', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH C:\Users\marcj\OneDrive\Desktop\HerbGuard\resources\views/welcome.blade.php ENDPATH**/ ?>