<?php
declare(strict_types=1);

namespace App\Core;

use PHPMailer\PHPMailer\Exception;
use PHPMailer\PHPMailer\PHPMailer;

final class Mailer
{
    public static function kirim(string $ke, string $nama, string $subjek, string $isi): string
    {
        $c = config('mail');
        if ($c['host'] === '') {
            $baris = sprintf("[%s] ke=%s subjek=%s\n%s\n\n", date('Y-m-d H:i:s'), $ke, $subjek, $isi);
            file_put_contents(ROOT_PATH . '/storage/private/mail.log', $baris, FILE_APPEND);
            return 'LOG';
        }

        $mail = new PHPMailer(true);
        try {
            $mail->isSMTP();
            $mail->Host = $c['host'];
            $mail->Port = $c['port'];
            $mail->SMTPAuth = $c['user'] !== '';
            $mail->Username = $c['user'];
            $mail->Password = $c['pass'];
            $mail->SMTPSecure = $c['secure'] === 'ssl' ? PHPMailer::ENCRYPTION_SMTPS : PHPMailer::ENCRYPTION_STARTTLS;
            $mail->CharSet = 'UTF-8';
            $mail->setFrom($c['from'] !== '' ? $c['from'] : $c['user'], config('app.name'));
            $mail->addAddress($ke, $nama);
            $mail->Subject = $subjek;
            $mail->Body = $isi;
            $mail->send();
            return 'TERKIRIM';
        } catch (Exception) {
            return 'GAGAL';
        }
    }
}
