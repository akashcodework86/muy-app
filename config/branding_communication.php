<?php

/**
 * Branding, Communication & Knowledge Management entries (MIS 10.2–10.5).
 */
return [
    'submitter_user_ids' => array_values(array_filter(array_map(
        static fn (string $id): int => (int) trim($id),
        explode(',', (string) env('BRANDING_COMMUNICATION_SUBMITTER_IDS', ''))
    ))),

    'submitter_names' => [
        'Sanjna Mishra',
        'Aadil Ishrat',
    ],

    'story_types' => [
        'case_study' => 'Case study',
        'testimonial' => 'Testimonial',
    ],

    'distribution_modes' => [
        'email' => 'Email',
        'whatsapp' => 'WhatsApp',
        'pdf' => 'PDF',
        'other' => 'Other',
    ],

    'media_types' => [
        'iec_material' => 'IEC Material',
        'iec_promotion' => 'IEC Promotion',
    ],

    'media_campaign_max_attachments' => 5,

    'case_study_max_attachments' => 10,

    'buyer_seller_meet_max_photos' => 10,
    'buyer_seller_meet_max_attendance_files' => 5,
];
