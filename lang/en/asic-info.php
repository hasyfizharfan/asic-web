<?php

/** Public information pages. Main content (guidelines, FAQ, legal, venue) is managed by the committee in the Content menu. */
return [
    'menu' => 'Information menu',
    'nav_label' => 'Information',
    'groups' => ['participants' => 'For participants', 'conference' => 'About ASIC', 'legal' => 'Policies'],
    'nav' => [
        'downloads' => 'Downloads', 'guidelines' => 'Presentation guidelines', 'faq' => 'Questions and answers', 'venue' => 'Venue', 'accommodation' => 'Accommodation', 'travel' => 'Visa and travel',
        'archive' => 'Past conferences', 'gallery' => 'Gallery', 'sponsorship' => 'Sponsorship and exhibition', 'contact' => 'Contact',
        'terms' => 'Terms and conditions', 'privacy' => 'Privacy policy', 'ethics' => 'Publication ethics',
    ],
    'pages' => [
        'downloads' => ['Downloads', 'Templates and guidelines for abstracts, presentations and full papers.'],
        'guidelines' => ['Presentation guidelines', 'What to prepare for oral (onsite or online) and poster (onsite) presentations.'],
        'faq' => ['Questions and answers', 'Short answers about registration, abstracts, payment, presentations and publication.'],
        'venue' => ['Venue', 'Where the conference takes place, the rooms and how to get there.'],
        'accommodation' => ['Accommodation', 'The conference hotel, other hotels nearby and places to exchange money.'],
        'travel' => ['Visa and travel', 'What to prepare if you are coming from outside Indonesia or Padang.'],
        'archive' => ['Past conferences', 'Themes, speakers, publications and photos of ASIC since 2018.'],
        'gallery' => ['Gallery', 'ASIC in pictures, edition by edition.'],
        'sponsorship' => ['Sponsorship and exhibition', 'Support ASIC 2027 and meet the people who research and practise agriculture.'],
        'contact' => ['Contact', 'Pick a topic so that your message reaches the right team.'],
        'terms' => ['Terms and conditions', 'The rules of participation in the 4th ASIC 2027.'],
        'privacy' => ['Privacy policy', 'Which data the committee collects and what it is used for.'],
        'ethics' => ['Publication ethics', 'Guidelines for authors, reviewers and editors.'],
    ],
    'search' => ['title' => 'Search information', 'label' => 'Search the information pages', 'placeholder' => 'Search, for example certificate or visa', 'lead' => 'Type a keyword to search the guidelines, answers, venue, past conferences and policies.', 'found' => ':n results for “:q”', 'none' => 'No results. Try another word or contact the committee.', 'none_short' => 'No results.', 'see_all' => 'See all results'],
    'help' => ['title' => 'Still have a question?', 'action' => 'Contact the committee'],
    'downloads' => [
        'preview' => 'Preview', 'download' => 'Download', 'due' => 'Due :date', 'window' => 'Submit :date',
        'about' => [
            'Abstrak' => ['Abstract template', 'Layout for the title, authors, affiliations, abstract and keywords. Use it before you submit your abstract.'],
            'Presentasi' => ['Presentation template', 'Slide layout for oral presenters.'],
            'Artikel' => ['Full paper template', 'IOP Conference Series format. Use it once your abstract is accepted.'],
            'Panduan' => ['Presenter guide', 'How to prepare slides, name your file and present on Zoom.'],
        ],
    ],
    'guidelines' => [
        'oral' => 'Oral presentation', 'poster' => 'Poster presentation',
        'talk' => 'Presentation', 'discussion' => 'Discussion', 'minutes' => ':n minutes',
        'poster_size' => '60 × 160 cm', 'poster_parts' => ['Title, authors, affiliations', 'Abstract', 'Introduction', 'Methods', 'Results', 'Conclusion'],
        'poster_rules' => ['Onsite participants only.', 'Presenters provide the X-banner and its stand.', 'Stand by your poster during judging.', 'Poster session: 4 August 2027, 11:35–12:30 WIB.'],
        'due' => 'Slides are due', 'due_note' => 'Upload your slides through the Presentation menu in your account. PPT or PPTX, 25 MB at most. Poster presenters only bring their X-banner.',
        'file_name' => 'File name', 'file_name_note' => 'The ID number on your LoA, your last name, then your institution.', 'file_parts' => ['LoA ID', 'Last name', 'Institution'],
    ],
    'faq' => [
        'search' => 'Search questions', 'none' => 'No matching question. Try another word or contact the committee.',
        'groups' => ['Umum' => 'General and registration', 'Abstrak' => 'Abstracts', 'Pembayaran' => 'Payment', 'Presentasi' => 'Presentations', 'Kehadiran' => 'Attendance and certificates', 'Publikasi' => 'Publication'],
    ],
    'venue' => [
        'place' => 'Venue', 'date' => 'Date', 'format' => 'Format', 'hybrid' => 'Hybrid: in person or on Zoom', 'map' => 'Venue map', 'open_map' => 'Open in Google Maps',
        'rooms' => 'Rooms', 'room_list' => [['Ballroom', 'Opening, plenary sessions and closing'], ['Rooms A–F', 'Onsite parallel sessions'], ['Zoom', 'Online parallel session']],
        'stay' => 'Find a place to stay', 'stay_lead' => 'The conference hotel, other hotels nearby and places to exchange money.',
    ],
    'accommodation' => [
        'card' => 'Hotels near the venue and currency exchange.', 'at_venue' => 'The conference hotel', 'map' => 'View map', 'route' => 'Directions', 'website' => 'Website', 'offer' => 'Special rate for participants:',
        'backup_title' => 'Other hotels nearby', 'backup_lead' => 'Options if the conference hotel is full or you are looking for a different price. Book directly with the hotel, as rates and availability change.',
        'exchange_title' => 'Currency exchange', 'exchange_lead' => 'Call first to check opening hours and rates, and bring your passport. Use a money changer licensed by Bank Indonesia.',
        'distance' => 'About :km km from the venue', 'distance_note' => 'Distances are measured in a straight line. Use Directions for the actual distance and travel time.',
    ],
    'link' => 'Visit website',
    'archive' => [
        'publications' => 'Publications', 'speakers' => ['Keynote' => 'Keynote speakers', 'Invited' => 'Invited speakers', 'Panel' => 'Panel speakers', '' => 'Speakers'], 'photos' => 'Photos', 'see' => 'View this edition', 'back' => 'All editions',
        'about' => [
            '2024' => 'Held in a hybrid format together with the annual meeting of agriculture deans of BKS-PTN Western Region. The field trip visited Sirukam Dairy Farm, BSIP West Sumatra and Lake Singkarak.',
            '2022' => 'Held fully online over two days and free of charge for participants, in collaboration with LPPM Universitas Andalas.',
            '2018' => 'The first edition: two days of paper and poster presentations, followed by a one-day visit to Solok Rajo Coffee and the agricultural technology transfer centre of Universitas Andalas.',
        ],
    ],
    'gallery' => ['open' => 'Enlarge photo', 'close' => 'Close', 'prev' => 'Previous photo', 'next' => 'Next photo', 'edition' => 'About this edition'],
    'sponsorship' => [
        'facts' => [['±300', 'expected participants'], ['12', 'speakers from Indonesia and abroad'], ['2 days', 'hybrid, 3–4 August 2027'], ['4th', 'edition since 2018']],
        'packages' => 'Sponsorship packages', 'choose' => 'Choose :name', 'steps_title' => 'After you send the form',
        'steps' => ['Your request reaches the Secretariat.', 'The committee contacts you to discuss the benefits and the value of your support.', 'Once agreed, your logo is displayed on this website.'],
        'form_lead' => 'Tell us what you have in mind and the committee will reply by email.',
    ],
    'contact' => [
        'write' => 'Write an email', 'topics' => [
            ['how_to_reg', 'Registration and account', 'Verification code, personal details, participant category', 'Registration and account'],
            ['description', 'Abstracts', 'Submission, revision and selection results', 'Abstract'],
            ['payments', 'Payment', 'Invoice, proof of payment, extension, refund', 'Payment'],
            ['co_present', 'Presentations', 'Schedule, slides, posters and Zoom', 'Presentation'],
            ['menu_book', 'Publication', 'Full papers and the review process', 'Publication'],
            ['flight', 'Visa and travel', 'LoA and supporting letters', 'Visa and travel'],
        ],
        'wa_message' => 'Hello ASIC 2027 committee, I have a question.',
        'tip' => 'Include your full name and your invoice number or LoA ID so we can help you faster.',
        'people' => 'Contact persons', 'office' => 'Secretariat', 'office_lines' => ['Faculty of Agriculture, Universitas Andalas', 'Limau Manis Campus, Padang 25163', 'West Sumatra, Indonesia'], 'groups' => 'Participant groups',
    ],
    'legal' => ['toc' => 'In this document', 'version' => 'Version :version', 'effective' => 'Effective from :date', 'print' => 'Print'],
];
