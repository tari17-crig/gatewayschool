<?php

/**
 * Ernest Gateway Education Services - Public Content API
 * 
 * Delivers dynamic website information as JSON for frontend integration.
 */

header('Content-Type: application/json; charset=utf-8');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, OPTIONS');
header('Cache-Control: no-cache, must-revalidate, max-age=0');

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'OPTIONS') {
    http_response_code(200);
    exit();
}

require_once dirname(__DIR__) . '/admin/models/SiteContent.php';

try {
    $contentModel = new SiteContent();
    $section = isset($_GET['section']) ? trim($_GET['section']) : null;

    if ($section !== null && !empty($section)) {
        $sectionData = $contentModel->get($section);
        if ($sectionData === null) {
            http_response_code(404);
            echo json_encode([
                'success' => false,
                'error'   => "Section '{$section}' not found."
            ]);
            exit();
        }
        echo json_encode([
            'success' => true,
            'section' => $section,
            'data'    => $sectionData
        ], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
        exit();
    }

    $allData = $contentModel->getPublicData();
    echo json_encode([
        'success' => true,
        'data'    => $allData
    ], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);

} catch (Throwable $e) {
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'error'   => 'Unable to load site content.',
        'details' => $e->getMessage()
    ]);
}
