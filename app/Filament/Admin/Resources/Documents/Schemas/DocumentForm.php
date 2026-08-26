<?php

namespace App\Filament\Admin\Resources\Documents\Schemas;

use App\Models\Document;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\TagsInput;
use Filament\Schemas\Schema;

class DocumentForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Select::make('employee_id')
                    ->relationship('employee', 'full_name')
                    ->searchable()
                    ->preload()
                    ->required(),
                TextInput::make('title')
                    ->required(),
                Select::make('type')
                    ->options(Document::TYPES)
                    ->required(),
                TagsInput::make('tags')
                    ->required()
                    ->helperText('At least one tag is required.'),
                FileUpload::make('file')
                    ->label('Upload file')
                    ->disk('documents')
                    ->directory('uploads')
                    ->storeFileNamesIn('original_filename')
                    ->required()
                    ->columnSpanFull(),
            ]);
    }
}
