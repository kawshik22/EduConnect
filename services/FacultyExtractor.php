
<?php

require_once __DIR__ . '/WebsiteExtractor.php';

class FacultyExtractor
{
    private WebsiteExtractor $extractor;

    public function __construct()
    {
        $this->extractor = new WebsiteExtractor();
    }

    public function extract(string $websiteUrl): array
    {
        $host = $this->normalizeHost($websiteUrl);

        // Institution-specific extraction adapter.
        if ($host === 'aiub.edu') {
            return $this->extractAIUB();
        }

        return [
            'success' => false,
            'website_url' => $websiteUrl,
            'faculty_count' => 0,
            'faculty' => [],
            'warnings' => [
                'Faculty extraction adapter is not yet available.'
            ]
        ];
    }

    private function extractAIUB(): array
    {
        $websiteUrl = 'https://www.aiub.edu';

        $sourceUrl =
            $websiteUrl .
            '/Files/Uploads/public-employee-profiles/' .
            'employeeProfiles.json?v=1.0.11';

        $response = $this->extractor->fetchWebsite(
            $sourceUrl,
            true
        );

        if (
            $this->normalizeHost($response['url']) !==
            $this->normalizeHost($websiteUrl)
        ) {
            throw new RuntimeException(
                'Unexpected faculty data source.'
            );
        }

        $data = json_decode(
            $response['html'],
            true,
            512,
            JSON_THROW_ON_ERROR
        );

        $records = $data['EmployeeProfileLightList']
            ?? null;

        if (!is_array($records)) {
            throw new RuntimeException(
                'Invalid faculty dataset.'
            );
        }

        $faculty = [];

        $statistics = [
            'total_records' => count($records),
            'visibility_excluded' => 0,
            'non_academic_excluded' => 0,
            'invalid_records' => 0,
            'duplicate_records' => 0
        ];

        foreach ($records as $record) {

            if (
                !is_array($record) ||
                ($record['IsShowProfileDetails'] ?? false)
                    !== true
            ) {
                $statistics['visibility_excluded']++;
                continue;
            }

            $personal = $record['CvPersonal'] ?? [];
            $other = $record['PersonalOtherInfo'] ?? [];

            if (!is_array($personal)) {
                $statistics['invalid_records']++;
                continue;
            }

            if (!is_array($other)) {
                $other = [];
            }

            $name = $this->cleanText(
                $personal['Name'] ?? ''
            );

            $designation = $this->cleanText(
                $record['Designation'] ?? ''
            );

            $position = $this->cleanText(
                $record['Position'] ?? ''
            );

            $facultyName = $this->cleanText(
                $record['Faculty'] ?? ''
            );

            $department = $this->cleanText(
                $record['HrDepartment'] ?? ''
            );

            if ($name === '') {
                $statistics['invalid_records']++;
                continue;
            }

            // Prefer explicit academic designations.
            if ($this->isAcademicRole($designation)) {

                $academicRole = $designation;

            } elseif ($this->isAcademicRole($position)) {

                $academicRole = $position;

            } else {

                $statistics['non_academic_excluded']++;
                continue;
            }

            // Faculty affiliation is required in this adapter.
            if ($facultyName === '') {
                $statistics['non_academic_excluded']++;
                continue;
            }

            $photo = $this->normalizePhotoUrl(
                $other['SecondProfilePhoto'] ?? '',
                $websiteUrl
            );

            $email = $this->cleanText(
                $personal['Email'] ?? ''
            );

            $profileUrl = '';

            // Follow the public profile URL pattern
            // used by the institution's directory.
            if (
                filter_var($email, FILTER_VALIDATE_EMAIL) &&
                preg_match('/@aiub\.edu$/i', $email)
            ) {

                $username = explode('@', $email, 2)[0];

                $profileUrl =
                    $websiteUrl .
                    '/faculty-list/faculty-profile?q=' .
                    rawurlencode($username) .
                    '#' . rawurlencode($email);
            }

            // Stable identity for duplicate prevention.
            $identity = $profileUrl !== ''
                ? mb_strtolower($profileUrl, 'UTF-8')
                : mb_strtolower(
                    $name . '|' .
                    $department . '|' .
                    $facultyName . '|' .
                    $academicRole,
                    'UTF-8'
                );

            $key = hash('sha256', $identity);

            if (isset($faculty[$key])) {
                $statistics['duplicate_records']++;
                continue;
            }

            $faculty[$key] = [
                'source_key' => $key,
                'name' => mb_substr($name, 0, 250),
                'designation' => mb_substr(
                    $academicRole, 0, 100
                ),
                'faculty' => mb_substr(
                    $facultyName, 0, 250
                ),
                'department' => mb_substr(
                    $department, 0, 250
                ),
                'image_url' => $photo,
                'profile_url' => $profileUrl,
                'source_url' => $response['url']
            ];
        }

        return [
            'success' => true,
            'website_url' => $websiteUrl,
            'extraction_method' => 'public_json_adapter',
            'faculty_count' => count($faculty),
            'statistics' => $statistics,
            'faculty' => array_values($faculty),
            'warnings' => empty($faculty)
                ? ['No eligible faculty records found.']
                : []
        ];
    }

    private function isAcademicRole(string $role): bool
    {
        return (bool) preg_match(
            '/\b(professor|lecturer|instructor|teaching associate|teaching assistant)\b/iu',
            $role
        );
    }

    private function cleanText(mixed $value): string
    {
        if (!is_string($value)) {
            return '';
        }

        $value = strip_tags(
            html_entity_decode(
                $value,
                ENT_QUOTES | ENT_HTML5,
                'UTF-8'
            )
        );

        return trim(
            preg_replace('/\s+/u', ' ', $value)
            ?? ''
        );
    }

    private function normalizeHost(string $url): string
    {
        return preg_replace(
            '/^www\./',
            '',
            strtolower(
                parse_url($url, PHP_URL_HOST) ?? ''
            )
        ) ?? '';
    }

    private function normalizePhotoUrl(
        mixed $value,
        string $baseUrl
    ): string {

        if (!is_string($value)) {
            return '';
        }

        $url = trim($value);

        if ($url === '') {
            return '';
        }

        if (str_starts_with($url, '//')) {

            $url = 'https:' . $url;

        } elseif (str_starts_with($url, '/')) {

            $url = rtrim($baseUrl, '/') . $url;

        } elseif (
            !preg_match('/^[a-z][a-z0-9+.-]*:/i', $url)
        ) {

            $url = rtrim($baseUrl, '/') . '/' . $url;
        }

        $parts = parse_url($url);

        if (
            !filter_var($url, FILTER_VALIDATE_URL) ||
            ($parts['scheme'] ?? '') !== 'https' ||
            isset($parts['user']) ||
            isset($parts['pass']) ||
            isset($parts['port']) ||
            $this->normalizeHost($url) !==
                $this->normalizeHost($baseUrl)
        ) {
            return '';
        }

        return $url;
    }
}
