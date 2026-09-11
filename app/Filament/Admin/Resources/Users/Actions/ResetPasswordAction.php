<?php

namespace App\Filament\Admin\Resources\Users\Actions;

use App\Models\User;
use Filament\Actions\Action;
use Filament\Notifications\Notification;

class ResetPasswordAction extends Action
{
    /**
     * The password every reset restores the account to.
     */
    public const DEFAULT_PASSWORD = 'Hris2026!';

    public static function getDefaultName(): ?string
    {
        return 'resetPassword';
    }

    protected function setUp(): void
    {
        parent::setUp();

        $this->label('Reset Password')
            ->icon('heroicon-o-key')
            ->color('warning')
            ->requiresConfirmation()
            ->modalHeading('Reset password')
            ->modalDescription('The account password will be replaced with the standard HRIS default. The user should change it after signing in.')
            ->modalSubmitActionLabel('Reset password')
            ->action(function (User $record): void {
                // The model's `hashed` cast takes care of hashing the plain value.
                $record->update(['password' => self::DEFAULT_PASSWORD]);

                Notification::make()
                    ->success()
                    ->icon('heroicon-o-key')
                    ->title('Password reset')
                    ->body("The password for {$record->name} ({$record->email}) has been reset to ".self::DEFAULT_PASSWORD.'.')
                    ->send();
            });
    }
}
