<?php

return [
    'ai' => [
        'service_url' => env('AI_SERVICE_URL', 'http://localhost:8001'),
    ],
    'similarity' => [
        // University policy: above 40% is blocked (red), 20–40% warning (yellow),
        // 10–20% notice (green, can upload anyway), below 10% saves silently.
        // These apply to TEXT-OVERLAP (deep-compare of two stored PDFs).
        'block_threshold' => 0.40,
        'warning_threshold' => 0.20,
        'notice_threshold' => 0.10,

        // Semantic fallback (cosine similarity of embeddings, vs thesis_vectors)
        // so an upload is still checked by CONTENT against theses that have no
        // PDF stored on this machine. An identical re-upload scores ~0.95+;
        // unrelated topics stay low. The title is never compared.
        'embedding' => [
            'block' => 0.86,    // ≥ → near-certain duplicate content, block.
            'warning' => 0.72,  // ≥ → similar content, warn.
        ],
    ],
    'upload' => [
        'max_file_size' => null,
        'allowed_types' => ['pdf'],
        'storage_disk' => env('THESIS_DISK', 'local'),
        'storage_path' => 'theses',
    ],
    'search' => [
        'results_per_page' => 20,
        'max_similar_results' => 15,
    ],
];
