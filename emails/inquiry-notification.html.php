<?php /** @var array<string, mixed> $data */ ?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>New website inquiry</title>
</head>
<body style="margin:0;padding:0;background-color:#f7f7f7;font-family:Arial,Helvetica,sans-serif;color:#111111;">
<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background-color:#f7f7f7;">
    <tr>
        <td align="center" style="padding:24px 12px;">
            <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="max-width:600px;background-color:#ffffff;">
                <tr>
                    <td style="height:4px;background-color:#ff741f;font-size:0;line-height:0;">&nbsp;</td>
                </tr>
                <tr>
                    <td style="padding:28px 28px 8px 28px;">
                        <h1 style="margin:0;font-size:20px;line-height:1.3;">New website inquiry</h1>
                        <p style="margin:8px 0 0 0;font-size:14px;color:#525252;">Received <?= e((string) $data['received_at']) ?></p>
                    </td>
                </tr>
                <tr>
                    <td style="padding:16px 28px 28px 28px;font-size:15px;line-height:1.6;">
                        <p style="margin:0 0 12px 0;"><strong>Name:</strong><br><?= e((string) $data['full_name']) ?></p>
                        <p style="margin:0 0 12px 0;"><strong>Email:</strong><br>
                            <a href="mailto:<?= e((string) $data['email']) ?>" style="color:#b75316;"><?= e((string) $data['email']) ?></a>
                        </p>
                        <p style="margin:0 0 12px 0;"><strong>Phone:</strong><br><?= $data['phone'] !== '' ? e((string) $data['phone']) : '&mdash;' ?></p>
                        <p style="margin:0 0 12px 0;"><strong>Service:</strong><br><?= e((string) $data['service']) ?></p>
                        <p style="margin:0;"><strong>Message:</strong><br><?= nl2br(e((string) $data['message'])) ?></p>
                    </td>
                </tr>
                <tr>
                    <td style="padding:16px 28px;border-top:1px solid #e5e5e5;font-size:12px;color:#525252;">
                        Sent from the contact form at morpixdigital.com. Reply to this email to respond to the sender.
                    </td>
                </tr>
            </table>
        </td>
    </tr>
</table>
</body>
</html>