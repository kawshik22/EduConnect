
<?php

require_once __DIR__ . '/services/NoticeExtractor.php';

// Local command-line testing only.
if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit('Command-line access only.');
}

try {

    $url = $argv[1] ?? 'https://www.aiub.edu';

    $extractor = new NoticeExtractor();

    $result = $extractor->extract($url);

    echo json_encode(
        $result,
        JSON_PRETTY_PRINT |
            JSON_UNESCAPED_UNICODE |
            JSON_UNESCAPED_SLASHES |
            JSON_THROW_ON_ERROR
    );
} catch (Throwable $e) {

    echo json_encode([
        'success' => false,
        'message' => $e->getMessage()
    ], JSON_PRETTY_PRINT |
        JSON_UNESCAPED_UNICODE);
}
