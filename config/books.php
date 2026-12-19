<?php

return [

    /*
    | Hosts whose PDF files may be streamed into the in-app reader.
    | A matching host, or a subdomain of it, is allowed. Any other
    | address stays on its own website and the reader logs the page.
    */
    'pdf_hosts' => [
        'github.com',
        'githubusercontent.com',
        'archive.org',
    ],

    'copyright' => [
        /*
        | US public-domain cutoff: works published in this year or earlier
        | may be claimed as public domain. In 2026 that year is 1930.
        */
        'public_domain_lag_years' => 96,

        'scan_bytes' => 1048576,

        'blocked_titles' => [
            'secrets of divine love',
            'a spiritual journey into the heart of islam',
            'the sealed nectar',
            'ar-raheeq al-makhtum',
            'ar raheeq al makhtum',
            'raheeq al-makhtum',
        ],

        'blocked_authors' => [
            'helwa',
            'a helwa',
            'a. helwa',
        ],

        'blocked_url_fragments' => [
            'library.rar',
            'view_archive.php',
            'discord.com',
            'discordapp.com',
            'discordapp.net',
            'secrets of divine love',
            'secrets%20of%20divine%20love',
        ],
    ],

];
