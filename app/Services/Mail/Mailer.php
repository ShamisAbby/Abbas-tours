<?php

namespace App\Services\Mail;

use App\Mail\BrandedMail;
use App\Models\EmailLog;
use App\Services\Settings;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;

/**
 * Sends a BrandedMail and records every attempt in email_logs (status + failure reason).
 * SMTP settings come from Admin → Settings (password encrypted at rest); without them the
 * mailer from .env (MAIL_MAILER) is used — "log" writes the message to the log file.
 */
final class Mailer
{
    /** @return array{id:int, status:string, error:?string} */
    public static function send(string $to, BrandedMail $mail, string $type, ?string $relatedType = null, ?int $relatedId = null): array
    {
        $log = EmailLog::query()->create([
            'recipient' => $to, 'type' => $type, 'subject' => mb_substr($mail->subjectLine, 0, 250), 'status' => 'queued',
            'related_type' => $relatedType, 'related_id' => $relatedId,
        ]);
        $status = 'sent';
        $error = null;
        try {
            [$mailer, $isLog] = self::mailer();
            $from = self::fromAddress();
            $mail->from($from, (string) (Settings::get('mail_from_name') ?: Settings::companyName()));
            Mail::mailer($mailer)->to($to)->send($mail);
            if ($isLog) {
                $status = 'logged';
            }
        } catch (\Throwable $e) {
            $status = 'failed';
            $error = mb_substr(self::cleanError($e->getMessage()), 0, 500);
            Log::warning('Email to '.$to.' failed: '.$error);
        }
        $log->update(['status' => $status, 'error' => $error]);

        return ['id' => (int) $log->id, 'status' => $status, 'error' => $error];
    }

    /** @return array{0:string, 1:bool} mailer name and whether it only logs */
    public static function mailer(): array
    {
        $host = trim((string) Settings::get('smtp_host', ''));
        if ($host !== '') {
            $port = (int) (Settings::get('smtp_port') ?: 587);
            $enc = (string) Settings::get('smtp_encryption', 'tls');
            config(['mail.mailers.site_smtp' => [
                'transport' => 'smtp',
                'scheme' => ($enc === 'ssl' || $port === 465) ? 'smtps' : 'smtp',
                'host' => $host,
                'port' => $port,
                'username' => Settings::get('smtp_username') ?: null,
                'password' => Settings::get('smtp_password') ?: null,
                'timeout' => 20,
                'local_domain' => parse_url((string) config('app.url'), PHP_URL_HOST),
            ]]);
            app('mail.manager')->purge('site_smtp');

            return ['site_smtp', false];
        }
        $default = (string) config('mail.default');

        return [$default, config("mail.mailers.$default.transport") === 'log'];
    }

    public static function fromAddress(): string
    {
        $from = Settings::get('mail_from_address') ?: config('mail.from.address') ?: Settings::get('company_email');
        if (! $from || ! filter_var($from, FILTER_VALIDATE_EMAIL)) {
            $host = preg_replace('/^www\./', '', (string) parse_url((string) config('app.url'), PHP_URL_HOST)) ?: 'localhost';
            $from = 'no-reply@'.$host;
        }

        return (string) $from;
    }

    /** Never leak credentials into logs or the dashboard. */
    private static function cleanError(string $message): string
    {
        $secret = (string) Settings::get('smtp_password', '');

        return $secret !== '' ? str_replace($secret, '******', $message) : $message;
    }
}
