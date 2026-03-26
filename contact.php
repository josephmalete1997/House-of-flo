<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/db.php';
require_once __DIR__ . '/includes/cart.php';
require_once __DIR__ . '/includes/site_settings.php';
require_once __DIR__ . '/includes/public_layout.php';

hof_cart_bootstrap();
$cartCount = hof_cart_count();

$siteSettings = [];
try {
    $pdo = hof_db();
    $siteSettings = hof_site_settings_load($pdo);
} catch (Throwable $e) {
    $siteSettings = [];
}

$contactAddress = hof_site_setting($siteSettings, 'contact_address');
$contactPhones = hof_site_setting($siteSettings, 'contact_phones');
$contactEmail = hof_site_setting($siteSettings, 'contact_email');
$facebookUrl = hof_site_setting($siteSettings, 'facebook_url');

$contactOk = isset($_GET['sent']) && $_GET['sent'] === '1';
$contactErr = isset($_GET['err']) ? (string) $_GET['err'] : '';

$metaDesc = 'Contact House of Flo — enquiries, showroom appointments, and project consultations.';

hof_public_header('Contact', 'contact', $cartCount, $metaDesc);
?>
        <div class="hof-page-intro">
            <p class="hof-section-kicker">Get in touch</p>
            <h1 class="hof-section-title">Enquiries &amp; appointments</h1>
            <p class="hof-section-desc">Share your project, timeline, and the room you are furnishing. We reply with next steps and availability.</p>
        </div>

        <?php if ($contactOk): ?>
            <p class="hof-alert ok">Thank you — we will get back to you shortly.</p>
        <?php endif; ?>
        <?php if ($contactErr !== ''): ?>
            <p class="hof-alert"><?= htmlspecialchars($contactErr) ?></p>
        <?php endif; ?>

        <section class="hof-section" aria-labelledby="form-title">
            <h2 id="form-title" class="hof-visually-hidden">Contact form</h2>
            <div class="hof-contact">
                <div class="hof-contact-aside hof-reveal">
                    <div class="hof-contact-lines">
                        <?php if ($contactAddress !== ''): ?>
                            <div>
                                <span>Address</span>
                                <span class="hof-contact-block"><?= nl2br(htmlspecialchars($contactAddress)) ?></span>
                            </div>
                        <?php endif; ?>
                        <?php if ($contactPhones !== ''): ?>
                            <div>
                                <span>Phone</span>
                                <span class="hof-contact-block"><?= hof_phone_links_html($contactPhones) ?></span>
                            </div>
                        <?php endif; ?>
                        <?php if ($contactEmail !== ''): ?>
                            <div>
                                <span>Email</span>
                                <a href="mailto:<?= htmlspecialchars($contactEmail) ?>"><?= htmlspecialchars($contactEmail) ?></a>
                            </div>
                        <?php endif; ?>
                        <?php if ($facebookUrl !== ''): ?>
                            <div>
                                <span>Facebook</span>
                                <a href="<?= htmlspecialchars($facebookUrl) ?>" target="_blank" rel="noopener noreferrer">House of Flo on Facebook</a>
                            </div>
                        <?php endif; ?>
                        <?php if ($contactAddress === '' && $contactPhones === '' && $contactEmail === '' && $facebookUrl === ''): ?>
                            <p style="color:var(--hof-muted);font-size:0.95rem;">Add your address, phone, and email in <strong>Admin → Contact</strong>.</p>
                        <?php endif; ?>
                    </div>
                </div>
                <form class="hof-form hof-reveal" method="post" action="<?= htmlspecialchars(hof_url('contact_submit')) ?>" autocomplete="on">
                    <label for="name">Name</label>
                    <input type="text" id="name" name="name" required maxlength="120" autocomplete="name">

                    <label for="email">Email</label>
                    <input type="email" id="email" name="email" required maxlength="180" autocomplete="email">

                    <label for="phone">Phone</label>
                    <input type="text" id="phone" name="phone" maxlength="40" autocomplete="tel">

                    <label for="message">Message</label>
                    <textarea id="message" name="message" maxlength="4000" placeholder="Room type, dimensions, style references…"></textarea>

                    <button type="submit" class="hof-btn"><i class="fa-solid fa-paper-plane" aria-hidden="true"></i>Send message</button>
                </form>
            </div>
        </section>
<?php
hof_public_footer($siteSettings);
