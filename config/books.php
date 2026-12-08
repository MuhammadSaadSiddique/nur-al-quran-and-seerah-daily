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

];
