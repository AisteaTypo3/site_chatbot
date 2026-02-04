<?php

$EM_CONF[$_EXTKEY] = [
    'title' => 'Site Chatbot',
    'description' => 'RAG-based site chatbot for TYPO3 v13 using MariaDB FULLTEXT',
    'category' => 'plugin',
    'author' => 'Aistea',
    'author_email' => '',
    'state' => 'beta',
    'clearCacheOnLoad' => true,
    'version' => '1.0.0',
    'constraints' => [
        'depends' => [
            'typo3' => '13.4.0-13.99.99'
        ],
        'conflicts' => [],
        'suggests' => [],
    ],
];
