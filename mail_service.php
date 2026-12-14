<?php
function nova_mail_configured():bool {return is_file(__DIR__.'/vendor/autoload.php')&&getenv('NOVA_SMTP_HOST')&&getenv('NOVA_SMTP_USER')&&getenv('NOVA_SMTP_PASSWORD');}
function nova_mail(string $email,string $subject,string $body):bool {
 if(!nova_mail_configured()||!filter_var($email,FILTER_VALIDATE_EMAIL))return false;
 try{require_once __DIR__.'/vendor/autoload.php';$mail=new PHPMailer\PHPMailer\PHPMailer(true);$mail->isSMTP();$mail->Host=getenv('NOVA_SMTP_HOST');$mail->SMTPAuth=true;$mail->Username=getenv('NOVA_SMTP_USER');$mail->Password=getenv('NOVA_SMTP_PASSWORD');$mail->Port=(int)(getenv('NOVA_SMTP_PORT')?:587);$mail->SMTPSecure=$mail->Port===465?PHPMailer\PHPMailer\PHPMailer::ENCRYPTION_SMTPS:PHPMailer\PHPMailer\PHPMailer::ENCRYPTION_STARTTLS;$mail->Timeout=12;$mail->CharSet='UTF-8';$mail->setFrom($mail->Username,'NOVA EVENTS');$mail->addAddress($email);$mail->Subject=$subject;$mail->Body=$body;return $mail->send();}catch(Throwable $e){error_log('NOVA SMTP: delivery failed');return false;}
}
