<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Repositories\InquiryAdminRepository;
use App\Security\Csrf;
use App\Security\Session;
use Throwable;

/**
 * Admin actions for contact form inquiries. Only reached by signed-in administrators
 * (the Router enforces that). Call these before any HTML is output.
 */
final class AdminInquiryController
{
    public const STATUSES = [
        'new'         => 'New',
        'in_progress' => 'In progress',
        'closed'      => 'Closed',
    ];

    private InquiryAdminRepository $inquiries;

    public function __construct()
    {
        $this->inquiries = new InquiryAdminRepository();
    }

    /**
     * One inquiry for the detail page. Opening it marks it as read.
     * Returns null when it does not exist.
     *
     * @return array<string, mixed>|null
     */
    public function view(int $id): ?array
    {
        Session::start();

        $inquiry = $this->inquiries->find($id);

        if ($inquiry === null) {
            return null;
        }

        if ((int) $inquiry['is_read'] === 0) {
            $this->inquiries->setRead($id, true);
            $inquiry['is_read'] = 1;
        }

        return $inquiry;
    }

    /** Mark read or unread, change the status, or delete one inquiry (POST), then go back. */
    public function action(int $id): never
    {
        Session::start();

        if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') {
            $this->redirect('/admin/inquiries');
        }

        if (!Csrf::verify($_POST['csrf_token'] ?? null)) {
            $this->flash('error', 'Your session has expired. Please try again.');
            $this->redirect('/admin/inquiries');
        }

        $detailPath = '/admin/inquiries/' . $id;

        try {
            $inquiry = $this->inquiries->find($id);

            if ($inquiry === null) {
                $this->flash('error', 'That inquiry no longer exists.');
                $this->redirect('/admin/inquiries');
            }

            $name = (string) $inquiry['full_name'];

            switch ($this->text('action')) {
                case 'mark_unread':
                    // Back to the list: opening the inquiry again would mark it as read straight away.
                    $this->inquiries->setRead($id, false);
                    $this->flash('success', 'The inquiry from ' . $name . ' was marked as unread.');
                    $this->redirect('/admin/inquiries');

                case 'mark_read':
                    $this->inquiries->setRead($id, true);
                    $this->flash('success', 'The inquiry from ' . $name . ' was marked as read.');
                    $this->redirect($detailPath);

                case 'set_status':
                    $status = $this->text('status');

                    if (!array_key_exists($status, self::STATUSES)) {
                        $this->flash('error', 'Please choose a valid status.');
                        $this->redirect($detailPath);
                    }

                    $this->inquiries->setStatus($id, $status);
                    $this->flash('success', 'Status changed to "' . self::STATUSES[$status] . '".');
                    $this->redirect($detailPath);

                case 'delete':
                    $this->inquiries->delete($id);
                    $this->flash('success', 'The inquiry from ' . $name . ' was deleted.');
                    $this->redirect('/admin/inquiries');

                default:
                    $this->flash('error', 'Unknown action.');
                    $this->redirect($detailPath);
            }
        } catch (Throwable $exception) {
            error_log('Admin inquiry action error: ' . $exception->getMessage());
            $this->flash('error', 'Something went wrong. Please try again.');
        }

        $this->redirect('/admin/inquiries');
    }

    private function text(string $key): string
    {
        $value = $_POST[$key] ?? '';

        return is_string($value) ? trim(str_replace("\0", '', $value)) : '';
    }

    private function flash(string $type, string $text): void
    {
        Session::set('admin_flash', ['type' => $type, 'text' => $text]);
    }

    private function redirect(string $path): never
    {
        header('Location: ' . url($path), true, 303);
        exit;
    }
}