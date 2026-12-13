<?php

namespace MyTraceLight\Laravel\Tests\Features;

use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Notification;
use MyTraceLight\Laravel\Tests\TestCase;
use MyTraceLight\Tracing\Span;
use MyTraceLight\Tracing\SpanStatus;

class NotificationsIntegrationTest extends TestCase
{
    protected $defaultSetupConfig = [
        'mytracelight.tracing.views' => false,
    ];

    public function testSpanIsRecorded(): void
    {
        $span = $this->sendNotificationAndRetrieveSpan();

        $this->assertEquals('mail', $span->getDescription());
        $this->assertEquals('mail', $span->getData()['channel']);
        $this->assertEquals('notification.send', $span->getOp());
        $this->assertEquals(SpanStatus::ok(), $span->getStatus());
    }

    public function testSpanIsNotRecordedWhenDisabled(): void
    {
        $this->resetApplicationWithConfig([
            'mytracelight.tracing.notifications.enabled' => false,
        ]);

        $this->sendNotificationAndExpectNoSpan();
    }

    public function testBreadcrumbIsRecorded(): void
    {
        $this->sendTestNotification();

        $this->assertCount(1, $this->getCurrentMyTraceLightBreadcrumbs());

        $breadcrumb = $this->getLastMyTraceLightBreadcrumb();

        $this->assertEquals('notification.sent', $breadcrumb->getCategory());
    }

    public function testBreadcrumbIsNotRecordedWhenDisabled(): void
    {
        $this->resetApplicationWithConfig([
            'mytracelight.breadcrumbs.notifications.enabled' => false,
        ]);

        $this->sendTestNotification();

        $this->assertCount(0, $this->getCurrentMyTraceLightBreadcrumbs());
    }

    private function sendTestNotification(): void
    {
        // We fake the mail so that no actual email is sent but the notification is still sent with all it's events
        Mail::fake();

        Notification::route('mail', 'mytracelight@example.com')->notifyNow(new NotificationsIntegrationTestNotification);
    }

    private function sendNotificationAndRetrieveSpan(): Span
    {
        $transaction = $this->startTransaction();

        $this->sendTestNotification();

        $spans = $transaction->getSpanRecorder()->getSpans();

        $this->assertCount(2, $spans);

        return $spans[1];
    }

    private function sendNotificationAndExpectNoSpan(): void
    {
        $transaction = $this->startTransaction();

        $this->sendTestNotification();

        $spans = $transaction->getSpanRecorder()->getSpans();

        $this->assertCount(1, $spans);
    }
}

class NotificationsIntegrationTestNotification extends \Illuminate\Notifications\Notification
{
    public function via($notifiable)
    {
        return ['mail'];
    }

    public function toMail($notifiable)
    {
        return new \Illuminate\Notifications\Messages\MailMessage;
    }
}
