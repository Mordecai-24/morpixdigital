<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Repositories\PortfolioRepository;
use App\Security\Csrf;
use App\Security\ImageUploader;
use App\Security\Session;
use Throwable;

/**
 * Admin actions for portfolio projects. Only reached by signed-in administrators
 * (the Router enforces that). Call these before any HTML is output.
 */
final class AdminPortfolioController
{
    private const IMAGE_WIDTH  = 1200;
    private const IMAGE_HEIGHT = 900;

    private const GENERIC_ERROR = 'Sorry, something went wrong and the project was not saved. Please try again.';

    private PortfolioRepository $projects;

    public function __construct()
    {
        $this->projects = new PortfolioRepository();
    }

    /**
     * Add or edit form. Returns null when the project to edit does not exist.
     *
     * @return array{isEdit: bool, id: ?int, values: array<string, mixed>, currentImage: ?string, errors: array<string, string>, formError: ?string}|null
     */
    public function form(?int $id): ?array
    {
        Session::start();

        $project = null;

        if ($id !== null) {
            $project = $this->projects->find($id);

            if ($project === null) {
                return null;
            }
        }

        $state = [
            'isEdit'       => $id !== null,
            'id'           => $id,
            'values'       => [
                'title'        => (string) ($project['title'] ?? ''),
                'description'  => (string) ($project['description'] ?? ''),
                'website_url'  => (string) ($project['website_url'] ?? ''),
                'sort_order'   => (string) ($project['sort_order'] ?? '0'),
                'is_published' => $project === null ? true : (int) $project['is_published'] === 1,
                'is_featured'  => $project !== null && (int) $project['is_featured'] === 1,
                'remove_image' => false,
            ],
            'currentImage' => $project['image_path'] ?? null,
            'errors'       => [],
            'formError'    => null,
        ];

        if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') {
            return $state;
        }

