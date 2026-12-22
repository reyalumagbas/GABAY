<?php


class EmailService
{
    private string $fromEmail;
    private string $fromName;
    private string $baseUrl;

    public function __construct()
    {
        $this->fromEmail = 'noreply@gabaypostnatalcare.site';
        $this->fromName  = 'GABAY Postnatal Care System';
        $this->baseUrl   = 'https://gabaypostnatalcare.site';
    }

    public function send(string $to, string $subject, string $htmlBody, string $textBody = ''): bool
    {
        $headers = $this->buildHeaders();

        $textBody = $textBody ?: $this->htmlToText($htmlBody);
        $htmlBody = wordwrap($htmlBody, 70, "\r\n");
        $textBody = wordwrap($textBody, 70, "\r\n");

        return mail($to, $subject, $htmlBody, $headers);
    }

    public function sendVerificationEmail(string $email, string $name, string $token): bool
    {
        $verifyUrl = $this->baseUrl . '/verify-email?token=' . $token;

        $subject = 'Verify your email - GABAY Postnatal Care System';

        $htmlBody = $this->wrapHtml(
            $this->verificationEmailTemplate($name, $verifyUrl)
        );

        $textBody = $this->verificationEmailTextTemplate($name, $verifyUrl);

        return $this->send($email, $subject, $htmlBody, $textBody);
    }

    public function sendPasswordResetEmail(string $email, string $name, string $token): bool
    {
        $resetUrl = $this->baseUrl . '/reset-password?token=' . $token;

        $subject = 'Password Reset - GABAY Postnatal Care System';

        $htmlBody = $this->wrapHtml(
            $this->passwordResetEmailTemplate($name, $resetUrl)
        );

        $textBody = $this->passwordResetEmailTextTemplate($name, $resetUrl);

        return $this->send($email, $subject, $htmlBody, $textBody);
    }

    private function buildHeaders(): string
    {
        $headers = [
            'MIME-Version: 1.0',
            'Content-Type: text/html; charset=UTF-8',
            'From: ' . $this->fromName . ' <' . $this->fromEmail . '>',
            'Reply-To: ' . $this->fromEmail,
            'X-Mailer: PHP/' . phpversion(),
        ];

        return implode("\r\n", $headers);
    }
    private function htmlToText(string $html): string
    {
        $text = strip_tags($html);
        $text = html_entity_decode($text, ENT_QUOTES, 'UTF-8');
        $text = preg_replace('/\s+/', ' ', $text);
        return trim($text);
    }

