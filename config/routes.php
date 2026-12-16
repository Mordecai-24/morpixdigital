<?php
declare(strict_types=1);

/**
 * URL => page file.
 * Files starting with "admin/" live in the /admin folder and require a signed-in administrator.
 * All others live in the /pages folder.
 * {slug}, {token} and {id} match lowercase letters, numbers and hyphens and are passed to the page as $params.
 * A route whose page file does not exist yet simply shows the 404 page.
 */
return [
    '/'                              => 'home.php',
    '/about'                         => 'about.php',
    '/services'                      => 'services/index.php',
    '/services/web-design'           => 'services/web-design.php',
    '/services/web-redesign'         => 'services/web-redesign.php',
    '/services/website-maintenance'  => 'services/website-maintenance.php',
    '/portfolio'                     => 'portfolio.php',
    '/blog'                          => 'blog/index.php',
    '/blog/category/{slug}'          => 'blog/index.php',
    '/blog/{slug}'                   => 'blog/show.php',
    '/contact'                       => 'contact.php',
    '/terms'                         => 'terms.php',
    '/privacy'                       => 'privacy.php',
    '/newsletter'                    => 'newsletter/index.php',
    '/newsletter/token'              => 'newsletter/token.php',
    '/newsletter/confirm/{token}'    => 'newsletter/confirm.php',
    '/newsletter/unsubscribe/{token}' => 'newsletter/unsubscribe.php',

    // Admin area
    '/admin'                         => 'admin/dashboard.php',
    '/admin/login'                   => 'admin/login.php',
    '/admin/logout'                  => 'admin/logout.php',
    '/admin/portfolio'               => 'admin/portfolio/index.php',
    '/admin/portfolio/new'           => 'admin/portfolio/form.php',
    '/admin/portfolio/{id}/edit'     => 'admin/portfolio/form.php',
    '/admin/portfolio/{id}/action'   => 'admin/portfolio/action.php',
    '/admin/blog'                    => 'admin/blog/index.php',
    '/admin/blog/new'                => 'admin/blog/form.php',
    '/admin/blog/categories'         => 'admin/blog/categories.php',
    '/admin/blog/preview'            => 'admin/blog/preview.php',
    '/admin/blog/{id}/edit'          => 'admin/blog/form.php',
    '/admin/blog/{id}/action'        => 'admin/blog/action.php',
    '/admin/inquiries'               => 'admin/inquiries/index.php',
    '/admin/inquiries/{id}'          => 'admin/inquiries/view.php',
    '/admin/inquiries/{id}/action'   => 'admin/inquiries/action.php',
];