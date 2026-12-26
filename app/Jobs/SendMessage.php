<?php

namespace App\Jobs;

use App\Models\DeliveryLog;
use App\Models\NotificationTemplate;
use App\Models\Receipt;
use App\Services\MailConfig;
use App\Services\ReceiptService;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use RuntimeException;
use Throwable;

class SendMessage implements ShouldQueue
{
    use Queueable;

    public int $tries = 3;

    public array $backoff = [60, 300];

    public function __construct(
        public string $channel,
        public string $recipient,
        public string $template,
        public string $subject,
        public string $body,
        public ?string $url = null,
        public ?int $receiptId = null,
    ) {}

    public function handle(): void
    {
        match ($this->channel) {
            'email' => $this->email(),
            'sms' => $this->sms(),
            'whatsapp' => $this->whatsapp(),
        };
        $this->log('sent');
    }

    public function failed(Throwable $e): void
    {
        $this->log('failed', $e->getMessage());
    }

    private function email(): void
    {
        MailConfig::apply();
        $receipt = $this->receiptId ? Receipt::with('payment')->find($this->receiptId) : null;

        Mail::send('emails.message', ['subject' => $this->subject, 'body' => $this->body, 'url' => $this->url], function ($m) use ($receipt) {
            $m->to($this->recipient)->subject($this->subject);
            if ($receipt) {
                $m->attachData(app(ReceiptService::class)->pdf($receipt), $receipt->number.'.pdf', ['mime' => 'application/pdf']);
            }
        });

        $receipt?->update(['emailed_at' => now()]);
    }

    private function sms(): void
    {
        $key = setting('sms.auth_key');
        $templateId = NotificationTemplate::where('key', $this->template)->value('sms_template_id')
            ?: ($this->template === 'otp' ? setting('sms.otp_template_id') : null);
        if (! $key || ! $templateId) {
            throw new RuntimeException('SMS provider or DLT template is not configured.');
        }
        // MSG91 flow API
        Http::timeout(15)->withHeaders(['authkey' => $key])->post('https://control.msg91.com/api/v5/flow', [
            'template_id' => $templateId,
            'recipients' => [['mobiles' => $this->msisdn(), 'message' => $this->body, 'var' => $this->body]],
        ])->throw();
    }

    private function whatsapp(): void
    {
        $token = setting('whatsapp.token');
        $phoneId = setting('whatsapp.phone_id');
        $otp = $this->template === 'otp';
        $name = $otp ? setting('whatsapp.otp_template') : NotificationTemplate::where('key', $this->template)->value('whatsapp_template');
        if (! $token || ! $phoneId || ! $name) {
            throw new RuntimeException('WhatsApp Business API is not configured.');
        }
        // Meta rejects line breaks and runs of spaces inside a template parameter.
        $parameter = [['type' => 'text', 'text' => trim(preg_replace('/\s+/', ' ', $this->body))]];
        $components = [['type' => 'body', 'parameters' => $parameter]];
        if ($otp) {
            $components[] = ['type' => 'button', 'sub_type' => 'url', 'index' => '0', 'parameters' => $parameter];
        }
        // Meta Cloud API: only pre-approved templates may be sent.
        Http::timeout(15)->withToken($token)->post("https://graph.facebook.com/v21.0/{$phoneId}/messages", [
            'messaging_product' => 'whatsapp',
            'to' => $this->msisdn(),
            'type' => 'template',
            'template' => ['name' => $name, 'language' => ['code' => setting('whatsapp.language', 'en')], 'components' => $components],
        ])->throw();
    }

    private function msisdn(): string
    {
        $digits = preg_replace('/\D/', '', $this->recipient);

        return strlen($digits) === 10 ? '91'.$digits : $digits;
    }

    private function log(string $status, ?string $error = null): void
    {
        DeliveryLog::create([
            'channel' => $this->channel, 'recipient' => $this->recipient, 'template' => $this->template,
            'status' => $status, 'error' => $error ? mb_substr($error, 0, 500) : null,
        ]);
    }
}
