<?php

/**
 * Email delivery utilities.
 *
 * Sends email messages through the local Postfix mail server
 * using PHPMailer's sendmail transport.
 *
 * Sender information is loaded from config/config.php.
 */

// Load PHPMailer directly without Composer.
require_once __DIR__ . '/../assets/vendor/phpmailer/src/Exception.php';
require_once __DIR__ . '/../assets/vendor/phpmailer/src/PHPMailer.php';
require_once __DIR__ . '/../assets/vendor/phpmailer/src/SMTP.php';

use PHPMailer\PHPMailer\PHPMailer;


/**
 * Sends a plain-text email using the local mail server.
 *
 * @throws \PHPMailer\PHPMailer\Exception
 */
function send_voclab_email(
	string $recipient,
	string $subject,
	string $body
): void {
	$config = require __DIR__ . '/../config/config.php';

	$mail = new PHPMailer(true);

	// Use the local Postfix sendmail interface.
	$mail->isSendmail();
	$mail->Sendmail = '/usr/sbin/sendmail';

	$mail->CharSet = 'UTF-8';
	$mail->isHTML(false);

	$mail->setFrom(
		$config['mail_from'],
		$config['mail_from_name'] ?? 'VocLab'
	);

	$mail->addAddress($recipient);

	$mail->Subject = $subject;
	$mail->Body = $body;

	$mail->send();
}

