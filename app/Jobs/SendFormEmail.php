<?php

namespace App\Jobs;

use App\Mail\FormSubmission;
use App\Models\IntegrationLog;
use Illuminate\Contracts\Queue\ShouldBeEncrypted;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Mail;
use RuntimeException;
use Throwable;

class SendFormEmail implements ShouldBeEncrypted, ShouldQueue
{
    use Queueable;

    public int $tries = 4;

    public int $timeout = 45;

    /** @var list<int> */
    public array $backoff = [60, 300, 900];

    public function __construct(
        public string $recipient,
        public string $text,
        public string $subjectType,
        public int $subjectId,
        public string $event,
    ) {}

    public function handle(): void
    {
        $log = new IntegrationLog([
            'integration' => 'email',
            'event' => $this->event,
            'subject_type' => $this->subjectType,
            'subject_id' => $this->subjectId,
            'request' => ['recipient' => $this->recipient],
        ]);

        try {
            if (app()->isProduction() && in_array(config('mail.default'), ['log', 'array'], true)) {
                throw new RuntimeException('Не настроена отправка почты.');
            }
            $sent = Mail::to($this->recipient)->send(new FormSubmission($this->text));
            if ($sent === null && app()->isProduction()) {
                throw new RuntimeException('Отправка письма отменена.');
            }
        } catch (Throwable $exception) {
            $log->fill(['status' => 'failed', 'error' => $exception::class])->save();

            throw $exception;
        }

        rescue(fn () => $log->fill(['status' => 'success'])->save());
    }
}
