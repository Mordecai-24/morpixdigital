<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Repositories\InquiryRepository;
use App\Security\ClientIp;
use App\Security\Csrf;
use App\Security\RateLimiter;
use App\Security\Session;
use App\Security\SpamFilter;
use App\Security\Turnstile;
use App\Services\MailService;
use Throwable;

/**
 * Handles the contact form. Call handle() before any HTML is output:
 * on success it redirects and stops.
 */
final class ContactController
{
    private const RATE_LIMIT_HITS    = 5;    // attempts allowed...
    private const RATE_LIMIT_SECONDS = 900;  // ...per 15 minutes, per visitor
    private const MAX_LINKS          = 2;

    private const GENERIC_ERROR = 'Sorry, we could not send your message. Please try again, or contact us on WhatsApp or by email.';

    /**
     * @return array{sent: bool, formError: ?string, errors: array<string, string>, serviceOptions: array<string, string>, values: array<string, string>}
     */
    public function handle(): array
    {
        Session::start();

        $serviceOptions = $this->serviceOptions();

        $state = [
            'sent'           => false,
            'formError'      => null,
            'errors'         => [],
            'serviceOptions' => $serviceOptions,
            'values'         => [
                'full_name' => '',
                'email'     => '',
                'phone'     => '',
                'service'   => $this->preselectedService($serviceOptions),
                'message'   => '',
            ],
        ];

        // Shown once after a successful submission (see the redirect at the end of process()).
        if (Session::pull('contact_sent') === true) {
            $state['sent'] = true;

            return $state;
        }

        if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') {
            return $state;
        }

        try {
            return $this->process($state);
        } catch (Throwable $exception) {
            error_log('Contact form error: ' . $exception->getMessage());
            $state['formError'] = self::GENERIC_ERROR;

            return $state;
        }
    }

    /**
     * @param array<string, mixed> $state
     * @return array<string, mixed>
     */
    private function process(array $state): array
    {
        $values = [
            'full_name' => $this->post('full_name'),
            'email'     => $this->post('email'),
            'phone'     => $this->post('phone'),
            'service'   => $this->post('service'),
            'message'   => $this->post('message'),
        ];
        $state['values'] = $values;

        // 1. Honeypot: real visitors never see or fill this field.
        if ($this->post('homepage_url') !== '') {
            error_log('Contact form: honeypot field was filled in.');
            $state['formError'] = self::GENERIC_ERROR;

            return $state;
        }

        // 2. CSRF token.
        if (!Csrf::verify($_POST['csrf_token'] ?? null)) {
            $state['formError'] = 'Your session has expired. Please try submitting the form again.';

            return $state;
        }

        // 3. Rate limit (every attempt counts, including ones with mistakes).
        if (RateLimiter::tooMany('contact', self::RATE_LIMIT_HITS, self::RATE_LIMIT_SECONDS)) {
            http_response_code(429);
            $state['formError'] = 'You have sent several messages in a short time. Please wait a few minutes and try again, or contact us on WhatsApp.';

            return $state;
        }

        // 4 and 5. Field validation, including link rules.
        $errors = $this->validate($values, $state['serviceOptions']);

        if ($errors !== []) {
            $state['errors'] = $errors;

            return $state;
        }

        // 6. Turnstile (an external request, so it comes after the cheap checks).
        $verification = Turnstile::verify($_POST['cf-turnstile-response'] ?? null, ClientIp::get(), 'contact');

        if (!$verification['success']) {
            $state['formError'] = $verification['message'];

            return $state;
        }

        // 7. Save the inquiry. This is the source of truth, even if email fails.
        $serviceLabel = $state['serviceOptions'][$values['service']];

        (new InquiryRepository())->create(
            $values['full_name'],
            $values['email'],
            $values['phone'] !== '' ? $values['phone'] : null,
            $serviceLabel,
            $values['message'],
            ClientIp::hashed('inquiry')
        );

        // 8. Notify the business. A failure is logged but never shown to the visitor.
        (new MailService())->sendTemplate(
            (string) config('contact.email'),
            'New website inquiry from ' . $values['full_name'],
            'inquiry-notification',
            [
                'full_name'   => $values['full_name'],
                'email'       => $values['email'],
                'phone'       => $values['phone'],
                'service'     => $serviceLabel,
                'message'     => $values['message'],
                'received_at' => date('j F Y, H:i'),
            ],
            'inquiry_notification',
            [$values['email'], $values['full_name']]
        );

        // 9. Post-Redirect-Get: refreshing the page cannot send the form twice.
        Csrf::refresh();
        Session::set('contact_sent', true);
        header('Location: ' . url('/contact'), true, 303);
        exit;
    }

    /**
     * @param array<string, string> $values
     * @param array<string, string> $serviceOptions
     * @return array<string, string> field name => error message
     */
    private function validate(array $values, array $serviceOptions): array
    {
        $errors = [];

        $nameLength = mb_strlen($values['full_name']);

        if ($nameLength < 2 || $nameLength > 100) {
            $errors['full_name'] = 'Please enter your full name.';
        } elseif (preg_match('/[<>\x00-\x1F\x7F]/', $values['full_name']) === 1 || SpamFilter::countLinks($values['full_name']) > 0) {
            $errors['full_name'] = 'Please enter your name only.';
        }

        if ($values['email'] === '' || mb_strlen($values['email']) > 190 || filter_var($values['email'], FILTER_VALIDATE_EMAIL) === false) {
            $errors['email'] = 'Please enter a valid email address.';
        }

        if ($values['phone'] !== '') {
            $digits = strlen((string) preg_replace('/\D/', '', $values['phone']));

            if (preg_match('/^\+?[0-9 ()\-]{7,20}$/', $values['phone']) !== 1 || $digits < 7 || $digits > 15) {
                $errors['phone'] = 'Please enter a valid phone number, or leave this field empty.';
            }
        }

        if (!array_key_exists($values['service'], $serviceOptions)) {
            $errors['service'] = 'Please choose one of the options.';
        }

        $messageLength = mb_strlen($values['message']);

        if ($messageLength < 10 || $messageLength > 3000) {
            $errors['message'] = 'Please write a message between 10 and 3000 characters.';
        } elseif (preg_match('/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]/', $values['message']) === 1) {
            $errors['message'] = 'Your message contains characters we cannot accept.';
        } elseif (SpamFilter::countLinks($values['message']) > self::MAX_LINKS) {
            $errors['message'] = 'Please include no more than ' . self::MAX_LINKS . ' links in your message.';
        } elseif (SpamFilter::hasSuspiciousLink($values['message'])) {
            $errors['message'] = 'Your message contains a link we cannot accept. Please remove it and try again.';
        }

        return $errors;
    }

    /** One submitted text value, as a trimmed string (arrays and other tampering become ""). */
    private function post(string $key): string
    {
        $value = $_POST[$key] ?? '';

        if (!is_string($value)) {
            return '';
        }

        return trim(str_replace(["\0", "\r\n", "\r"], ['', "\n", "\n"], $value));
    }

    /** @return array<string, string> option value => label, built from config/app.php */
    private function serviceOptions(): array
    {
        $options = [];

        foreach (config('services') as $service) {
            $options[basename($service['path'])] = $service['name'];
        }

        $options['not-sure'] = 'Not sure yet';

        return $options;
    }

    /** @param array<string, string> $options */
    private function preselectedService(array $options): string
    {
        $requested = $_GET['service'] ?? '';

        return is_string($requested) && isset($options[$requested]) ? $requested : 'not-sure';
    }
}