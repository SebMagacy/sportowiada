<?php

return [
    'empty' => [
        'heading' => 'No articles have been created yet.',
        'description' => 'An article is content published on the site, such as a match preview or report. Add your first article to start publishing.',
    ],
    'status' => [
        'unpublished' => 'Unpublished',
        'published' => 'Published',
    ],
    'publication_state' => [
        'unpublished' => 'Unpublished',
        'scheduled' => 'Scheduled',
        'published' => 'Published',
        'expired' => 'Expired',
    ],
    'language' => [
        'all' => 'All',
        'pl' => 'Polish',
        'en' => 'English',
        'de' => 'German',
    ],

    'read_more' => 'Read more',
    'title' => 'Articles',
    'singular' => 'article',
    'create_title' => 'Add article',

    'tabs' => [
        'content' => 'Content',
        'images' => 'Images and links',
        'publishing' => 'Publishing',
    ],
    'fields' => [
        'title' => 'Title',
        'content' => 'Content',
        'status' => 'Status',
        'category' => 'Category',
        'featured' => 'Featured',
        'language' => 'Language',
        'publish_up' => 'Publish from',
        'publish_down' => 'Publish until',
        'publication_state' => 'Publication state',
    ],
    'images' => [
        'intro' => 'Intro image',
        'full' => 'Full article image',
        'file' => 'Image',
        'alt' => 'Alternative text',
        'caption' => 'Caption',
        'type_not_allowed' => 'Unsupported file format',
        'allowed_types' => 'Allowed formats are JPG, PNG and WebP.',
    ],
    'read_more_limit' => 'The content may contain at most one "Read more" separator.',
    'read_more_top_level' => 'The "Read more" separator cannot be placed inside a quote, list or table. Place it between paragraphs.',
    'publish_down_after' => 'The publication end must be later than its start.',
];
