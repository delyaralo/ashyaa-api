<?php

namespace App\Filament\Resources\NotificationResource\Pages;

use App\Filament\Resources\NotificationResource;
use App\Models\Notification;
use App\Models\User;
use Filament\Notifications\Notification as FilamentNotification;
use Filament\Resources\Pages\CreateRecord;

class CreateNotification extends CreateRecord
{
    protected static string $resource = NotificationResource::class;

    protected function mutateFormDataBeforeCreate(array $data): array
    {
        return $data;
    }

    protected function afterCreate(): void
    {
        // If no user_id is set, broadcast to all users
        if (empty($this->record->user_id)) {
            $users = User::where('status', 'active')->get();
            $notifications = [];

            foreach ($users as $user) {
                $notifications[] = [
                    'user_id' => $user->id,
                    'type' => $this->record->type,
                    'title' => $this->record->title,
                    'body' => $this->record->body,
                    'data' => json_encode($this->record->data),
                    'created_at' => now(),
                ];
            }

            // Delete the original empty-user notification
            $this->record->delete();

            // Insert broadcast notifications in chunks
            foreach (array_chunk($notifications, 100) as $chunk) {
                Notification::insert($chunk);
            }

            FilamentNotification::make()
                ->title('Broadcast sent!')
                ->body('Notification sent to ' . count($notifications) . ' users.')
                ->success()
                ->send();
        }
    }

    protected function getRedirectUrl(): string
    {
        return $this->getResource()::getUrl('index');
    }
}
