<?php

namespace App\Support;

use App\Models\Ticket;
use App\Models\TicketAttachment;
use App\Models\User;
use Illuminate\Filesystem\FilesystemAdapter;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use InvalidArgumentException;
use RuntimeException;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Everything that touches a file on disk.
 *
 * The uploader never controls the path a file is written to, the name stored
 * on disk is random, and the display name is sanitised before it is kept or
 * sent back as a download name. Files live on a private disk so they are only
 * reachable through the authorising download route.
 */
final class TicketAttachments
{
    public static function disk(): string
    {
        return (string) config('helpdesk.attachments.disk', 'local');
    }

    /**
     * @return list<string>
     */
    public static function mimes(): array
    {
        return array_values((array) config('helpdesk.attachments.mimes', []));
    }

    public static function maxFiles(): int
    {
        return (int) config('helpdesk.attachments.max_files', 5);
    }

    public static function maxKilobytes(): int
    {
        return (int) config('helpdesk.attachments.max_kb', 10240);
    }

    public static function maxMegabytes(): int
    {
        return (int) round(self::maxKilobytes() / 1024);
    }

    /**
     * Validation rules shared by the reply form, the Livewire composer and the
     * ticket creation form.
     *
     * @return array<string, array<int, string>>
     */
    public static function rules(string $field = 'attachments'): array
    {
        return [
            $field => ['nullable', 'array', 'max:'.self::maxFiles()],
            $field.'.*' => [
                'file',
                'max:'.self::maxKilobytes(),
                'mimes:'.implode(',', self::mimes()),
            ],
        ];
    }

    /**
     * Store one upload and record it against the ticket (and reply, if any).
     */
    public static function store(Ticket $ticket, UploadedFile $file, User $user, ?int $replyId = null): TicketAttachment
    {
        $name = self::safeName($file->getClientOriginalName());
        $extension = self::extensionOf($name);

        if (! in_array($extension, self::mimes(), true)) {
            throw new InvalidArgumentException('The attachment type is not allowed.');
        }

        $directory = 'tickets/'.$ticket->getKey();
        $path = $file->storeAs($directory, Str::ulid().'.'.$extension, ['disk' => self::disk()]);

        if (! is_string($path) || $path === '') {
            throw new RuntimeException('The attachment could not be stored.');
        }

        return TicketAttachment::query()->create([
            'ticket_id' => $ticket->getKey(),
            'ticket_reply_id' => $replyId,
            'uploaded_by' => $user->getKey(),
            'file_name' => $name,
            'file_path' => $path,
            'mime_type' => $file->getClientMimeType(),
            'file_size' => (int) $file->getSize(),
        ]);
    }

    public static function delete(TicketAttachment $attachment): void
    {
        $disk = self::diskFor($attachment);

        if ($disk !== null) {
            $disk->delete($attachment->file_path);
        }

        $attachment->delete();
    }

    public static function download(TicketAttachment $attachment): StreamedResponse
    {
        $disk = self::diskFor($attachment);

        abort_if($disk === null, 404);

        return $disk->download($attachment->file_path, self::safeName($attachment->file_name));
    }

    /**
     * The disk an attachment actually lives on.
     *
     * Files uploaded before the private disk was introduced sit on the public
     * disk, so a fallback keeps those downloads working.
     */
    public static function diskFor(TicketAttachment $attachment): ?FilesystemAdapter
    {
        foreach (array_unique([self::disk(), 'public']) as $name) {
            $disk = Storage::disk($name);

            if ($disk->exists($attachment->file_path)) {
                return $disk;
            }
        }

        return null;
    }

    /**
     * Reduce an uploaded name to something safe to keep and show.
     *
     * Directory separators, control characters and the characters Windows
     * rejects are removed, leading dots are stripped (so ".htaccess" cannot be
     * disguised), and the length is capped while the extension is preserved.
     */
    public static function safeName(string $name): string
    {
        $name = str_replace('\\', '/', $name);
        $name = basename($name);
        $name = preg_replace('/[\x00-\x1F\x7F]/u', '', $name) ?? '';
        $name = preg_replace('/[:*?"<>|]/u', '', $name) ?? '';
        $name = trim(preg_replace('/\s+/u', ' ', $name) ?? '');
        $name = ltrim($name, '.');
        $name = trim($name);

        $extension = self::extensionOf($name);
        $base = trim(mb_substr(pathinfo($name, PATHINFO_FILENAME), 0, 100));

        if ($base === '') {
            $base = 'file';
        }

        return $extension === '' ? $base : $base.'.'.$extension;
    }

    private static function extensionOf(string $name): string
    {
        return mb_strtolower(pathinfo($name, PATHINFO_EXTENSION));
    }
}
