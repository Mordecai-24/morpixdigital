<?php
/**
 * Terms and Conditions page.
 */

// Set to false ONLY when this text has been reviewed and every "[Confirm" note is resolved.
$isDraft = true;

$seo = [
    'title'       => 'Terms and Conditions | Morpix Digital',
    'description' => 'The terms and conditions for using the Morpix Digital website.',
    'robots'      => $isDraft ? 'noindex, follow' : 'index, follow',
];

$breadcrumbs = [
    ['label' => 'Home', 'path' => '/'],
    ['label' => 'Terms and Conditions'],
];

$legalTitle   = 'Terms and Conditions';
$legalIntro   = 'Please read these terms carefully before using the Morpix Digital website.';
$legalUpdated = null; // replace with a date such as '15 December 2026' when final

$sections = [
    'introduction'           => 'Introduction',
    'about-us'               => 'About us',
    'using-the-website'      => 'Using the website',
    'our-services'           => 'Our services',
    'intellectual-property'  => 'Intellectual property',
    'third-party-links'      => 'Third-party links',
    'disclaimer'             => 'Disclaimer',
    'limitation-of-liability' => 'Limitation of liability',
    'privacy'                => 'Privacy',
    'changes'                => 'Changes to these terms',
    'governing-law'          => 'Governing law',
    'contact'                => 'Contact us',
];

require ROOT_PATH . '/components/header.php';
require ROOT_PATH . '/components/breadcrumbs.php';
require ROOT_PATH . '/components/legal-header.php';
?>

<div class="site-container max-w-3xl pb-16 lg:pb-24">
    <div class="article-body">

        <h2 id="introduction" class="scroll-mt-24">Introduction</h2>
        <p>
            These Terms and Conditions explain the rules for using the Morpix Digital website at
            <a href="<?= e((string) config('contact.website')) ?>"><?= e((string) config('contact.website')) ?></a>.
            By using this website, you agree to these terms. If you do not agree, please do not use the website.
        </p>
        <p><?= $confirm('have this page reviewed by a qualified legal professional before it is published') ?></p>

        <h2 id="about-us" class="scroll-mt-24">About us</h2>
        <p>
            This website is operated by Morpix Digital, a web design agency based in Kenya. You can contact us by email at
            <a href="mailto:<?= e((string) config('contact.email')) ?>"><?= e((string) config('contact.email')) ?></a>
            or by phone and WhatsApp on <?= e((string) config('contact.phone_display')) ?>.
        </p>
        <p><?= $confirm('add your registered business name and registration details if you want them shown here') ?></p>

        <h2 id="using-the-website" class="scroll-mt-24">Using the website</h2>
        <p>You may use this website for lawful purposes only. You agree not to:</p>
        <ul>
            <li>try to gain unauthorized access to the website, its servers or any connected system;</li>
            <li>interfere with the website or its security, or introduce harmful code;</li>
            <li>use our forms to send spam, or false, misleading or unlawful content;</li>
            <li>copy or collect content from the website in an automated way that harms the website or its users.</li>
        </ul>

        <h2 id="our-services" class="scroll-mt-24">Our services</h2>
        <p>
            The information on this website about our services is general. It is not an offer or a quotation.
            The scope, price, timeline and other terms of each project are agreed with the client separately before work begins.
        </p>
        <p>
            Sending a message or requesting a quote through this website does not, by itself, create a contract
            or any obligation for you or for us.
        </p>
        <p>
            <?= $confirm('check that this section matches how you actually agree projects with clients, and add payment, ownership and maintenance terms if you want them shown here') ?>
        </p>

        <h2 id="intellectual-property" class="scroll-mt-24">Intellectual property</h2>
        <p>
            The content of this website, including its text, design, logo and graphics, belongs to Morpix Digital or is used
            with permission. You may not copy, reproduce or reuse it without our written permission.
        </p>
        <p>
            Our portfolio shows websites we have designed for clients. The names, logos and websites shown belong to their respective owners.
        </p>
        <p><?= $confirm('make sure you have your clients’ permission to show each portfolio project') ?></p>

        <h2 id="third-party-links" class="scroll-mt-24">Third-party links</h2>
        <p>
            This website links to other websites, including client websites shown in our portfolio, social media pages and WhatsApp.
            We do not control these websites and are not responsible for their content or practices.
        </p>

        <h2 id="disclaimer" class="scroll-mt-24">Disclaimer</h2>
        <p>
            We take care to keep the information on this website accurate and up to date, but we do not guarantee that it is
            complete, error-free or always available. The content is for general information only.
        </p>
        <p><?= $confirm('the exact legal wording of a disclaimer should come from a legal professional') ?></p>

        <h2 id="limitation-of-liability" class="scroll-mt-24">Limitation of liability</h2>
        <p>
            To the extent permitted by law, Morpix Digital is not responsible for any loss or damage that results from
            using this website or from being unable to use it.
        </p>
        <p><?= $confirm('the exact legal wording for limiting liability should come from a legal professional') ?></p>

        <h2 id="privacy" class="scroll-mt-24">Privacy</h2>
        <p>
            How we collect and use personal information is explained in our
            <a href="<?= e(url('/privacy')) ?>">Privacy Policy</a>.
        </p>

        <h2 id="changes" class="scroll-mt-24">Changes to these terms</h2>
        <p>
            We may update these terms from time to time. The latest version will always be on this page, with the date it was
            last updated. By continuing to use the website after a change, you accept the updated terms.
        </p>

        <h2 id="governing-law" class="scroll-mt-24">Governing law</h2>
        <p>
            These terms are governed by the laws that apply to our business.
            <?= $confirm('state which country’s laws apply and where disputes are handled, for example the laws of Kenya') ?>
        </p>

        <h2 id="contact" class="scroll-mt-24">Contact us</h2>
        <p>
            If you have any questions about these terms, email us at
            <a href="mailto:<?= e((string) config('contact.email')) ?>"><?= e((string) config('contact.email')) ?></a>
            or contact us on WhatsApp at
            <a href="<?= e(whatsapp_url()) ?>" target="_blank" rel="noopener noreferrer"><?= e((string) config('contact.phone_display')) ?></a>.
        </p>

    </div>
</div>

<?php require ROOT_PATH . '/components/footer.php'; ?>