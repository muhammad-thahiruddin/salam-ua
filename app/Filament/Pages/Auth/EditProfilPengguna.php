<?php

namespace App\Filament\Pages\Auth;

use Filament\Auth\Pages\EditProfile;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Schema;

class EditProfilPengguna extends EditProfile
{
    public static function getLabel(): string
    {
        return 'Profil & Ganti Kata Sandi';
    }

    public function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                $this->getNameFormComponent()->label('Nama Lengkap'),
                $this->getEmailFormComponent()->label('Alamat Email'),
                TextInput::make('nidn')
                    ->label('NIDN / NIP')
                    ->maxLength(30),
                TextInput::make('no_wa')
                    ->label('Nomor WhatsApp (Notifikasi PTK & SK)')
                    ->placeholder('Contoh: 6281234567890')
                    ->tel()
                    ->maxLength(30),
                $this->getPasswordFormComponent()->label('Kata Sandi Baru'),
                $this->getPasswordConfirmationFormComponent()->label('Konfirmasi Kata Sandi Baru'),
                $this->getCurrentPasswordFormComponent()->label('Kata Sandi Saat Ini'),
            ]);
    }
}
