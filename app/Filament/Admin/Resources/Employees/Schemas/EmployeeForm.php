<?php

namespace App\Filament\Admin\Resources\Employees\Schemas;

use App\Models\Employee;
use App\Models\Position;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;

class EmployeeForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('full_name')
                    ->required(),
                TextInput::make('email')
                    ->label('Email address')
                    ->email(),
                TextInput::make('phone')
                    ->tel(),
                Textarea::make('emergency_contact')
                    ->columnSpanFull(),
                FileUpload::make('photo_path')
                    ->image()
                    ->directory('employee-photos')
                    ->imageResizeMode('cover'),
                Select::make('department_id')
                    ->relationship('department', 'name')
                    ->label('Department')
                    ->searchable()
                    ->preload()
                    ->live()
                    ->createOptionForm([
                        TextInput::make('name')
                            ->label('Department name')
                            ->required()
                            ->unique(),
                    ])
                    ->placeholder('No department'),
                Select::make('position_id')
                    ->relationship('position', 'name', modifyQueryUsing: function ($query, Get $get) {
                        $departmentId = $get('department_id');

                        if ($departmentId) {
                            $query->where('department_id', $departmentId);
                        } else {
                            $query->whereRaw('1 = 0');
                        }
                    })
                    ->label('Position')
                    ->searchable()
                    ->preload()
                    ->createOptionForm([
                        TextInput::make('name')
                            ->label('Position title')
                            ->required()
                            ->unique(),
                    ])
                    ->createOptionUsing(function (array $data, Get $get) {
                        $departmentId = $get('department_id');

                        return Position::create([
                            'name' => $data['name'],
                            'department_id' => $departmentId,
                        ])->getKey();
                    })
                    ->placeholder('No position'),
                Select::make('manager_id')
                    ->relationship('manager', 'full_name', modifyQueryUsing: fn ($query) => $query->active())
                    ->searchable()
                    ->preload()
                    ->placeholder('No manager'),
                DatePicker::make('hire_date'),
                Select::make('employment_status')
                    ->options([
                        Employee::STATUS_ACTIVE => 'Active',
                        Employee::STATUS_ON_LEAVE => 'On Leave',
                        Employee::STATUS_TERMINATED => 'Terminated',
                    ])
                    ->default(Employee::STATUS_ACTIVE)
                    ->required(),
                Select::make('user_id')
                    ->relationship('user', 'name')
                    ->label('Linked login account')
                    ->helperText('Admin-only: links this employee to their login account.')
                    ->visible(fn () => auth()->user()?->hasRole('admin')),
            ]);
    }
}
