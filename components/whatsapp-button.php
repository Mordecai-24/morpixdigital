<a href="<?= e(whatsapp_url((string) config('contact.whatsapp_message'))) ?>"
   class="whatsapp-float"
   target="_blank"
   rel="noopener noreferrer"
   aria-label="Chat with <?= e((string) config('site.name')) ?> on WhatsApp">
    <?= icon('whatsapp', 'h-7 w-7') ?>
</a>