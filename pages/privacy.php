<?php
/**
 * Privacy Policy page.
 *
 * Statements without a [Confirm] marker describe what the website does today.
 * Anything not built yet is marked as planned, and legal decisions are marked [Confirm].
 */

// Set to false ONLY when this text has been reviewed and every "[Confirm" note is resolved.
$isDraft = true;

$seo = [
    'title'       => 'Privacy Policy | Morpix Digital',
    'description' => 'How Morpix Digital collects, uses and protects personal information on this website.',
    'robots'      => $isDraft ? 'noindex, follow' : 'index, follow',
];

$breadcrumbs = [
    ['label' => 'Home', 'path' => '/'],
    ['label' => 'Privacy Policy'],
];

$legalTitle   = 'Privacy Policy';
$legalIntro   = 'This policy explains what personal information we collect through this website, why we collect it and how we look after it.';
$legalUpdated = null; // replace with a date such as '15 December 2026' when final

$sections = [
    'who-we-are'                  => 'Who we are',
    'information-we-collect'      => 'Information we collect',
    'how-we-use-information'      => 'How we use your information',
    'email-communications'        => 'Email communications',
    'cookies-and-browser-storage' => 'Cookies and browser storage',
    'third-party-services'        => 'Third-party services',
    'sharing-information'         => 'Sharing your information',
    'retention'                   => 'How long we keep information',
    'security'                    => 'Security',
    'your-rights'                 => 'Your rights and requests',
    'children'                    => 'Children',
    'changes'                     => 'Changes to this policy',
    'contact'                     => 'Contact us',
];

require ROOT_PATH . '/components/header.php';
require ROOT_PATH . '/components/breadcrumbs.php';
require ROOT_PATH . '/components/legal-header.php';
?>

