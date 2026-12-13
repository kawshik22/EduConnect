
<?php

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit('Command-line access only.');
}

require_once __DIR__ . '/services/FacultyExtractor.php';

try {

    $url = $argv[1] ?? 'https://www.aiub.edu';

    $extractor = new FacultyExtractor();

    $result = $extractor->extract($url);

    $faculty = $result['faculty'] ?? [];

    // Inspect a limited number of professional profiles.
    $samples = [];

    foreach (array_slice($faculty, 0, 5) as $member) {

        $samples[] = [
            'name' => $member['name'],
            'designation' => $member['designation'],
            'faculty' => $member['faculty'],
            'department' => $member['department'],
            'photo_available' =>
                $member['image_url'] !== '',
            'profile_link_available' =>
                $member['profile_url'] !== ''
        ];
    }

    unset($result['faculty']);

    $result['sample_faculty'] = $samples;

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
    ], JSON_PRETTY_PRINT);
}
