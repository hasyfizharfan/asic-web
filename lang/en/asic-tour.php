<?php

/** Interactive portal guide. Each step: [data-tour target, title, text]. "menu:{route}" = sidebar item. */
return [
    'ui' => [
        'button' => 'Guide to this page', 'step' => ':n of :total', 'prev' => 'Previous', 'next' => 'Next', 'done' => 'Done', 'skip' => 'Skip',
        'close' => 'Close the guide', 'again' => 'You can reopen the guide with the ? button at the top right.',
    ],

    'overview' => [
        'participant' => [
            ['next', 'Start here', 'This box always shows the one thing you need to do now. Press the yellow button to go straight there.'],
            ['stages', 'Your progress', 'The box outlined in green is in progress, a tick means done, and a lock means it is not open yet.'],
            ['menu:portal.participant.abstract', 'My abstract', 'Submit your abstract, see the result and upload a revision. You can submit up to three abstracts.'],
            ['menu:portal.participant.payment.checkout', 'Payment', 'See the total and the due date, then upload your proof of payment here.'],
            ['menu:portal.participant.attendance', 'Attendance QR', 'For use at the event: show your personal QR code when you arrive, and scan the QR code in every session.'],
            ['menu:portal.participant.documents', 'Documents', 'Your LoA, invoice, receipt and certificate are kept here.'],
            ['help', 'Ask the committee', 'Press a contact to open WhatsApp with a message already filled in.'],
        ],
        'secretariat' => [
            ['menu:portal.secretariat.participants', 'All participants', 'One table with the attendance, slides and certificate of every participant. You can search and export it.'],
            ['menu:portal.secretariat.abstracts.index', 'Abstracts', 'The title and status of every abstract received. The Abstract Team does the review.'],
            ['menu:portal.secretariat.reregistration', 'On-site registration', 'Scan the personal QR code of onsite participants when they arrive. Use test mode to practise without recording anything.'],
            ['menu:portal.secretariat.attendance', 'Attendance & presentations', 'Create a session, then show its QR code on the projector or on Zoom so participants can check in.'],
            ['menu:portal.secretariat.presentations', 'Presentation slides', 'Slides sent by presenters. Download them one by one or all at once.'],
            ['menu:portal.secretariat.recap', 'Summary', 'Participant and payment figures for your reports.'],
            ['menu:portal.secretariat.announcements', 'Announcements', 'Send announcements to participants and set the WhatsApp group link.'],
            ['menu:portal.secretariat.content', 'Website content', 'Edit the important dates, answers, accommodation and other website content. The abstract extension is also announced from here.'],
        ],
        'treasurer' => [
            ['menu:portal.treasurer.participants', 'All participants', 'Who has paid, who has not, and when payment is due.'],
            ['menu:portal.treasurer.payments.index', 'Payment queue', 'Open each proof of payment, match it with the bank statement, then approve it or reject it with a reason.'],
            ['menu:portal.treasurer.receipts.preview', 'Receipts', 'A receipt is issued once a payment is approved. View it here.'],
            ['menu:portal.treasurer.refunds', 'Refunds', 'The refund rules. The money itself is returned outside this website.'],
            ['menu:portal.treasurer.tariffs', 'Conference fees', 'Set the registration fees and add-ons such as the field trip for each period.'],
        ],
        'reviewer' => [
            ['menu:portal.reviewer.queue', 'Abstract queue', 'Abstracts waiting for a decision. Open one, read the file, then accept it, ask for a revision or reject it.'],
            ['menu:portal.reviewer.all', 'All abstracts', 'The status of every abstract, including those already decided. Author names are hidden.'],
            ['menu:portal.reviewer.profile', 'Profile', 'Change your password here.'],
        ],
        'admin' => [
            ['menu:portal.admin.participants', 'All participants', 'Everyone who registered, from abstract to certificate, in one table.'],
            ['menu:portal.admin.users', 'Users & roles', 'Create committee accounts, assign their roles and replace forgotten passwords.'],
            ['menu:portal.admin.permissions', 'Permissions', 'Decide what each role can open.'],
            ['menu:portal.admin.signatures', 'Digital signatures', 'Upload the signatures and stamp used on letters and certificates.'],
            ['menu:portal.admin.certificate', 'Document design', 'Upload the certificate template, then position the name, signatures and stamp.'],
            ['menu:portal.admin.templates', 'Document templates', 'Manage document templates and the files participants download.'],
            ['menu:portal.admin.content', 'Website content', 'Edit the important dates, answers, accommodation and other website content.'],
            ['menu:portal.admin.settings', 'Settings', 'Set the event, registration periods and payment details.'],
            ['menu:portal.admin.archive', 'Conference archive', 'Store and reopen the data of past conferences.'],
        ],
    ],

    'closing' => [
        ['bell', 'Notifications', 'News appears under this bell. The number shows how many you have not read.'],
        ['tour', 'Open it again any time', 'Press this button to reopen the guide. On other pages it explains that page.'],
    ],

    'pages' => [
        'portal.participant.registration' => [
            ['reg-summary', 'Your registration', 'A summary of your choices. Saved choices cannot be changed here, so contact the committee if something is wrong.'],
            ['reg-type', 'Choose how you take part', 'Oral and Poster are for those presenting a paper, Non-presenter for those attending only. Posters are onsite only.'],
            ['reg-options', 'Category and attendance', 'The fee depends on your category, onsite or online attendance, and the publication you choose.'],
            ['reg-submit', 'Check and submit', 'The estimated fee is shown here. Make sure your choices are right before you submit.'],
            ['paper-add', 'Have another abstract?', 'Submit up to three. The second and third accepted abstracts get 50% off the registration fee.'],
        ],
        'portal.participant.abstract' => [
            ['papers', 'Choose an abstract', 'Each abstract has its own status and number. Press one to see its details.'],
            ['abs-form', 'Fill in and upload', 'Use the committee template, write in English, then upload the Word file.'],
            ['abs-status', 'Abstract status', 'The result and the notes from the Abstract Team appear here. If a revision is requested, upload the new version before the deadline.'],
            ['paper-add', 'Submit another abstract', 'Up to three. The second and third accepted abstracts get 50% off the registration fee.'],
        ],
        'portal.participant.payment.checkout' => [
            ['papers', 'Choose an invoice', 'Each accepted abstract has its own invoice. Press one to open it.'],
            ['pay-first', 'Pay the main invoice first', 'A discounted invoice can be paid only after the main invoice has been paid.'],
            ['pay-total', 'Amount and due date', 'Pay this amount before the due date. The breakdown is in the same panel.'],
            ['pay-online', 'Pay now', 'Choose QRIS, a virtual account, or a card on the next page. The invoice is settled right away, with no proof to upload.'],
            ['pay-manual', 'Or transfer it yourself', 'Open this part to send money to the committee account and upload the proof.'],
            ['pay-method', 'How to pay', 'Choose one of the methods. Use the copy icon next to the account number to avoid typing mistakes.'],
            ['pay-proof', 'Upload your proof', 'After paying, upload a photo or PDF of the proof. The treasurer checks it, then your receipt is issued.'],
        ],
        'portal.participant.full-paper' => [
            ['papers', 'Choose an abstract', 'Each accepted abstract has its own slides.'],
            ['ppt', 'Upload your slides', 'Send a PPT or PPTX file before the deadline. You can still replace it by uploading again.'],
            ['paper-link', 'Full paper', 'Papers for the proceedings or a journal are sent through this link, not with your slides.'],
        ],
        'portal.participant.attendance' => [
            ['qr-own', 'Your personal QR code', 'Show this code to the committee when you arrive. One code covers all your abstracts.'],
            ['qr-scan', 'Check in to every session', 'Open the camera here, then point it at the QR code shown on the screen or on Zoom.'],
        ],
        'portal.participant.certificate' => [
            ['papers', 'Choose an abstract', 'Each abstract you present has its own certificate.'],
            ['cert', 'Certificate requirements', 'You can download the certificate once every item on this list is ticked.'],
        ],
        'portal.participant.documents' => [
            ['docs', 'Your documents', 'View them on screen or download them. New documents appear here as soon as they are issued.'],
        ],
    ],
];
