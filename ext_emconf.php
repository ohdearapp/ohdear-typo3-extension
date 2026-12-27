<?php

/**
 * @copyright   (C) 2026 Oh Dear
 * @license     GNU General Public License version 2 or later; see LICENSE
 */

$EM_CONF[$_EXTKEY] = [
    'title' => 'Oh Dear',
    'description' => 'Your Oh Dear checks in the TYPO3 backend, broken links fixed in the content elements that hold them, and a health endpoint for Oh Dear\'s Application Health.',
    'category' => 'module',
    'author' => 'Oh Dear',
    'author_company' => 'Oh Dear',
    'state' => 'stable',
    'version' => '1.0.0',
    'constraints' => [
        'depends' => [
            'typo3' => '13.4.0-14.99.99',
            'php' => '8.2.0-8.99.99',
        ],
        'suggests' => [
            'scheduler' => '',
        ],
    ],
];
