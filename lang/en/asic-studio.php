<?php

/** Document design studio (Admin): certificate, and signature placement on official letters. */
return [
    'title' => 'Document design', 'back' => 'Back', 'documents' => 'Choose a document', 'tools' => 'Design options', 'settings' => 'Settings for the selected part',
    'docs' => ['certificate' => 'Certificate', 'LOA' => 'LoA', 'Penolakan' => 'Rejection letter', 'Invoice' => 'Invoice', 'Receipt' => 'Receipt'],
    'undo' => 'Undo', 'redo' => 'Redo', 'how' => 'How it works', 'start' => 'Start', 'preview' => 'See result', 'save' => 'Save', 'saving' => 'Saving…', 'is_saved' => 'Saved',
    'saved' => 'Design saved. The next documents will use it.', 'save_failed' => 'The design was not saved. Please try again.', 'zoom_in' => 'Zoom in', 'zoom_out' => 'Zoom out', 'zoom_fit' => 'Fit to screen',
    'certificate' => [
        'tabs' => ['designs' => 'Designs', 'text' => 'Text', 'elements' => 'Elements', 'uploads' => 'Upload', 'background' => 'Background', 'layers' => 'Layers'],
        'steps' => [
            ['dashboard_customize', 'Pick a design', 'Start from one of the ready-made designs.'],
            ['open_with', 'Click, then drag', 'Move the name, signature, stamp or anything else. Pull the dot at the corner to resize.'],
            ['edit', 'Double-click a text', 'Change the wording right on the sheet. Text in [brackets] is filled in for each participant.'],
            ['save', 'Press Save', 'Certificates issued after that use your design. Made a mistake? Press Undo.'],
        ],
        'designs' => ['classic' => 'Classic', 'modern' => 'Modern', 'fresh' => 'Fresh', 'elegant' => 'Elegant', 'simple' => 'Simple'],
        'designs_title' => 'Pick a design', 'designs_help' => 'Click to use it. Everything can still be changed.',
        'text_title' => 'Add text', 'add_heading' => 'Big heading', 'add_subheading' => 'Subheading', 'add_body' => 'Plain text', 'sample_text' => ['heading' => 'New heading', 'subheading' => 'New subheading', 'body' => 'Type here'],
        'auto_title' => 'Filled in automatically', 'auto_help' => 'Different for every participant.',
        'tokens' => ['name' => 'Participant name', 'role' => 'Role', 'paper_title' => 'Abstract title', 'number' => 'Certificate number', 'issued_date' => 'Issue date', 'event' => 'Event name', 'conference' => 'Conference name', 'theme' => 'Theme', 'dates' => 'Event dates', 'venue' => 'Venue', 'city' => 'City', 'signer_name' => 'Chair name', 'signer_title' => 'Chair title'],
        'official' => 'Signature and logo', 'sources' => ['signature' => 'Signature', 'stamp' => 'Stamp', 'logo' => 'ASIC logo'], 'not_uploaded' => 'not uploaded yet', 'official_help' => 'Replace these images in the menu', 'official_link' => 'Digital signatures',
        'shapes_title' => 'Shapes', 'shapes' => ['rect' => 'Rectangle', 'circle' => 'Circle', 'line' => 'Line'], 'kinds' => ['text' => 'Text', 'image' => 'Image', 'shape' => 'Shape'],
        'uploads_title' => 'Your own images', 'add_image' => 'Choose an image', 'upload_help' => 'JPG or PNG. You can also drop it on the sheet.', 'uploading' => 'Uploading…', 'upload_failed' => 'The image could not be uploaded.', 'drop' => 'Drop the image here',
        'background' => 'Background', 'background_image' => 'Use a background image', 'background_remove' => 'Remove background image', 'other_color' => 'Another colour', 'frame' => 'Border', 'frames' => ['none' => 'None', 'line' => 'Thin', 'double' => 'Double'], 'frame_color' => 'Border colour', 'inset' => 'Distance from the edge',
        'layers_title' => 'All parts', 'layers_help' => 'The top one is in front. The eye icon hides a part.', 'hide' => 'Hide', 'show' => 'Show',
        'pick_hint' => 'Click any part of the sheet to change it.', 'edit_text' => 'Edit text', 'font' => 'Font', 'size' => 'Font size', 'smaller' => 'Smaller text', 'bigger' => 'Bigger text', 'bold' => 'Bold', 'italic' => 'Italic', 'align' => 'Text alignment', 'color' => 'Colour', 'center' => 'Centre', 'front' => 'Bring forward', 'back' => 'Send backward', 'opacity' => 'Transparency', 'spacing' => 'Letter spacing', 'duplicate' => 'Duplicate', 'delete' => 'Delete', 'drag_corner' => 'Drag to resize',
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