        try {
            return $this->save($state, $project);
        } catch (Throwable $exception) {
            error_log('Admin portfolio save error: ' . $exception->getMessage());
            $state['formError'] = self::GENERIC_ERROR;

            return $state;
        }
    }

    /**
     * Publish, unpublish, feature, unfeature or delete one project (POST from the list page), then go back to the list.
     */
    public function action(int $id): never
    {
        Session::start();

        if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') {
            $this->redirect();
        }

        if (!Csrf::verify($_POST['csrf_token'] ?? null)) {
            $this->flash('error', 'Your session has expired. Please try again.');
            $this->redirect();
        }

        try {
            $project = $this->projects->find($id);

            if ($project === null) {
                $this->flash('error', 'That project no longer exists.');
                $this->redirect();
            }

            $title = (string) $project['title'];

            switch ($this->text('action')) {
                case 'publish':
                    $this->projects->setPublished($id, true);
                    $this->flash('success', '"' . $title . '" is now published.');
                    break;

                case 'unpublish':
                    $this->projects->setPublished($id, false);
                    $this->flash('success', '"' . $title . '" is now unpublished and hidden from the website.');
                    break;

                case 'feature':
                    $this->projects->setFeatured($id, true);
                    $this->flash('success', '"' . $title . '" is now featured.');
                    break;

                case 'unfeature':
                    $this->projects->setFeatured($id, false);
                    $this->flash('success', '"' . $title . '" is no longer featured.');
                    break;

                case 'delete':
                    $this->projects->delete($id);
                    ImageUploader::delete($project['image_path'] ?? null);
                    $this->flash('success', '"' . $title . '" was deleted.');
                    break;

                default:
                    $this->flash('error', 'Unknown action.');
            }
        } catch (Throwable $exception) {
            error_log('Admin portfolio action error: ' . $exception->getMessage());
            $this->flash('error', 'Something went wrong. Please try again.');
        }

        $this->redirect();
    }

    /**
     * @param array<string, mixed> $state
     * @param array<string, mixed>|null $project
     * @return array<string, mixed>
     */
    private function save(array $state, ?array $project): array
    {
        // A request bigger than PHP's post_max_size arrives with an empty $_POST.
        if ($_POST === [] && (int) ($_SERVER['CONTENT_LENGTH'] ?? 0) > 0) {
            $state['formError'] = 'The upload is too large. Please choose an image under 2 MB.';

            return $state;
        }

        if (!Csrf::verify($_POST['csrf_token'] ?? null)) {
            $state['formError'] = 'Your session has expired. Please try again.';

            return $state;
        }

        $values = [
            'title'        => $this->text('title'),
            'description'  => (string) preg_replace('/\s+/', ' ', $this->text('description')),
            'website_url'  => $this->normalizeUrl($this->text('website_url')),
            'sort_order'   => $this->text('sort_order') === '' ? '0' : $this->text('sort_order'),
            'is_published' => $this->checked('is_published'),
            'is_featured'  => $this->checked('is_featured'),
            'remove_image' => $this->checked('remove_image'),
        ];
        $state['values'] = $values;

        $errors = $this->validate($values);

        // Only process the image once the text fields are valid.
        $upload    = $_FILES['image'] ?? null;
        $hasUpload = is_array($upload) && (int) ($upload['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE;
        $newImage  = null;

        if ($errors === [] && $hasUpload) {
            $result = ImageUploader::store($upload, 'portfolio', self::IMAGE_WIDTH, self::IMAGE_HEIGHT);

            if ($result['ok']) {
                $newImage = $result['path'];
            } else {
                $errors['image'] = (string) $result['error'];
            }
        }

        if ($errors !== []) {
            $state['errors'] = $errors;

            return $state;
        }

        $oldImage  = $project['image_path'] ?? null;
        $imagePath = $oldImage;

        if ($newImage !== null) {
            $imagePath = $newImage;
        } elseif ($values['remove_image']) {
            $imagePath = null;
        }

        $data = [
            'title'        => $values['title'],
            'description'  => $values['description'],
            'website_url'  => $values['website_url'],
            'image_path'   => $imagePath,
            'is_featured'  => $values['is_featured'],
            'is_published' => $values['is_published'],
            'sort_order'   => (int) $values['sort_order'],
        ];

        try {
            if ($state['isEdit']) {
                $this->projects->update((int) $state['id'], $data);
            } else {
                $this->projects->create($data);
            }
        } catch (Throwable $exception) {
            ImageUploader::delete($newImage); // do not leave an orphan file behind
            throw $exception;
        }

        if ($oldImage !== null && $oldImage !== $imagePath) {
            ImageUploader::delete($oldImage);
        }

        $this->flash('success', $state['isEdit'] ? 'Project updated.' : 'Project added.');
        $this->redirect();
    }

    /**
     * @param array<string, mixed> $values
     * @return array<string, string>
     */
    private function validate(array $values): array
    {
        $errors = [];

        $titleLength = mb_strlen($values['title']);

        if ($titleLength < 3 || $titleLength > 150) {
            $errors['title'] = 'Please enter a title between 3 and 150 characters.';
        } elseif (preg_match('/[\x00-\x1F\x7F]/', $values['title']) === 1) {
            $errors['title'] = 'The title contains characters we cannot accept.';
        }

        $descriptionLength = mb_strlen($values['description']);

        if ($descriptionLength < 10 || $descriptionLength > 500) {
            $errors['description'] = 'Please enter a description between 10 and 500 characters.';
        } elseif (preg_match('/[\x00-\x1F\x7F]/', $values['description']) === 1) {
            $errors['description'] = 'The description contains characters we cannot accept.';
        }

        if ($values['website_url'] !== '' && !$this->isValidWebsiteUrl($values['website_url'])) {
            $errors['website_url'] = 'Please enter a valid website address, for example https://example.com';
        }

        if (preg_match('/^\d{1,4}$/', (string) $values['sort_order']) !== 1) {
            $errors['sort_order'] = 'Please enter a whole number from 0 to 9999.';
        }

        return $errors;
    }

    /** "example.com" becomes "https://example.com". */
    private function normalizeUrl(string $url): string
    {
        if ($url === '') {
            return '';
        }

        return preg_match('~^[a-z][a-z0-9+.\-]*://~i', $url) === 1 ? $url : 'https://' . $url;
    }

    private function isValidWebsiteUrl(string $url): bool
    {
        if (strlen($url) > 500 || filter_var($url, FILTER_VALIDATE_URL) === false) {
            return false;
        }

        $parts = parse_url($url);

        if (!is_array($parts) || !in_array(strtolower($parts['scheme'] ?? ''), ['http', 'https'], true)) {
            return false;
        }

        $host = (string) ($parts['host'] ?? '');

        return $host !== '' && str_contains($host, '.') && !isset($parts['user']) && !isset($parts['pass']);
    }

    private function text(string $key): string
    {
        $value = $_POST[$key] ?? '';

        return is_string($value) ? trim(str_replace("\0", '', $value)) : '';
    }

    private function checked(string $key): bool
    {
        return ($_POST[$key] ?? null) === '1';
    }

    private function flash(string $type, string $text): void
    {
        Session::set('admin_flash', ['type' => $type, 'text' => $text]);
    }

    private function redirect(): never
    {
        header('Location: ' . url('/admin/portfolio'), true, 303);
        exit;
    }
}