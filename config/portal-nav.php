<?php

return [
    'participant' => [
        ['label' => 'asic-nav.dashboard', 'route' => 'portal.participant.dashboard', 'icon' => 'space_dashboard', 'permission' => 'access_participant_portal'],
        ['label' => 'asic-participant.reg_form_title', 'route' => 'portal.participant.registration', 'icon' => 'how_to_reg', 'group' => 'register', 'permission' => 'pay_registration'],
        ['label' => 'asic-nav.my_abstract', 'route' => 'portal.participant.abstract', 'icon' => 'description', 'group' => 'register', 'permission' => 'submit_abstract'],
        ['label' => 'asic-nav.payment', 'route' => 'portal.participant.payment.checkout', 'icon' => 'payments', 'group' => 'register', 'permission' => 'pay_registration'],
        ['label' => 'asic-nav.full_paper', 'route' => 'portal.participant.full-paper', 'icon' => 'upload_file', 'group' => 'event', 'permission' => 'upload_participant_files'],
        ['label' => 'asic-nav.attendance_qr', 'route' => 'portal.participant.attendance', 'icon' => 'qr_code_2', 'group' => 'event', 'permission' => 'scan_attendance_qr'],
        ['label' => 'asic-nav.certificate', 'route' => 'portal.participant.certificate', 'icon' => 'workspace_premium', 'group' => 'event', 'permission' => 'access_participant_portal'],
        ['label' => 'asic-nav.documents', 'route' => 'portal.participant.documents', 'icon' => 'folder', 'group' => 'account', 'permission' => 'manage_participant_files'],
        ['label' => 'asic-participant.refund_title', 'route' => 'portal.participant.refund', 'icon' => 'currency_exchange', 'group' => 'account', 'permission' => 'access_participant_portal'],
        ['label' => 'asic-nav.notifications', 'route' => 'portal.participant.notifications', 'icon' => 'notifications', 'group' => 'account', 'permission' => 'access_participant_portal'],
        ['label' => 'asic-nav.profile', 'route' => 'portal.participant.profile', 'icon' => 'account_circle', 'group' => 'account', 'permission' => 'access_participant_portal'],
    ],
    'secretariat' => [
        ['label' => 'asic-nav.dashboard', 'route' => 'portal.secretariat.dashboard', 'icon' => 'space_dashboard', 'permission' => 'access_secretariat_portal'],
        ['label' => 'asic-nav.abstracts', 'route' => 'portal.secretariat.abstracts.index', 'icon' => 'description', 'group' => 'participants', 'permission' => 'view_abstracts'],
        ['label' => 'asic-nav.reregistration', 'route' => 'portal.secretariat.reregistration', 'icon' => 'qr_code_scanner', 'group' => 'participants', 'permission' => 'manage_registrations'],
        ['label' => 'asic-nav.attendance_presentation', 'route' => 'portal.secretariat.attendance', 'icon' => 'how_to_reg', 'group' => 'participants', 'permission' => 'scan_attendance_qr'],
        ['label' => 'asic-nav.recap', 'route' => 'portal.secretariat.recap', 'icon' => 'bar_chart', 'group' => 'participants', 'permission' => 'manage_registrations'],
        ['label' => 'asic-nav.announcements', 'route' => 'portal.secretariat.announcements', 'icon' => 'campaign', 'group' => 'website', 'permission' => 'manage_website_content'],
        ['label' => 'asic-nav.website_content', 'route' => 'portal.secretariat.content', 'icon' => 'public', 'group' => 'website', 'permission' => 'manage_website_content'],
    ],
    'treasurer' => [
        ['label' => 'asic-nav.tariffs', 'route' => 'portal.treasurer.tariffs', 'icon' => 'price_change', 'group' => 'fees', 'permission' => 'manage_tariffs'],
        ['label' => 'asic-nav.payment_queue', 'route' => 'portal.treasurer.payments.index', 'icon' => 'receipt_long', 'group' => 'fees', 'permission' => 'verify_payment'],
        ['label' => 'asic-nav.refund_requests', 'route' => 'portal.treasurer.refunds', 'icon' => 'currency_exchange', 'group' => 'fees', 'permission' => 'verify_payment'],
    ],
    'reviewer' => [
        ['label' => 'asic-nav.dashboard', 'route' => 'portal.reviewer.dashboard', 'icon' => 'space_dashboard', 'permission' => 'access_reviewer_portal'],
        ['label' => 'asic-reviewer.queue_title', 'route' => 'portal.reviewer.queue', 'icon' => 'rate_review', 'group' => 'review', 'permission' => 'review_abstracts'],
        ['label' => 'asic-reviewer.profile_title', 'route' => 'portal.reviewer.profile', 'icon' => 'account_circle', 'group' => 'account', 'permission' => 'review_abstracts'],
    ],
    'admin' => [
        ['label' => 'asic-nav.dashboard', 'route' => 'portal.admin.dashboard', 'icon' => 'dashboard', 'permission' => 'access_admin_portal'],
        ['label' => 'asic-nav.users_roles', 'route' => 'portal.admin.users', 'icon' => 'group', 'group' => 'access', 'permission' => 'manage_users'],
        ['label' => 'asic-nav.permissions', 'route' => 'portal.admin.permissions', 'icon' => 'verified_user', 'group' => 'access', 'permission' => 'manage_users'],
        ['label' => 'Tanda tangan digital', 'route' => 'portal.admin.signatures', 'icon' => 'draw', 'group' => 'documents', 'permission' => 'manage_digital_signatures'],
        ['label' => 'asic-nav.document_templates', 'route' => 'portal.admin.templates', 'icon' => 'description', 'group' => 'documents', 'permission' => 'manage_document_templates'],
        ['label' => 'asic-nav.public_content', 'route' => 'portal.admin.content', 'icon' => 'public', 'group' => 'website', 'permission' => 'manage_website_content'],
        ['label' => 'asic-nav.website_settings', 'route' => 'portal.admin.settings', 'icon' => 'settings', 'group' => 'website', 'permission' => 'manage_website_content'],
        ['label' => 'asic-nav.archive', 'route' => 'portal.admin.archive', 'icon' => 'inventory_2', 'group' => 'website', 'permission' => 'manage_users'],
    ],
];
