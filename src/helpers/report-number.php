<?php
@date_default_timezone_set('Asia/Jakarta');

if (!function_exists('asa_get_reports_upload_dir')) {
    function asa_get_reports_upload_dir(): string
    {
        return $_SERVER['DOCUMENT_ROOT'] . '/Artha-Solusi-Aditama-web/public/assets/uploads/reports/';
    }
}

if (!function_exists('asa_read_report_index')) {
    /**
     * @return array{items: array<int, array>, handle: resource|null}
     */
    function asa_read_report_index(string $indexFile, int $lockType = LOCK_SH): array
    {
        $items = [];
        $handle = @fopen($indexFile, 'c+');
        if ($handle) {
            if (@flock($handle, $lockType)) {
                $raw = stream_get_contents($handle);
                if ($raw !== false && $raw !== '') {
                    $decoded = json_decode($raw, true);
                    if (is_array($decoded)) {
                        $items = $decoded;
                    }
                }
            }
        } elseif (file_exists($indexFile)) {
            $raw = file_get_contents($indexFile);
            if ($raw !== false && $raw !== '') {
                $decoded = json_decode($raw, true);
                if (is_array($decoded)) {
                    $items = $decoded;
                }
            }
        }

        return ['items' => $items, 'handle' => $handle];
    }
}

if (!function_exists('asa_release_report_index')) {
    function asa_release_report_index($handle): void
    {
        if (is_resource($handle)) {
            @flock($handle, LOCK_UN);
            @fclose($handle);
        }
    }
}

if (!function_exists('asa_infer_year_from_short_number')) {
    function asa_infer_year_from_short_number(?string $value): ?int
    {
        if (!is_string($value) || $value === '') {
            return null;
        }

        if (preg_match('/ASA-(\d{2})(\d{4})/i', $value, $matches)) {
            $short = (int)$matches[1];
            return (($short >= 70 ? 1900 : 2000) + $short);
        }

        return null;
    }
}

if (!function_exists('asa_extract_record_year')) {
    function asa_extract_record_year(array $record): ?int
    {
        if (!empty($record['report_year']) && is_numeric($record['report_year'])) {
            return (int)$record['report_year'];
        }

        if (!empty($record['report_number']) && preg_match('/ASA-(\d{4})/i', (string)$record['report_number'], $matches)) {
            return (int)$matches[1];
        }

        $shortYearSources = [
            $record['report_number'] ?? null,
            $record['report_number_input'] ?? null,
            $record['report_number_compact'] ?? null,
            $record['report_number_client'] ?? null,
            $record['report_number_input_client'] ?? null,
            $record['report_number_compact_client'] ?? null,
        ];

        foreach ($shortYearSources as $source) {
            $year = asa_infer_year_from_short_number(is_string($source) ? $source : null);
            if ($year !== null) {
                return $year;
            }
        }

        if (!empty($record['created_at'])) {
            $dt = DateTime::createFromFormat('d M Y H:i', (string)$record['created_at']);
            if ($dt instanceof DateTime) {
                return (int)$dt->format('Y');
            }
            if (preg_match('/(19|20)\d{2}/', (string)$record['created_at'], $matches)) {
                return (int)$matches[0];
            }
        }

        return null;
    }
}

if (!function_exists('asa_count_reports_for_year')) {
    function asa_count_reports_for_year(array $items, int $year): int
    {
        $count = 0;
        foreach ($items as $item) {
            if (!is_array($item)) {
                continue;
            }
            // Skip deleted reports for numbering
            if (($item['deleted'] ?? false)) {
                continue;
            }
            $itemYear = asa_extract_record_year($item);
            if ($itemYear === $year) {
                $count++;
            }
        }

        return $count;
    }
}

if (!function_exists('asa_build_report_number')) {
    function asa_build_report_number(int $year, int $sequence): array
    {
        $sequencePart = str_pad((string)$sequence, 4, '0', STR_PAD_LEFT);
        $yearShort = $year % 100;
        $yearShortString = str_pad((string)$yearShort, 2, '0', STR_PAD_LEFT);
        $fullDisplay = sprintf('WR - ASA-%s%s', $yearShortString, $sequencePart);
        $compactValue = sprintf('WR-ASA-%s%s', $yearShortString, $sequencePart);
        $inputValue = sprintf('ASA-%s%s', $yearShortString, $sequencePart);

        return [
            'full' => $fullDisplay,
            'compact' => $compactValue,
            'input' => $inputValue,
            'sequence' => $sequence,
            'year' => $year,
            'year_short' => $yearShortString,
        ];
    }
}

if (!function_exists('asa_write_report_index')) {
    function asa_write_report_index($handle, string $indexFile, array $items): bool
    {
        $json = json_encode($items, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES);
        if ($handle && is_resource($handle)) {
            rewind($handle);
            ftruncate($handle, 0);
            $result = fwrite($handle, $json);
            fflush($handle);
            return $result !== false;
        }
        return file_put_contents($indexFile, $json) !== false;
    }
}

?>