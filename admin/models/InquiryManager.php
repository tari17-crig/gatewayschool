<?php

/**
 * Ernest Gateway Education Services - Inquiry Manager Model
 * 
 * Manages website submissions:
 * 1. Student Admissions Applications
 * 2. Contact Inquiries & Feedback
 * 3. Newsletter Email Subscriptions
 * 
 * Works seamlessly with Supabase REST API and local JSON backup storage.
 */

class InquiryManager
{
    private string $dataDir;

    public function __construct()
    {
        $this->dataDir = dirname(__DIR__, 2) . '/data';
        if (!is_dir($this->dataDir)) {
            @mkdir($this->dataDir, 0755, true);
        }

        // Include Supabase config if available
        $supaConfig = dirname(__DIR__, 2) . '/supabase_rest_config.php';
        if (file_exists($supaConfig)) {
            require_once $supaConfig;
        }
    }

    /**
     * Retrieves admissions applications from Supabase with local fallback.
     */
    public function getAdmissions(array $filters = []): array
    {
        $items = $this->fetchFromSupabase('admissions', 'submission_date.desc');

        // If Supabase returned empty or error, or we have local additions, merge with local data
        $localFile = $this->dataDir . '/admissions.json';
        $localItems = $this->readJson($localFile);

        $merged = $this->mergeRecords($items, $localItems, 'email', 'submission_date');

        // Apply search filter
        if (!empty($filters['search'])) {
            $query = strtolower(trim($filters['search']));
            $merged = array_filter($merged, function ($item) use ($query) {
                $haystack = strtolower(
                    ($item['firstname'] ?? '') . ' ' .
                    ($item['surname'] ?? '') . ' ' .
                    ($item['parentname'] ?? '') . ' ' .
                    ($item['phone'] ?? '') . ' ' .
                    ($item['email'] ?? '') . ' ' .
                    ($item['classapplied'] ?? '')
                );
                return strpos($haystack, $query) !== false;
            });
        }

        // Filter by class applied
        if (!empty($filters['class'])) {
            $class = strtolower(trim($filters['class']));
            $merged = array_filter($merged, function ($item) use ($class) {
                return strtolower($item['classapplied'] ?? '') === $class;
            });
        }

        // Filter by status
        if (!empty($filters['status'])) {
            $status = strtolower(trim($filters['status']));
            $merged = array_filter($merged, function ($item) use ($status) {
                return strtolower($item['status'] ?? 'pending') === $status;
            });
        }

        return array_values($merged);
    }

    /**
     * Retrieves contact inquiries from Supabase with local fallback.
     */
    public function getContacts(array $filters = []): array
    {
        $items = $this->fetchFromSupabase('contacts', 'submission_date.desc');

        $localFile = $this->dataDir . '/contacts.json';
        $localItems = $this->readJson($localFile);

        $merged = $this->mergeRecords($items, $localItems, 'email', 'submission_date');

        if (!empty($filters['search'])) {
            $query = strtolower(trim($filters['search']));
            $merged = array_filter($merged, function ($item) use ($query) {
                $haystack = strtolower(
                    ($item['name'] ?? '') . ' ' .
                    ($item['email'] ?? '') . ' ' .
                    ($item['phone'] ?? '') . ' ' .
                    ($item['subject'] ?? '') . ' ' .
                    ($item['message'] ?? '')
                );
                return strpos($haystack, $query) !== false;
            });
        }

        if (!empty($filters['status'])) {
            $status = strtolower(trim($filters['status']));
            $merged = array_filter($merged, function ($item) use ($status) {
                return strtolower($item['status'] ?? 'unread') === $status;
            });
        }

        return array_values($merged);
    }

    /**
     * Retrieves newsletter subscribers from Supabase with local fallback.
     */
    public function getSubscribers(array $filters = []): array
    {
        $items = $this->fetchFromSupabase('newsletter_subscribers', 'subscribed_at.desc');

        $localFile = $this->dataDir . '/newsletter_subscribers.json';
        $localItems = $this->readJson($localFile);

        $merged = $this->mergeRecords($items, $localItems, 'email', 'subscribed_at');

        if (!empty($filters['search'])) {
            $query = strtolower(trim($filters['search']));
            $merged = array_filter($merged, function ($item) use ($query) {
                return strpos(strtolower($item['email'] ?? ''), $query) !== false;
            });
        }

        return array_values($merged);
    }

    /**
     * Saves a new admission locally (and attempts Supabase).
     */
    public function recordAdmission(array $data): array
    {
        $localFile = $this->dataDir . '/admissions.json';
        $list = $this->readJson($localFile);

        if (empty($data['id'])) {
            $data['id'] = time() . rand(100, 999);
        }
        if (empty($data['status'])) {
            $data['status'] = 'pending';
        }
        if (empty($data['submission_date'])) {
            $data['submission_date'] = date('c');
        }

        array_unshift($list, $data);
        $this->writeJson($localFile, $list);

        // Also push to Supabase if defined
        $supaResult = null;
        if (function_exists('supabase_insert')) {
            $supaPayload = $data;
            unset($supaPayload['status'], $supaPayload['id']);
            $supaResult = supabase_insert('admissions', $supaPayload);
        }

        return [
            'success' => true,
            'local'   => true,
            'supabase'=> $supaResult['success'] ?? false
        ];
    }