    private function wrapHtml(string $content): string
    {
        return <<<HTML
<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
</head>
<body style="margin: 0; padding: 0; font-family: Arial, sans-serif; background-color: #f5f6f7;">
    <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background-color: #f5f6f7; padding: 40px 20px;">
        <tr>
            <td align="center">
                <table role="presentation" width="100%" max-width="600" cellpadding="0" cellspacing="0" style="background-color: #ffffff; border-radius: 12px; overflow: hidden; box-shadow: 0 4px 20px rgba(20, 30, 50, 0.06);">
                    <tr>
                        <td style="background: linear-gradient(135deg, #2955a3, #1f4380); padding: 32px; text-align: center;">
                            <span style="font-size: 28px; font-weight: 700; color: #ffffff;">GABAY</span>
                            <div style="font-size: 11px; letter-spacing: 0.04em; color: rgba(255,255,255,0.8); margin-top: 4px;">POSTNATAL & MCP</div>
                        </td>
                    </tr>
                    <tr>
                        <td style="padding: 40px 32px;">
                            {$content}
                        </td>
                    </tr>
                    <tr>
                        <td style="background-color: #f8f9fa; padding: 24px 32px; text-align: center; border-top: 1px solid #e9ecef;">
                            <p style="margin: 0; font-size: 12px; color: #6c757d;">
                                &copy; 2026 GABAY Postnatal Care Tracking.<br>
                                PhilHealth MCP Compliant.
                            </p>
                        </td>
                    </tr>
                </table>
            </td>
        </tr>
    </table>
</body>
</html>
HTML;
    }

   
    private function verificationEmailTemplate(string $name, string $verifyUrl): string
    {
        return <<<HTML
<h1 style="margin: 0 0 16px; font-size: 24px; color: #1c2530;">Welcome to GABAY!</h1>

<p style="margin: 0 0 24px; font-size: 16px; line-height: 1.6; color: #344054;">
    Hi <strong>{$name}</strong>,
</p>

<p style="margin: 0 0 24px; font-size: 16px; line-height: 1.6; color: #344054;">
    Thank you for registering as a healthcare worker. To complete your registration and secure your account, please verify your email address.
</p>

<table role="presentation" width="100%" cellpadding="0" cellspacing="0">
    <tr>
        <td align="center" style="padding: 8px 0 24px;">
            <a href="{$verifyUrl}" style="display: inline-block; background: #2955a3; color: #ffffff; text-decoration: none; padding: 14px 28px; border-radius: 8px; font-weight: 600; font-size: 15px;">
                Verify Email Address
            </a>
        </td>
    </tr>
</table>

<p style="margin: 0 0 16px; font-size: 14px; line-height: 1.6; color: #667085;">
    This link will expire in <strong>24 hours</strong>. If you didn't create this account, you can safely ignore this email.
</p>

<hr style="border: none; border-top: 1px solid #e9ecef; margin: 24px 0;">

<p style="margin: 0; font-size: 13px; line-height: 1.6; color: #667085;">
    If the button above doesn't work, copy and paste this link into your browser:<br>
    <a href="{$verifyUrl}" style="color: #2955a3; word-break: break-all;">{$verifyUrl}</a>
</p>
HTML;
    }
    private function verificationEmailTextTemplate(string $name, string $verifyUrl): string
    {
        return <<<TEXT
Welcome to GABAY!

Hi {$name},

Thank you for registering as a healthcare worker. To complete your registration and secure your account, please verify your email address.

Verify your email: {$verifyUrl}

This link will expire in 24 hours. If you didn't create this account, you can safely ignore this email.

---
&copy; 2026 GABAY Postnatal Care Tracking.
PhilHealth MCP Compliant.
TEXT;
    }
    private function passwordResetEmailTemplate(string $name, string $resetUrl): string
    {
        return <<<HTML
<h1 style="margin: 0 0 16px; font-size: 24px; color: #1c2530;">Password Reset Request</h1>

<p style="margin: 0 0 24px; font-size: 16px; line-height: 1.6; color: #344054;">
    Hi <strong>{$name}</strong>,
</p>

<p style="margin: 0 0 24px; font-size: 16px; line-height: 1.6; color: #344054;">
    We received a request to reset your password. Click the button below to create a new password.
</p>

<table role="presentation" width="100%" cellpadding="0" cellspacing="0">
    <tr>
        <td align="center" style="padding: 8px 0 24px;">
            <a href="{$resetUrl}" style="display: inline-block; background: #2955a3; color: #ffffff; text-decoration: none; padding: 14px 28px; border-radius: 8px; font-weight: 600; font-size: 15px;">
                Reset Password
            </a>
        </td>
    </tr>
</table>

<p style="margin: 0 0 16px; font-size: 14px; line-height: 1.6; color: #667085;">
    This link will expire in <strong>1 hour</strong>. If you didn't request this, please ignore this email.
</p>

<hr style="border: none; border-top: 1px solid #e9ecef; margin: 24px 0;">

<p style="margin: 0; font-size: 13px; line-height: 1.6; color: #667085;">
    If the button above doesn't work, copy and paste this link into your browser:<br>
    <a href="{$resetUrl}" style="color: #2955a3; word-break: break-all;">{$resetUrl}</a>
</p>
HTML;
    }
    private function passwordResetEmailTextTemplate(string $name, string $resetUrl): string
    {
        return <<<TEXT
Password Reset Request

Hi {$name},

We received a request to reset your password. Click the link below to create a new password.

Reset your password: {$resetUrl}

This link will expire in 1 hour. If you didn't request this, please ignore this email.

---
&copy; 2026 GABAY Postnatal Care Tracking.
PhilHealth MCP Compliant.
TEXT;
    }
}