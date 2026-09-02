<?php

namespace App\Filament\Admin\Resources\Positions\Schemas;

use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Illuminate\Validation\Rule;

class PositionForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Select::make('department_id')
                    ->relationship('department', 'name')
                    ->label('Department')
                    ->searchable()
                    ->preload()
                    ->required(),
                TextInput::make('name')
                    ->label('Position title')
                    ->required()
                    ->maxLength(255)
                    ->unique(
                        modifyRuleUsing: function (Rule $rule, Get $get) {
                            $departmentId = $get('department_id');

                            if ($departmentId) {
                                $rule->where('department_id', $departmentId);
                            }

                            return $rule;
                        },
                    ),
            ]);
    }
}
