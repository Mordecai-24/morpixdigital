<?php /** @var array<string, mixed> $data */ ?>
NEW WEBSITE INQUIRY
Received: <?= $data['received_at'] ?>


Name: <?= $data['full_name'] ?>

Email: <?= $data['email'] ?>

Phone: <?= $data['phone'] !== '' ? $data['phone'] : '-' ?>

Service: <?= $data['service'] ?>


Message:
<?= $data['message'] ?>


--
Sent from the contact form at morpixdigital.com. Reply to this email to respond to the sender.