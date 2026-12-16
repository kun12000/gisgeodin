<?php

namespace App\Filament\Pages\Auth;

use Filament\Forms\Form;
use Filament\Forms\Components\TextInput;
use Filament\Pages\Auth\Login as BaseLogin;
use Illuminate\Contracts\Support\Htmlable;

class CustomLogin extends BaseLogin
{
    protected static string $view = 'filament.pages.auth.custom-login';

    public function getTitle(): string | Htmlable
    {
        return 'Sign In | GEODIN GIS';
    }

    public function form(Form $form): Form
    {
        return $form
            ->schema([
                TextInput::make('email')
                    ->label('EMAIL')
                    ->email()
                    ->required()
                    ->placeholder('name@company.com')
                    ->prefixIcon('heroicon-m-envelope')
                    ->extraInputAttributes(['class' => 'geodin-input']),

                TextInput::make('password')
                    ->label('PASSWORD')
                    ->password()
                    ->required()
                     ->placeholder('password')
                    ->prefixIcon('heroicon-m-lock-closed')
                    ->extraInputAttributes(['class' => 'geodin-input']),
            ]);
    }

    protected function getFormActions(): array
    {
        return []; // Kita mengosongkan action bawaan karena tombol ada di file Blade
    }
}