    /**
     * Saves a new contact locally (and attempts Supabase).
     */
    public function recordContact(array $data): array
    {
        $localFile = $this->dataDir . '/contacts.json';
        $list = $this->readJson($localFile);

        if (empty($data['id'])) {
            $data['id'] = time() . rand(100, 999);
        }
        if (empty($data['status'])) {
            $data['status'] = 'unread';
        }
        if (empty($data['submission_date'])) {
            $data['submission_date'] = date('c');
        }

        array_unshift($list, $data);
        $this->writeJson($localFile, $list);

        $supaResult = null;
        if (function_exists('supabase_insert')) {
            $supaPayload = $data;
            unset($supaPayload['status'], $supaPayload['id']);
            $supaResult = supabase_insert('contacts', $supaPayload);
        }

        return [
            'success' => true,
            'local'   => true,
            'supabase'=> $supaResult['success'] ?? false
        ];
    }

    /**
     * Updates an admission record's status (e.g. pending, contacted, enrolled, rejected).
     */
    public function updateAdmissionStatus($id, string $status): bool
    {
        $localFile = $this->dataDir . '/admissions.json';
        $list = $this->readJson($localFile);

        $updated = false;
        foreach ($list as &$item) {
            if ((string)($item['id'] ?? '') === (string)$id) {
                $item['status'] = $status;
                $updated = true;
                break;
            }
        }

        if ($updated) {
            $this->writeJson($localFile, $list);
        }
        return $updated;
    }

    /**
     * Updates a contact inquiry's status (e.g. unread, read, replied).
     */
    public function updateContactStatus($id, string $status): bool
    {
        $localFile = $this->dataDir . '/contacts.json';
        $list = $this->readJson($localFile);

        $updated = false;
        foreach ($list as &$item) {
            if ((string)($item['id'] ?? '') === (string)$id) {
                $item['status'] = $status;
                $updated = true;
                break;
            }
        }

        if ($updated) {
            $this->writeJson($localFile, $list);
        }
        return $updated;
    }

    /**
     * Exports an array of records to a CSV string.
     */
    public function exportToCsv(array $records, array $headers): string
    {
        $output = fopen('php://temp', 'r+');

        // CSV Header
        fputcsv($output, array_values($headers), ',', '"', "\\");

        // Rows
        foreach ($records as $row) {
            foreach ($row as &$cell) {
                if (is_string($cell) && strlen($cell) > 0 && in_array($cell[0], ['=', '+', '-', '@'], true)) {
                    $cell = "'" . $cell;
                }
            }
            unset($cell);
            $line = [];
            foreach ($headers as $key => $label) {
                $line[] = $row[$key] ?? '';
            }
            fputcsv($output, $line, ',', '"', "\\");
        }

        rewind($output);
        $csv = stream_get_contents($output);
        fclose($output);

        return $csv;
    }

    /**
     * Fetches records from Supabase via cURL.
     */
    private function fetchFromSupabase(string $table, string $order): array
    {
        if (!defined('SUPABASE_URL') || !defined('SUPABASE_KEY')) {
            return [];
        }

        $url = rtrim(SUPABASE_URL, '/') . '/rest/v1/' . urlencode($table) . '?order=' . urlencode($order) . '&limit=200';

        $ch = curl_init($url);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_HTTPHEADER, [
            'apikey: ' . SUPABASE_KEY,
            'Authorization: Bearer ' . SUPABASE_KEY,
            'Content-Type: application/json'
        ]);
        curl_setopt($ch, CURLOPT_TIMEOUT, 8);
        curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
        curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, false);

        $response = curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        if (PHP_VERSION_ID < 80500 && is_resource($ch)) {
            curl_close($ch);
        }

        if ($httpCode >= 200 && $httpCode < 300 && !empty($response)) {
            $data = json_decode($response, true);
            if (is_array($data)) {
                return $data;
            }
        }

        return [];
    }

    /**
     * Merges records from Supabase and local cache without duplicates.
     */
    private function mergeRecords(array $supa, array $local, string $uniqueKey, string $sortKey): array
    {
        $seen = [];
        $merged = [];

        foreach ($supa as $item) {
            $keyVal = strtolower($item[$uniqueKey] ?? '') . '_' . ($item['id'] ?? '');
            if (!empty($item[$uniqueKey])) {
                $seen[$keyVal] = true;
            }
            $merged[] = $item;
        }

        foreach ($local as $item) {
            $keyVal = strtolower($item[$uniqueKey] ?? '') . '_' . ($item['id'] ?? '');
            if (empty($seen[$keyVal])) {
                $merged[] = $item;
            }
        }

        // Sort by date descending
        usort($merged, function ($a, $b) use ($sortKey) {
            $timeA = isset($a[$sortKey]) ? strtotime($a[$sortKey]) : 0;
            $timeB = isset($b[$sortKey]) ? strtotime($b[$sortKey]) : 0;
            return $timeB <=> $timeA;
        });

        return $merged;
    }

    private function readJson(string $filePath): array
    {
        if (file_exists($filePath)) {
            $content = @file_get_contents($filePath);
            if (!empty($content)) {
                $decoded = json_decode($content, true);
                if (is_array($decoded)) {
                    return $decoded;
                }
            }
        }
        return [];
    }

    private function writeJson(string $filePath, array $data): bool
    {
        return @file_put_contents(
            $filePath,
            json_encode(array_values($data), JSON_PRETTY_PRINT),
            LOCK_EX
        ) !== false;
    }
}
