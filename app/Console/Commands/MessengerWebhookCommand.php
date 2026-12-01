<?php

namespace App\Console\Commands;

use App\Enums\MessengerProvider;
use App\Services\Messenger\Contracts\BotServiceInterface;
use App\Services\Messenger\Exceptions\BotApiException;
use App\Services\Messenger\MessengerManager;
use Illuminate\Console\Command;

class MessengerWebhookCommand extends Command
{
    protected $signature = 'messenger:webhook
        {action : set (ثبت) | delete (حذف) | info (نمایش وضعیت)}
        {provider=all : telegram | bale | all}';

    protected $description = 'ثبت، حذف یا بررسی Webhook ربات‌های تلگرام و بله';

    public function handle(MessengerManager $manager): int
    {
        $action = (string) $this->argument('action');

        if (! in_array($action, ['set', 'delete', 'info'], true)) {
            $this->error('action باید یکی از set، delete یا info باشد.');

            return self::INVALID;
        }

        $providers = $this->resolveProviders();

        if ($providers === null) {
            $this->error('provider باید telegram، bale یا all باشد.');

            return self::INVALID;
        }

        $failed = false;

        foreach ($providers as $provider) {
            $service = $manager->service($provider);

            if (! $service->isConfigured()) {
                $this->warn("{$provider->label()}: تنظیمات .env (توکن، نام کاربری، secret) کامل نیست؛ رد شد.");
                $failed = true;

                continue;
            }

            try {
                match ($action) {
                    'set' => $this->setWebhook($provider, $service),
                    'delete' => $this->deleteWebhook($provider, $service),
                    'info' => $this->showInfo($provider, $service),
                };
            } catch (BotApiException $e) {
                $this->error("{$provider->label()}: {$e->getMessage()}");
                $failed = true;
            }
        }

        return $failed ? self::FAILURE : self::SUCCESS;
    }

    /** @return list<MessengerProvider>|null */
    private function resolveProviders(): ?array
    {
        $name = (string) $this->argument('provider');

        if ($name === 'all') {
            return MessengerProvider::cases();
        }

        $provider = MessengerProvider::tryFrom($name);

        return $provider ? [$provider] : null;
    }

    private function setWebhook(MessengerProvider $provider, BotServiceInterface $service): void
    {
        $service->setWebhook();

        $this->info("{$provider->label()}: Webhook ثبت شد → " . $this->mask($service->webhookUrl()));
    }

    private function deleteWebhook(MessengerProvider $provider, BotServiceInterface $service): void
    {
        $service->deleteWebhook();

        $this->info("{$provider->label()}: Webhook حذف شد.");
    }

    private function showInfo(MessengerProvider $provider, BotServiceInterface $service): void
    {
        $info = $service->webhookInfo();
        $url = (string) ($info['url'] ?? '');

        $this->line("{$provider->label()}:");
        $this->line('  آدرس ثبت‌شده: ' . ($url === '' ? '— (ثبت نشده)' : $this->mask($url)));
        $this->line('  آدرس مورد انتظار: ' . $this->mask($service->webhookUrl()));
        $this->line('  Update های در صف: ' . ($info['pending_update_count'] ?? '—'));

        if (! empty($info['last_error_message'])) {
            $this->warn('  آخرین خطا: ' . $info['last_error_message']);
        }
    }

    /** secret آدرس Webhook نباید توی خروجی ترمینال/لاگ دیده بشه */
    private function mask(string $url): string
    {
        return preg_replace('#(/webhooks/[a-z]+/)[^/?]+#', '$1********', $url) ?? $url;
    }
}
