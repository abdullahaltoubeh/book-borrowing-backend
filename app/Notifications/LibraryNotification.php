<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Notification;
use Illuminate\Queue\SerializesModels;

/**
 * Base class for every in-app notification.
 *
 * The database row stores a stable "kind" plus raw parameters instead of a
 * rendered sentence. NotificationResource translates "notifications.{kind}.*"
 * when the list is read, so the text always follows the reader's current
 * language (Accept-Language), even for old notifications.
 *
 * Implements ShouldQueue so switching QUEUE_CONNECTION away from "sync"
 * moves delivery to a worker without code changes; afterCommit() guarantees
 * a notification is never sent for data that was rolled back.
 */
abstract class LibraryNotification extends Notification implements ShouldQueue
{
    use Queueable, SerializesModels;

    /**
     * Translation key under lang/{locale}/notifications.php.
     */
    abstract public function kind(): string;

    /**
     * Raw values for the translation placeholders and for client navigation
     * (e.g. order_id so the app can open the order screen).
     *
     * @return array<string, scalar|null>
     */
    abstract protected function parameters(): array;

    /**
     * @return list<string>
     */
    public function via(object $notifiable): array
    {
        return config('library.notification_channels');
    }

    /**
     * Stored in notifications.type instead of the PHP class name.
     */
    public function databaseType(object $notifiable): string
    {
        return $this->kind();
    }

    /**
     * @return array{kind: string, params: array<string, scalar|null>}
     */
    public function toArray(object $notifiable): array
    {
        return ['kind' => $this->kind(), 'params' => $this->parameters()];
    }

    /**
     * Must be called by subclasses' constructors.
     */
    protected function deliverAfterCommit(): void
    {
        $this->afterCommit();
    }
}
