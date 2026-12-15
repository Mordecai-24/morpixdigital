<?php /** @var array<string, mixed> $data */ ?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Confirm your subscription</title>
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
                    <td style="padding:28px;font-size:15px;line-height:1.6;">
                        <h1 style="margin:0 0 16px 0;font-size:20px;line-height:1.3;">Please confirm your subscription</h1>
                        <p style="margin:0 0 16px 0;">
                            Thank you for your interest in the <?= e((string) $data['site_name']) ?> newsletter.
                            Please confirm your email address to complete your subscription.
                        </p>
                        <p style="margin:24px 0;">
                            <a href="<?= e((string) $data['confirm_url']) ?>"
                               style="display:inline-block;padding:12px 24px;background-color:#ff741f;color:#111111;font-weight:bold;text-decoration:none;border-radius:6px;">
                                Confirm subscription
                            </a>
                        </p>
                        <p style="margin:0 0 16px 0;font-size:13px;color:#525252;">
                            If the button does not work, copy this link into your browser:<br>
                            <a href="<?= e((string) $data['confirm_url']) ?>" style="color:#b75316;word-break:break-all;"><?= e((string) $data['confirm_url']) ?></a>
                        </p>
                        <p style="margin:0;font-size:13px;color:#525252;">
                            This link expires in 48 hours. If you did not ask to subscribe, you can ignore this email and you will not be subscribed.
                        </p>
                    </td>
                </tr>
            </table>
        </td>
    </tr>
</table>
</body>
</html>