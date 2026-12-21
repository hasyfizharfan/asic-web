<?php

/** Document design studio (Admin): certificate, and signature placement on official letters. */
return [
    'title' => 'Document design', 'back' => 'Back', 'documents' => 'Choose a document', 'tools' => 'Design options', 'settings' => 'Settings for the selected part',
    'docs' => ['certificate' => 'Certificate', 'LOA' => 'LoA', 'Penolakan' => 'Rejection letter', 'Invoice' => 'Invoice', 'Receipt' => 'Receipt'],
    'undo' => 'Undo', 'redo' => 'Redo', 'how' => 'How it works', 'start' => 'Start', 'preview' => 'See result', 'save' => 'Save', 'saving' => 'Saving…', 'is_saved' => 'Saved',
    'saved' => 'Design saved. The next documents will use it.', 'save_failed' => 'The design was not saved. Please try again.', 'zoom_in' => 'Zoom in', 'zoom_out' => 'Zoom out', 'zoom_fit' => 'Fit to screen',
    'certificate' => [
        'steps' => [
            ['upload_file', 'Upload the template', 'A finished certificate with only the name and signatures left blank. PDF, PNG or JPG.'],
            ['open_with', 'Place the participant name', 'Click the name and drag it into place. Pull the dot at the corner to resize.'],
            ['draw', 'Pick signatures and stamps', 'Click any signer in the panel, more than one is fine, then drag them into place.'],
            ['save', 'Press Save', 'Certificates issued after that use this layout. Made a mistake? Press Undo.'],
        ],
        'template' => 'Template', 'upload_template' => 'Upload a template', 'change_template' => 'Change the template', 'template_help' => 'PDF, PNG or JPG. One page.',
        'builtin_note' => 'No template yet. The built-in design is used for now.', 'use_builtin' => 'Use the built-in design', 'template_ready' => 'Template added. Drag the name into place.',
        'uploading' => 'Adding the template…', 'upload_failed' => 'The template could not be read. Try saving it again as PDF or PNG.', 'wrong_type' => 'Please save the template as PDF, PNG or JPG first.', 'bad_ratio' => 'The template is too long or too wide for a certificate.', 'drop' => 'Drop the template here',
        'fields_title' => 'Participant details', 'fields_help' => 'Filled in automatically for each participant. Tick what you need.',
        'fields' => ['name' => 'Participant name', 'role' => 'Role', 'paper_title' => 'Abstract title', 'number' => 'Certificate number', 'issued_date' => 'Issue date'], 'name_required' => 'The certificate must show the participant name.',
        'signers_title' => 'Signatures and stamps', 'signers_help' => 'Click to place it on the certificate. You can use more than one.', 'signature' => 'Signature', 'stamp' => 'Stamp', 'no_stamp' => 'No stamp', 'no_signers' => 'No signatures yet.', 'add_signer' => 'Add another signer',
        'pick_hint' => 'Click a name, signature or stamp to adjust it.', 'font' => 'Font', 'size' => 'Font size', 'smaller' => 'Smaller', 'bigger' => 'Bigger', 'bold' => 'Bold', 'italic' => 'Italic', 'align' => 'Text alignment', 'color' => 'Colour', 'center' => 'Centre', 'stack' => 'Swap front/back', 'remove' => 'Remove', 'drag_corner' => 'Drag to resize',
        'paper' => 'Certificate sheet', 'sample' => 'Sample for', 'samples' => ['presenter' => 'Presenter', 'listener' => 'Non-presenter'], 'preview_title' => 'Sample certificate',
    ],
    'letters' => [
        'lead' => 'Drag the signature and stamp right on the letter. The wording follows the committee template.',
        'steps' => [
            ['description', 'Pick the document', 'LoA, rejection letter, invoice or receipt at the top.'],
            ['open_with', 'Click, then drag', 'Move the signature or stamp to the right spot.'],
            ['photo_size_select_large', 'Set the size', 'Pull the dot at the corner, or use the plus and minus buttons.'],
            ['save', 'Press Save', 'Use "Apply to all documents" so you do not have to repeat it.'],
        ],
        'signature' => 'Signature', 'stamp' => 'Stamp', 'shown' => 'Click to select', 'hidden' => 'Hidden', 'show' => 'Show', 'hide' => 'Hide', 'smaller' => 'Smaller', 'bigger' => 'Bigger',
        'place' => 'Position of the signature block', 'sides' => ['left' => 'Left', 'center' => 'Centre', 'right' => 'Right'], 'gap' => 'Space for the signature',
        'stamp_front' => 'Put the stamp in front', 'signature_front' => 'Put the signature in front', 'copy_all' => 'Apply to all documents', 'copied' => 'This arrangement now applies to all documents. Remember to save.', 'reset' => 'Restore the original', 'change_images' => 'Change the signature images',
        'paper' => 'Letter sheet', 'loading' => 'Preparing the letter…', 'failed' => 'The letter could not be shown. Please reload this page.', 'show_sign' => 'Go to signature',
    ],
];
