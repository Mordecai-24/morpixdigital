<?php
declare(strict_types=1);

/**
 * URL => page file inside the /pages folder.
 * {slug} matches lowercase letters, numbers and hyphens and is passed to the page as $params['slug'].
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
];