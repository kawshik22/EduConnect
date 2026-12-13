
<?php

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit('Command-line access only.');
}

require_once __DIR__ . '/services/WebsiteExtractor.php';

try {

    $url = 'https://www.aiub.edu/Files/Uploads/public-employee-profiles/employeeProfiles.json?v=1.0.11';

    $extractor = new WebsiteExtractor();

    // Use existing secure fetcher in JSON mode.
    $response = $extractor->fetchWebsite($url, true);

    $data = json_decode(
        $response['html'],
        true,
        512,
        JSON_THROW_ON_ERROR
    );

    $records = $data['EmployeeProfileLightList'] ?? null;

    if (!is_array($records)) {
        throw new RuntimeException(
            'Faculty dataset structure not found.'
        );
    }

    $eligible = 0;
    $excluded = 0;
    $sampleFields = [];

    foreach ($records as $record) {

        if (
            !is_array($record) ||
            ($record['IsShowProfileDetails'] ?? false) !== true
        ) {
            $excluded++;
            continue;
        }

        $eligible++;

        // Inspect field structure, not personal values.
        if (count($sampleFields) < 3) {

            $fields = [];

            foreach ($record as $key => $value) {

                $fields[$key] = is_array($value)
                    ? array_keys($value)
                    : gettype($value);
            }

            $sampleFields[] = $fields;
        }
    }

    echo json_encode([
        'success' => true,
        'source_url' => $response['url'],
        'total_records' => count($records),
        'profile_details_enabled' => $eligible,
        'excluded_records' => $excluded,
        'sample_fields' => $sampleFields
    ],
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

