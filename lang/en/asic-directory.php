<?php

/** Participant tables per role (App\Services\ParticipantDirectory). */
return [
    'views' => [
        'treasurer' => ['title' => 'All participants', 'lead' => 'Who has paid, who has not, and when payment is due.', 'search' => 'Search name, email, institution or invoice number'],
        'reviewer' => ['title' => 'All abstracts', 'lead' => 'The status of every abstract. Author identities are hidden.', 'search' => 'Search title, keyword or number'],
        'secretariat' => ['title' => 'All participants', 'lead' => 'Attendance, presentation, slides and certificate of every participant.', 'search' => 'Search name, email, institution or title'],
        'admin' => ['title' => 'All participants', 'lead' => 'Every registration, from abstract to certificate.', 'search' => 'Search name, email, institution or title'],
        'presentations' => ['title' => 'Presentation slides', 'lead' => 'Presenters with an accepted abstract and the slides they have sent.', 'search' => 'Search name, title or institution'],
    ],
    'columns' => [
        'person' => 'Participant', 'contact' => 'Contact', 'type' => 'Type', 'invoice' => 'Invoice', 'amount' => 'Amount', 'payment' => 'Payment', 'due' => 'Due date',
        'number' => 'No.', 'title' => 'Abstract title', 'scope' => 'Theme', 'method' => 'Method', 'submitted' => 'Submitted', 'abstract' => 'Abstract', 'decided' => 'Decided',
        'trip' => 'Field trip', 'reregistered' => 'Re-registration', 'sessions' => 'Sessions attended', 'presented' => 'Presented', 'slides' => 'Slides', 'certificate' => 'Certificate',
        'publication' => 'Publication', 'mode' => 'Attendance', 'file' => 'Slide file', 'uploaded' => 'Sent on',
    ],
    'filters' => [
        'payment' => 'Payment', 'abstract' => 'Abstract status', 'type' => 'Participant type', 'mode' => 'Attendance', 'category' => 'Category', 'currency' => 'Currency', 'publication' => 'Publication',
        'scope' => 'Theme', 'method' => 'Method', 'trip' => 'Field trip', 'presented' => 'Presented', 'certificate' => 'Certificate', 'uploaded' => 'Slides',
    ],
    'export' => ['main' => 'Main registration', 'id' => 'Registration no.', 'name' => 'Name', 'institution' => 'Institution', 'country' => 'Country', 'email' => 'Email', 'phone' => 'Phone', 'type' => 'Type', 'mode' => 'Attendance', 'category' => 'Category', 'amount' => 'Amount', 'currency' => 'Currency'],
    'types' => ['Oral Presenter' => 'Oral presenter', 'Poster Presenter' => 'Poster presenter', 'Listener' => 'Non-presenter'],
    'trip' => ['1' => 'Joining', '0' => 'Not joining'], 'presented' => ['1' => 'Yes', '0' => 'Not yet'], 'certificate' => ['1' => 'Issued', '0' => 'Not yet'], 'uploaded' => ['1' => 'Sent', '0' => 'Not sent'], 'reregistered' => ['1' => 'Yes', '0' => 'Not yet'],
    'no_invoice' => 'No invoice yet', 'no_abstract' => 'Not submitted', 'all' => 'All', 'filter' => 'Filter', 'reset' => 'Clear filters', 'event' => 'Edition', 'open' => 'Open',
    'sort' => 'Sort', 'sorts' => ['newest' => 'Newest', 'oldest' => 'Oldest', 'name' => 'Name A–Z'], 'sort_title' => 'Title A–Z',
    'export_excel' => 'Export to Excel', 'download' => 'Download slides', 'zip' => 'Download all slides', 'zip_empty' => 'No slides match these filters yet.',
    'loading' => 'Loading…', 'empty' => 'No matching data.', 'failed' => 'The data could not be loaded.', 'count' => ':total records', 'count_people' => ':total records from :people people', 'prev' => 'Previous', 'next' => 'Next',
];
