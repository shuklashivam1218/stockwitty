<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Categories
    |--------------------------------------------------------------------------
    |
    | slug => label. The slug is what news_articles.category stores and what
    | the hub filters on (/news/?category=ipo). There is no admin screen for
    | these: categories are only a filter, and a new one is a line here.
    |
    */

    'categories' => [
        'ipo'             => 'IPO',
        'unlisted-shares' => 'Unlisted',
        'startup-funding' => 'Startup Funding',
        'mutual-funds'    => 'Mutual Funds',
    ],

    // Shown when a story has no byline of its own.
    'default_byline' => 'StocksWitty Newsroom',

    'max_watch_items' => 8,

];