<div class="site-container max-w-3xl pb-16 lg:pb-24">
    <div class="article-body">

        <h2 id="who-we-are" class="scroll-mt-24">Who we are</h2>
        <p>
            Morpix Digital is a web design agency based in Kenya. We are responsible for the personal information collected
            through this website at <a href="<?= e((string) config('contact.website')) ?>"><?= e((string) config('contact.website')) ?></a>.
            You can contact us at <a href="mailto:<?= e((string) config('contact.email')) ?>"><?= e((string) config('contact.email')) ?></a>.
        </p>
        <p>
            <?= $confirm('add your registered business name and address, and check whether you need to register with the Office of the Data Protection Commissioner (ODPC)') ?>
        </p>

        <h2 id="information-we-collect" class="scroll-mt-24">Information we collect</h2>

        <h3>When you use our contact form</h3>
        <p>
            We collect the details you enter: your full name, email address, phone number (optional), the service you are
            interested in, and your message. This information is stored in our website database and sent to us by email.
        </p>

        <h3>Security information</h3>
        <p>
            To limit spam and repeated submissions, we create a scrambled, one-way code from your IP address (a &ldquo;hash&rdquo;).
            We store this code with your message and use it to count how often a form is submitted. We do not store your IP address
            itself in our website database.
        </p>

        <h3>Information from your browser</h3>
        <p>
            Like any website, our hosting provider and the third-party services listed below receive technical information that your
            browser sends automatically, such as your IP address and browser type, when you load a page.
            <?= $confirm('check what visitor logs your hosting provider keeps and for how long') ?>
        </p>

        <h3>Newsletter subscriptions</h3>
        <p>
            If you subscribe to our newsletter, we collect your email address, the date you subscribed and whether you confirmed
            your subscription.
        </p>
        <p>
            <?= $confirm('the newsletter is not live yet. Keep this section only once the newsletter launches, and check that it matches how it works') ?>
        </p>

        <h2 id="how-we-use-information" class="scroll-mt-24">How we use your information</h2>
        <ul>
            <li>to reply to your message, discuss your project and prepare a quote;</li>
            <li>to keep a record of our communication with you;</li>
            <li>to protect the website from spam and abuse, and to keep it secure;</li>
            <li>to send you our newsletter, only if you subscribe and confirm your subscription.</li>
        </ul>
        <p><?= $confirm('state the legal basis you rely on for each use, such as consent or your legitimate interests, once reviewed with a legal professional') ?></p>

        <h2 id="email-communications" class="scroll-mt-24">Email communications</h2>
        <p>
            When you contact us, we reply to the email address you provide. If you subscribe to our newsletter, we will send you a
            message asking you to confirm your email address, and we will only send newsletters to subscribers who have confirmed.
            Every newsletter will include a link to unsubscribe, and you can also ask us to remove you at any time by emailing us.
        </p>
        <p><?= $confirm('the newsletter and its confirmation and unsubscribe emails are planned, not live yet') ?></p>

        <h2 id="cookies-and-browser-storage" class="scroll-mt-24">Cookies and browser storage</h2>
        <ul>
            <li>
                <strong>Session cookie (<code>morpix_session</code>).</strong> When you open a page with a form, we set this essential cookie.
                It protects our forms against misuse and lets us show you a confirmation after you send a message. It is not used for
                tracking or advertising, and it is deleted when you close your browser.
            </li>
            <li>
                <strong>Newsletter pop-up preference.</strong> Our newsletter pop-up will remember on your device, using your browser&rsquo;s
                storage, whether you have closed it or subscribed, so that it does not keep appearing. This contains no personal
                information. <?= $confirm('planned, not live yet. Keep only once the pop-up launches') ?>
            </li>
            <li>
                <strong>Analytics and advertising.</strong> We do not currently use analytics or advertising cookies.
                <?= $confirm('update this if you add analytics or advertising tools later') ?>
            </li>
        </ul>

        <h2 id="third-party-services" class="scroll-mt-24">Third-party services</h2>
        <p>When you visit this website, your browser connects to the following services, which receive your IP address and browser details:</p>
        <ul>
            <li>
                <strong>Cloudflare Turnstile</strong>, on our contact form, checks that you are a real visitor and not a bot.
                Cloudflare&rsquo;s own privacy policy applies to the information it receives.
            </li>
            <li>
                <strong>Google Fonts</strong> provides the fonts used on our pages. Google&rsquo;s privacy policy applies.
            </li>
            <li>
                <strong>Tailwind CSS</strong> content delivery network (cdn.tailwindcss.com) provides the code used to style our pages.
            </li>
            <li>
                <strong>Our hosting and email providers</strong> store the website, its database and our email.
                <?= $confirm('name your hosting and email provider if you want to') ?>
            </li>
            <li>
                <strong>WhatsApp, Facebook and Instagram.</strong> If you click a link to one of these services, its own privacy policy applies.
            </li>
        </ul>
        <p>
            Some of these providers may process information outside Kenya.
            <?= $confirm('check the rules for transferring personal data outside Kenya and whether any extra steps are needed') ?>
        </p>

        <h2 id="sharing-information" class="scroll-mt-24">Sharing your information</h2>
        <p>
            We do not sell your personal information. We share it only with the service providers that help us run this website
            and our email, as described above, or where the law requires us to.
        </p>
        <p><?= $confirm('confirm that this statement is accurate for your business') ?></p>

        <h2 id="retention" class="scroll-mt-24">How long we keep information</h2>
        <p>
            We keep contact form messages for as long as we need them to reply to you and to keep a record of our communication.
            If you subscribe to our newsletter, we keep your email address until you unsubscribe, and we keep a record of unsubscribed
            addresses so that we do not email them again.
        </p>
        <p><?= $confirm('choose and state a specific retention period, for example how long inquiries are kept before deletion') ?></p>

        <h2 id="security" class="scroll-mt-24">Security</h2>
        <p>
            We take reasonable steps to protect your information, including spam and abuse protection on our forms, restricted access to
            our administration area and careful handling of the data we store. No method of sending information over the internet
            or storing it electronically is completely secure, so we cannot guarantee absolute security.
        </p>
        <p><?= $confirm('state that the website uses HTTPS only after the live site has HTTPS enabled and tested') ?></p>

        <h2 id="your-rights" class="scroll-mt-24">Your rights and requests</h2>
        <p>
            You can ask us to tell you what personal information we hold about you, to correct it, to delete it, or to stop using it
            for certain purposes. You can also withdraw your consent to receive our newsletter at any time. To make a request, email
            <a href="mailto:<?= e((string) config('contact.email')) ?>"><?= e((string) config('contact.email')) ?></a>.
        </p>
        <p>
            If you are in Kenya, you also have rights under the Data Protection Act, 2019, and you may complain to the
            Office of the Data Protection Commissioner (<a href="https://www.odpc.go.ke" target="_blank" rel="noopener noreferrer">odpc.go.ke</a>).
        </p>
        <p><?= $confirm('have this section checked against the Data Protection Act, 2019 and tell us how quickly you will respond to requests') ?></p>

        <h2 id="children" class="scroll-mt-24">Children</h2>
        <p>
            This website is intended for businesses and adults. It is not directed at children, and we do not knowingly collect
            personal information from children.
        </p>

        <h2 id="changes" class="scroll-mt-24">Changes to this policy</h2>
        <p>
            We may update this policy from time to time. The latest version will always be on this page, with the date it was last updated.
        </p>

        <h2 id="contact" class="scroll-mt-24">Contact us</h2>
        <p>
            If you have questions about this policy or how we handle your information, email us at
            <a href="mailto:<?= e((string) config('contact.email')) ?>"><?= e((string) config('contact.email')) ?></a>
            or contact us on WhatsApp at
            <a href="<?= e(whatsapp_url()) ?>" target="_blank" rel="noopener noreferrer"><?= e((string) config('contact.phone_display')) ?></a>.
        </p>

    </div>
</div>

<?php require ROOT_PATH . '/components/footer.php'; ?>