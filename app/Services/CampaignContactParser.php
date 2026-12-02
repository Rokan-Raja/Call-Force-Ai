<?php

namespace App\Services;

use Illuminate\Http\UploadedFile;
use Illuminate\Validation\ValidationException;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Reader\Exception as SpreadsheetReaderException;

class CampaignContactParser
{
    /**
     * @return array{
     *     contacts: list<array{phone: string, name: ?string, context: ?string, custom_data: array<string, ?string>}>,
     *     duplicates_removed: int
     * }
     */
    public function parse(UploadedFile $file): array
    {
        $rows = match (strtolower($file->getClientOriginalExtension())) {
            'csv' => $this->readCsv($file),
            'xlsx' => $this->readSpreadsheet($file),
            default => throw ValidationException::withMessages([
                'contacts_file' => 'Upload a CSV or XLSX contact list.',
            ]),
        };

        if ($rows === []) {
            throw ValidationException::withMessages([
                'contacts_file' => 'The contact list is empty.',
            ]);
        }

        return $this->normalizeRows($rows);
    }

    /**
     * @return list<list<mixed>>
     */
    private function readCsv(UploadedFile $file): array
    {
        $stream = fopen($file->getRealPath(), 'rb');

        if ($stream === false) {
            throw new \RuntimeException('Unable to read the uploaded contact list.');
        }

        try {
            $rows = [];

            while (($row = fgetcsv($stream, null, ',', '"', '')) !== false) {
                $rows[] = $row;
            }

            return $rows;
        } finally {
            fclose($stream);
        }
    }

    /**
     * @return list<list<mixed>>
     */
    private function readSpreadsheet(UploadedFile $file): array
    {
        try {
            $reader = IOFactory::createReaderForFile($file->getRealPath());
            $reader->setReadDataOnly(true);
            $spreadsheet = $reader->load($file->getRealPath());
        } catch (SpreadsheetReaderException) {
            throw ValidationException::withMessages([
                'contacts_file' => 'The XLSX file could not be read. Check the file and upload it again.',
            ]);
        }

        try {
            return $spreadsheet->getActiveSheet()->toArray(null, false, false, false);
        } finally {
            $spreadsheet->disconnectWorksheets();
        }
    }

    /**
     * @param  list<list<mixed>>  $rows
     * @return array{
     *     contacts: list<array{phone: string, name: ?string, context: ?string, custom_data: array<string, ?string>}>,
     *     duplicates_removed: int
     * }
     */
    private function normalizeRows(array $rows): array
    {
        $maxContacts = (int) config('campaigns.max_contacts');

        if (count($rows) < 2) {
            throw ValidationException::withMessages([
                'contacts_file' => 'Include a header row and at least one contact.',
            ]);
        }

        $originalHeaders = [];
        $normalizedHeaders = [];

        foreach ($rows[0] as $index => $header) {
            $value = trim((string) $header);
            $value = preg_replace('/^\xEF\xBB\xBF/', '', $value) ?? $value;
            $normalized = mb_strtolower(trim($value));

            $originalHeaders[$index] = $value;
            $normalizedHeaders[$index] = $normalized;
        }

        $nonEmptyHeaders = array_values(array_filter($normalizedHeaders, static fn (string $header): bool => $header !== ''));

        if (count($nonEmptyHeaders) !== count(array_unique($nonEmptyHeaders))) {
            throw ValidationException::withMessages([
                'contacts_file' => 'Column names must be unique.',
            ]);
        }

        $phoneIndex = array_search('phone', $normalizedHeaders, true);

        if ($phoneIndex === false) {
            throw ValidationException::withMessages([
                'contacts_file' => 'Add a column named "phone" to the contact list.',
            ]);
        }

        $nameIndex = array_search('name', $normalizedHeaders, true);
        $contextIndex = array_search('context', $normalizedHeaders, true);
        $contacts = [];
        $seenPhones = [];
        $duplicatesRemoved = 0;
        $errors = [];

        foreach (array_slice($rows, 1, null, true) as $rowIndex => $row) {
            $row = array_pad($row, count($normalizedHeaders), null);

            if (count(array_filter($row, static fn (mixed $value): bool => trim((string) $value) !== '')) === 0) {
                continue;
            }

            $rowNumber = $rowIndex + 1;
            $phone = trim((string) ($row[$phoneIndex] ?? ''));

            if (! preg_match('/^\+[1-9]\d{1,14}$/', $phone)) {
                $errors[] = "Row {$rowNumber}: phone must use E.164 format, such as +14155550123.";

                continue;
            }

            if (isset($seenPhones[$phone])) {
                $duplicatesRemoved++;

                continue;
            }

            if (count($contacts) >= $maxContacts) {
                $errors[] = "A campaign can contain at most {$maxContacts} unique contacts.";

                break;
            }

            $seenPhones[$phone] = true;
            $customData = [];

            foreach ($originalHeaders as $index => $header) {
                if (
                    $header === ''
                    || in_array($normalizedHeaders[$index], ['phone', 'name', 'context'], true)
                ) {
                    continue;
                }

                $value = trim((string) ($row[$index] ?? ''));
                $customData[$header] = $value === '' ? null : $value;
            }

            $contacts[] = [
                'phone' => $phone,
                'name' => $this->nullableString($row[$nameIndex] ?? null),
                'context' => $this->nullableString($row[$contextIndex] ?? null),
                'custom_data' => $customData,
            ];
        }

        if ($errors !== []) {
            throw ValidationException::withMessages(['contacts_file' => $errors]);
        }

        if ($contacts === []) {
            throw ValidationException::withMessages([
                'contacts_file' => 'The contact list contains no valid contacts.',
            ]);
        }

        return [
            'contacts' => $contacts,
            'duplicates_removed' => $duplicatesRemoved,
        ];
    }

    private function nullableString(mixed $value): ?string
    {
        $string = trim((string) ($value ?? ''));

        return $string === '' ? null : $string;
    }
}
