<?php

/*
|--------------------------------------------------------------------------
| Admin panel roles & permissions
|--------------------------------------------------------------------------
| Add a role here and it appears in Users & roles automatically.
| '*' means every permission. Users whose role is not listed here
| (e.g. the default "user" role) cannot sign in to the admin panel.
*/
return [
    'permissions' => [
        'posts.own' => 'Write blog posts and edit their own drafts',
        'posts.all' => 'Edit every blog post (any author)',
        'posts.publish' => 'Publish, unpublish and delete blog posts',
        'content.manage' => 'Services, packages, FAQs and content blocks',
        'pages.manage' => 'Pages SEO (meta titles, descriptions, canonical)',
        'seo.view' => 'Site SEO health report',
        'redirects.manage' => 'Redirects and 404 monitor',
        'inquiries.manage' => 'View and manage inquiries',
        'settings.seo' => 'SEO, tracking and robots settings',
        'settings.manage' => 'All site settings (brand, social, footer, custom code)',
        'users.manage' => 'Add, edit and remove users',
    ],

    'roles' => [
        'admin' => [
            'label' => 'Administrator',
            'description' => 'Full access, including users, settings and custom code.',
            'permissions' => ['*'],
        ],
        'editor' => [
            'label' => 'Editor',
            'description' => 'Manages all blog posts and website content, publishes articles, handles SEO pages and inquiries.',
            'permissions' => ['posts.own', 'posts.all', 'posts.publish', 'content.manage', 'pages.manage', 'seo.view', 'inquiries.manage'],
        ],
        'author' => [
            'label' => 'Author',
            'description' => 'Writes blog posts and submits them for review. Cannot publish or edit other people\'s posts.',
            'permissions' => ['posts.own'],
        ],
        'seo_manager' => [
            'label' => 'SEO manager',
            'description' => 'Improves SEO on every post and page, manages redirects, the 404 monitor and SEO settings. Cannot publish.',
            'permissions' => ['posts.all', 'pages.manage', 'seo.view', 'redirects.manage', 'settings.seo'],
        ],
        'support' => [
            'label' => 'Support',
            'description' => 'Can only view and update inquiries.',
            'permissions' => ['inquiries.manage'],
        ],
    ],
];
