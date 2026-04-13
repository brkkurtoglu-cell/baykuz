<?php

namespace Baykuz\Services;

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

class MailService
{
    private $mailer;
    
    public function __construct()
    {
        $this->mailer = new PHPMailer(true);
        
        // SMTP Configuration
        $this->mailer->isSMTP();
        $this->mailer->Host = getenv('MAIL_HOST') ?: 'smtp.gmail.com';
        $this->mailer->SMTPAuth = true;
        $this->mailer->Username = getenv('MAIL_USERNAME');
        $this->mailer->Password = getenv('MAIL_PASSWORD');
        $this->mailer->SMTPSecure = getenv('MAIL_ENCRYPTION') ?: 'tls';
        $this->mailer->Port = (int) getenv('MAIL_PORT') ?: 587;
        
        // Default from
        $this->mailer->setFrom(
            getenv('MAIL_FROM_ADDRESS') ?: 'noreply@baykuz.com',
            getenv('MAIL_FROM_NAME') ?: 'Baykuş'
        );
        
        $this->mailer->CharSet = 'UTF-8';
    }
    
    /**
     * Send email
     */
    public function send($to, $subject, $body, $isHtml = true)
    {
        try {
            $this->mailer->clearAddresses();
            $this->mailer->clearAttachments();
            
            if (is_array($to)) {
                foreach ($to as $email => $name) {
                    if (is_numeric($email)) {
                        $this->mailer->addAddress($name);
                    } else {
                        $this->mailer->addAddress($email, $name);
                    }
                }
            } else {
                $this->mailer->addAddress($to);
            }
            
            $this->mailer->Subject = $subject;
            
            if ($isHtml) {
                $this->mailer->isHTML(true);
                $this->mailer->Body = $body;
                $this->mailer->AltBody = strip_tags($body);
            } else {
                $this->mailer->isHTML(false);
                $this->mailer->Body = $body;
            }
            
            $this->mailer->send();
            
            return ['success' => true];
            
        } catch (Exception $e) {
            logMessage('Mail Error: ' . $e->getMessage(), 'error');
            return ['success' => false, 'error' => $e->getMessage()];
        }
    }
    
    /**
     * Send with template
     */
    public function sendTemplate($to, $template, $data = [])
    {
        $templates = [
            'welcome' => [
                'subject' => 'Hoş Geldiniz - Baykuş',
                'body' => $this->getWelcomeTemplate($data)
            ],
            'verify_email' => [
                'subject' => 'E-posta Doğrulama',
                'body' => $this->getVerifyEmailTemplate($data)
            ],
            'password_reset' => [
                'subject' => 'Şifre Sıfırlama',
                'body' => $this->getPasswordResetTemplate($data)
            ],
            'new_message' => [
                'subject' => 'Yeni Mesaj Aldınız',
                'body' => $this->getNewMessageTemplate($data)
            ]
        ];
        
        if (!isset($templates[$template])) {
            return ['success' => false, 'error' => 'Template not found'];
        }
        
        return $this->send(
            $to,
            $templates[$template]['subject'],
            $templates[$template]['body']
        );
    }
    
    /**
     * Welcome email template
     */
    private function getWelcomeTemplate($data)
    {
        return "
        <html>
        <body style='font-family: Arial, sans-serif; background: #0f0f1e; color: #e8e8e8; padding: 20px;'>
            <div style='max-width: 600px; margin: 0 auto; background: #1a1a2e; border-radius: 16px; padding: 40px;'>
                <h1 style='color: #00ff9d;'>🦉 Baykuş'a Hoş Geldiniz!</h1>
                <p>Merhaba {$data['name']},</p>
                <p>Hesabınız başarıyla oluşturuldu. 14 gün ücretsiz deneme süreniz başladı.</p>
                <p><a href='{$data['dashboard_url']}' style='background: linear-gradient(135deg, #00ff9d 0%, #00d4ff 100%); color: #000; padding: 12px 24px; text-decoration: none; border-radius: 8px; display: inline-block; margin-top: 20px;'>Dashboard'a Git</a></p>
                <p style='margin-top: 30px; color: #a0a0a0; font-size: 14px;'>Sorularınız için destek@baykuz.com</p>
            </div>
        </body>
        </html>
        ";
    }
    
    /**
     * Email verification template
     */
    private function getVerifyEmailTemplate($data)
    {
        return "
        <html>
        <body style='font-family: Arial, sans-serif; background: #0f0f1e; color: #e8e8e8; padding: 20px;'>
            <div style='max-width: 600px; margin: 0 auto; background: #1a1a2e; border-radius: 16px; padding: 40px;'>
                <h1 style='color: #00ff9d;'>E-posta Doğrulama</h1>
                <p>Merhaba,</p>
                <p>E-posta adresinizi doğrulamak için aşağıdaki linke tıklayın:</p>
                <p><a href='{$data['verify_url']}' style='background: #00ff9d; color: #000; padding: 12px 24px; text-decoration: none; border-radius: 8px; display: inline-block; margin-top: 20px;'>E-postamı Doğrula</a></p>
                <p style='margin-top: 30px; color: #a0a0a0; font-size: 14px;'>Bu linki siz istemediyseniz görmezden gelebilirsiniz.</p>
            </div>
        </body>
        </html>
        ";
    }
    
    /**
     * Password reset template
     */
    private function getPasswordResetTemplate($data)
    {
        return "
        <html>
        <body style='font-family: Arial, sans-serif; background: #0f0f1e; color: #e8e8e8; padding: 20px;'>
            <div style='max-width: 600px; margin: 0 auto; background: #1a1a2e; border-radius: 16px; padding: 40px;'>
                <h1 style='color: #00ff9d;'>Şifre Sıfırlama</h1>
                <p>Merhaba,</p>
                <p>Şifrenizi sıfırlamak için aşağıdaki linke tıklayın:</p>
                <p><a href='{$data['reset_url']}' style='background: #00ff9d; color: #000; padding: 12px 24px; text-decoration: none; border-radius: 8px; display: inline-block; margin-top: 20px;'>Şifremi Sıfırla</a></p>
                <p style='margin-top: 20px; color: #a0a0a0; font-size: 14px;'>Bu link 1 saat geçerlidir.</p>
            </div>
        </body>
        </html>
        ";
    }
    
    /**
     * New message notification template
     */
    private function getNewMessageTemplate($data)
    {
        return "
        <html>
        <body style='font-family: Arial, sans-serif; background: #0f0f1e; color: #e8e8e8; padding: 20px;'>
            <div style='max-width: 600px; margin: 0 auto; background: #1a1a2e; border-radius: 16px; padding: 40px;'>
                <h1 style='color: #00ff9d;'>Yeni Mesaj Aldınız</h1>
                <p><strong>{$data['contact_name']}</strong> size mesaj gönderdi:</p>
                <div style='background: #0f0f1e; padding: 20px; border-radius: 8px; margin: 20px 0;'>
                    <p>{$data['message_preview']}</p>
                </div>
                <p><a href='{$data['conversation_url']}' style='background: #00ff9d; color: #000; padding: 12px 24px; text-decoration: none; border-radius: 8px; display: inline-block;'>Yanıtla</a></p>
            </div>
        </body>
        </html>
        ";
    }
}
