<?php
declare(strict_types=1);

namespace App\Core;

/**
 * Sends e-mail. Every message is stored in mail_outbox (the simulated mailbox).
 * With driver "smtp" it is also delivered through SmtpClient.
 */
final class Mailer
{
    /**
     * @param array<string, mixed> $data
     * @return int outbox id
     */
    public static function send(string $to, string $subject, string $view, array $data = []): int
    {
        $data['subject'] = $subject;
        $html = View::make('emails/layout', $data + ['content' => View::make('emails/' . $view, $data)]);
        $text = self::toText($html);

        $id = DB::insert('mail_outbox', [
            'to_email' => $to,
            'subject'  => $subject,
            'html'     => $html,
            'text_body'=> $text,
            'status'   => 'logged',
        ]);

        if (Config::get('mail.driver') === 'smtp' && self::deliverable($to)) {
            try {
                (new SmtpClient(Config::get('mail.smtp')))->send(
                    Config::get('mail.from_email'),
                    Config::get('mail.from_name'),
                    $to,
                    $subject,
                    $html,
                    $text
                );
                DB::update('mail_outbox', ['status' => 'sent'], 'id = :id', ['id' => $id]);
            } catch (\Throwable $e) {
                DB::update('mail_outbox', ['status' => 'failed', 'error' => mb_substr($e->getMessage(), 0, 500)], 'id = :id', ['id' => $id]);
                error_log('[mail] ' . $e->getMessage());
            }
        }
        return $id;
    }

    /**
     * False for the reserved test domains (RFC 2606/6761: .test, .example, .invalid, .localhost),
     * which the demo accounts use: real SMTP would only bounce them back into the shop's inbox.
     * Those messages stay in mail_outbox as 'logged'.
     */
    public static function deliverable(string $to): bool
    {
        $domain = strtolower((string) substr(strrchr($to, '@') ?: '', 1));
        return $domain !== '' && !preg_match('/(^|\.)(test|example|invalid|localhost)$/', $domain);
    }

    public static function toText(string $html): string
    {
        $html = preg_replace('#<a [^>]*href="([^"]+)"[^>]*>(.*?)</a>#is', '$2 ($1)', $html);
        $html = preg_replace('#<(br|/p|/div|/tr|/h[1-6]|/li)[^>]*>#i', "\n", $html);
        $text = html_entity_decode(strip_tags((string) $html), ENT_QUOTES | ENT_HTML5, 'UTF-8');
        $text = preg_replace("/[ \t]+/", ' ', $text);
        return trim(preg_replace("/\n\s*\n\s*\n+/", "\n\n", $text));
    }
}
