<?php
declare(strict_types=1);

/**
 * Central site configuration.
 * Edit business details, navigation and services here.
 * Read values anywhere with config('contact.email'), config('site.name'), etc.
 */

$services = [
    [
        'name'    => 'Website Design',
        'path'    => '/services/web-design',
        'summary' => 'Professional, responsive websites designed around your business and your customers.',
    ],
    [
        'name'    => 'Website Redesign',
        'path'    => '/services/web-redesign',
        'summary' => 'A fresh, modern and easier-to-use website to replace one that no longer serves your business.',
    ],
    [
        'name'    => 'Website Maintenance',
        'path'    => '/services/website-maintenance',
        'summary' => 'Ongoing updates, backups and support to keep your website secure and running smoothly.',
    ],
];

return [
    'site' => [
        'name'        => 'Morpix Digital',
        'tagline'     => 'Quality You Can Trust.',
        'description' => 'Morpix Digital is a Kenya-based web design agency helping businesses build a strong online presence through professional, functional and responsive websites.',
        // Logo file inside public/assets/. Change the extension if yours is .svg or .webp.
        'logo'        => 'images/logo.png',
    ],

    'contact' => [
        'phone_display'    => '+254 790 817 832',
        'phone_link'       => '+254790817832',
        'whatsapp_number'  => '254790817832',
        'whatsapp_message' => 'Hello Morpix Digital, I would like to discuss a website project.',
        'email'            => 'info@morpixdigital.com',
        'website'          => 'https://morpixdigital.com',
    ],

    // PLACEHOLDERS: paste your real page URLs between the quotes.
    // While empty, the links point to "#". Do not go live with them empty.
    'social' => [
        'facebook'  => '',
        'instagram' => '',
    ],

    'nav' => [
        ['label' => 'Home',      'path' => '/'],
        ['label' => 'About',     'path' => '/about'],
        ['label' => 'Services',  'path' => '/services', 'children' => $services],
        ['label' => 'Portfolio', 'path' => '/portfolio'],
        ['label' => 'Blog',      'path' => '/blog'],
        ['label' => 'Contact',   'path' => '/contact'],
    ],

    'services' => $services,
];