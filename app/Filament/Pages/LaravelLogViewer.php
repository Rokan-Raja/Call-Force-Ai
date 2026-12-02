<?php

namespace App\Filament\Pages;

use Filament\Facades\Filament;
use Filament\Notifications\Notification;
use Filament\Pages\Page;

class LaravelLogViewer extends Page
{
    protected static ?string $navigationIcon = 'heroicon-o-document-text';

    protected static ?string $navigationGroup = 'Security';

    protected static ?int $navigationSort = 40;

    protected static ?string $title = 'Laravel log';

    protected static string $view = 'filament.pages.laravel-log-viewer';

    public ?string $selectedDate = null;

    /** @var array<string, int> */
    public array $dayCounts = [];

    public bool $logMissing = false;

    public function mount(): void
    {
        $this->loadDays();
    }

    public function refresh(): void
    {
        $this->selectedDate = null;
        $this->loadDays();

        Notification::make()
            ->title('Log refreshed')
            ->success()
            ->send();
    }

    public function selectDay(string $date): void
    {
        $this->selectedDate = $date;
    }

    public function back(): void
    {
        $this->selectedDate = null;
    }

    public function loadDays(): void
    {
        $lines = $this->readLines();

        if ($lines === null) {
            $this->logMissing = true;
            $this->dayCounts = [];

            return;
        }

        $this->logMissing = false;

        $counts = [];
        $current = null;

        foreach ($lines as $line) {
            if (preg_match('/^\[(\d{4}-\d{2}-\d{2})/', $line, $matches) === 1) {
                $current = $matches[1];
            }

            if ($current !== null) {
                $counts[$current] = ($counts[$current] ?? 0) + 1;
            }
        }

        krsort($counts);

        $this->dayCounts = $counts;
    }

    /**
     * @return list<string>
     */
    /**
     * @return list<array{title: string, body: string}>
     */
    public function getDayEntries(): array
    {
        if ($this->selectedDate === null) {
            return [];
        }

        $lines = $this->readLines();

        if ($lines === null) {
            return [];
        }

        $entries = [];
        $current = null;
        $buffer = [];

        foreach ($lines as $line) {
            $isEntryStart = preg_match('/^\[(\d{4}-\d{2}-\d{2}) \d{2}:\d{2}:\d{2}\]/', $line, $matches) === 1;

            if ($isEntryStart) {
                $current = $matches[1];
            }

            if ($current !== $this->selectedDate) {
                continue;
            }

            if ($isEntryStart) {
                if ($buffer !== []) {
                    $entries[] = [
                        'title' => $buffer[0],
                        'body' => implode("\n", $buffer),
                    ];
                }

                $buffer = [$line];

                continue;
            }

            if ($buffer !== []) {
                $buffer[] = $line;
            }
        }

        if ($buffer !== []) {
            $entries[] = [
                'title' => $buffer[0],
                'body' => implode("\n", $buffer),
            ];
        }

        return $entries;
    }

    /**
     * @return list<string>|null
     */
    private function readLines(): ?array
    {
        $path = storage_path('logs/laravel.log');

        if (! is_file($path) || ! is_readable($path)) {
            return null;
        }

        $lines = file($path, FILE_IGNORE_NEW_LINES);

        return $lines === false ? null : $lines;
    }

    public static function canAccess(): bool
    {
        return Filament::auth()->user()?->isSuperAdmin() ?? false;
    }

    public static function shouldRegisterNavigation(): bool
    {
        return Filament::auth()->user()?->isSuperAdmin() ?? false;
    }
}
