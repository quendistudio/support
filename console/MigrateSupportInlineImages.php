<?php

namespace Quendistudio\Support\Console;

use Illuminate\Console\Command;
use Quendistudio\Support\Classes\SupportInlineImage;
use Quendistudio\Support\Models\Ticket;
use Quendistudio\Support\Models\TicketMessage;
use System\Models\File;
use Winter\Storm\Support\Facades\File as FileHelper;

class MigrateSupportInlineImages extends Command
{
    /**
     * @var string
     */
    protected $signature = 'support:migrate-inline-images
        {--execute : Apply changes to the database and filesystem}
        {--delete-source : Delete public media copies after a successful migration}
        {--fix-urls : Rewrite broken support media URLs missing the /get/ segment}';

    /**
     * @var string
     */
    protected $description = 'Migrate public support inline images to protected storage';

    /**
     * @var int
     */
    protected $ticketsUpdated = 0;

    /**
     * @var int
     */
    protected $messagesUpdated = 0;

    /**
     * @var int
     */
    protected $filesMigrated = 0;

    /**
     * @var array<int, string>
     */
    protected $errors = [];

    /**
     * @return int
     */
    public function handle(): int
    {
        $execute = (bool) $this->option('execute');
        $deleteSource = (bool) $this->option('delete-source');

        if (!$execute) {
            $this->warn('Dry run mode. Use --execute to apply changes.');
        }

        if ($deleteSource && !$execute) {
            $this->error('The --delete-source option requires --execute.');
            return 1;
        }

        if ($this->option('fix-urls')) {
            $this->fixMediaUrls($execute);
        }

        Ticket::query()->chunkById(100, function ($tickets) use ($execute) {
            foreach ($tickets as $ticket) {
                $updated = $this->migrateHtml($ticket, 'content', $ticket->content, $execute);
                if ($updated !== $ticket->content) {
                    if ($execute) {
                        $ticket->content = $updated;
                        $ticket->save();
                    }
                    $this->ticketsUpdated++;
                }
            }
        });

        TicketMessage::query()->chunkById(100, function ($messages) use ($execute) {
            foreach ($messages as $message) {
                $ticket = $message->ticket;
                if (!$ticket) {
                    continue;
                }

                $updated = $this->migrateHtml($ticket, 'reply', $message->reply, $execute);
                if ($updated !== $message->reply) {
                    if ($execute) {
                        $message->reply = $updated;
                        $message->save();
                    }
                    $this->messagesUpdated++;
                }
            }
        });

        $this->line('');
        $this->info('Tickets updated: ' . $this->ticketsUpdated);
        $this->info('Messages updated: ' . $this->messagesUpdated);
        $this->info('Files migrated: ' . $this->filesMigrated);

        if (!empty($this->errors)) {
            $this->warn('Errors:');
            foreach ($this->errors as $error) {
                $this->line(' - ' . $error);
            }
        }

        return empty($this->errors) ? 0 : 1;
    }

    /**
     * @param bool $execute
     * @return void
     */
    protected function fixMediaUrls(bool $execute): void
    {
        $fixed = 0;

        Ticket::query()->chunkById(100, function ($tickets) use ($execute, &$fixed) {
            foreach ($tickets as $ticket) {
                $updated = SupportInlineImage::rewriteMediaUrlsInHtml((string) $ticket->content);
                if ($updated !== $ticket->content) {
                    if ($execute) {
                        $ticket->content = $updated;
                        $ticket->save();
                    }
                    $fixed++;
                }
            }
        });

        TicketMessage::query()->chunkById(100, function ($messages) use ($execute, &$fixed) {
            foreach ($messages as $message) {
                $updated = SupportInlineImage::rewriteMediaUrlsInHtml((string) $message->reply);
                if ($updated !== $message->reply) {
                    if ($execute) {
                        $message->reply = $updated;
                        $message->save();
                    }
                    $fixed++;
                }
            }
        });

        $this->info('Media URLs fixed: ' . $fixed);
    }

    /**
     * @param Ticket $ticket
     * @param string $fieldLabel
     * @param string|null $html
     * @param bool $execute
     * @return string
     */
    protected function migrateHtml(Ticket $ticket, string $fieldLabel, ?string $html, bool $execute): string
    {
        $html = (string) $html;
        if ($html === '' || stripos($html, '<img') === false) {
            return $html;
        }

        return preg_replace_callback(
            '/<img\b([^>]*\s)src=(["\'])([^"\']+)\2/i',
            function (array $matches) use ($ticket, $execute) {
                $src = html_entity_decode($matches[3], ENT_QUOTES, 'UTF-8');
                $localPath = SupportInlineImage::resolvePublicMediaPath($src);

                if (!$localPath) {
                    return $matches[0];
                }

                if ($execute) {
                    $file = $this->createProtectedCopy($ticket, $localPath);
                    if (!$file) {
                        return $matches[0];
                    }

                    $newSrc = SupportInlineImage::getUrl($file);
                    $this->filesMigrated++;

                    if ($this->option('delete-source')) {
                        FileHelper::delete($localPath);
                    }

                    return '<img' . $matches[1] . 'src=' . $matches[2] . $newSrc . $matches[2];
                }

                $this->filesMigrated++;

                return '<img' . $matches[1] . 'src=' . $matches[2] . '[protected-url]' . $matches[2];
            },
            $html
        ) ?? $html;
    }

    /**
     * @param string $src
     * @return string|null
     */
    protected function resolveLegacyMediaFile(string $src): ?string
    {
        $fullPath = SupportInlineImage::resolvePublicMediaPath($src);

        if (!$fullPath) {
            return null;
        }

        $path = parse_url($src, PHP_URL_PATH) ?: $src;

        if (!is_file($fullPath)) {
            $this->errors[] = 'Missing media file: ' . $path;
            return null;
        }

        return $fullPath;
    }

    /**
     * @param Ticket $ticket
     * @param string $localPath
     * @return File|null
     */
    protected function createProtectedCopy(Ticket $ticket, string $localPath): ?File
    {
        try {
            $file = new File();
            $file->is_public = false;
            $file->fromFile($localPath, basename($localPath));
            $file->save();
            $ticket->inline_images()->add($file);

            return $file;
        } catch (\Exception $ex) {
            $this->errors[] = $ex->getMessage();
            return null;
        }
    }
}
