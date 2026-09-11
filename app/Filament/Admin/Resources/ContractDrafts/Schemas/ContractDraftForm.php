<?php

namespace App\Filament\Admin\Resources\ContractDrafts\Schemas;

use App\Models\ContractDraft;
use App\Models\Department;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;
use Illuminate\Support\Carbon;

class ContractDraftForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Contract')
                    ->columnSpanFull()
                    ->schema([
                        TextInput::make('nomor')
                            ->label('Contract number')
                            ->required()
                            ->unique(ignoreRecord: true)
                            ->placeholder('017/PKWT/MJG/IX/2026')
                            ->helperText('Unique. The same contract number can never be issued twice.'),
                        Select::make('work_pattern')
                            ->label('Work pattern')
                            ->options(ContractDraft::WORK_PATTERNS)
                            ->default(ContractDraft::WORK_PATTERN_5_DAY)
                            ->required()
                            ->live()
                            ->helperText('Selects which Pasal 4 (working hours) variant is used.'),
                    ])
                    ->columns(2),

                Section::make('Candidate')
                    ->description('The person the contract is for. They do not need to exist in the employee directory yet.')
                    ->columnSpanFull()
                    ->schema([
                        TextInput::make('full_name')
                            ->label('Full name')
                            ->required()
                            ->columnSpanFull(),
                        TextInput::make('birth_place')
                            ->label('Place of birth')
                            ->required(),
                        DatePicker::make('birth_date')
                            ->label('Date of birth')
                            ->required()
                            ->native()
                            ->displayFormat('d F Y'),
                        Select::make('gender')
                            ->required()
                            ->options(['Laki-laki' => 'Laki-laki', 'Perempuan' => 'Perempuan'])
                            ->native(),
                        TextInput::make('ktp_number')
                            ->label('NIK (KTP)')
                            ->required()
                            ->length(16)
                            ->helperText('16-digit national ID number from the KTP.'),
                        Textarea::make('address')
                            ->required()
                            ->rows(3)
                            ->columnSpanFull(),
                    ])
                    ->columns(2),

                Section::make('Position')
                    ->schema([
                        TextInput::make('position_name')
                            ->label('Jabatan (position)')
                            ->required(),
                        Select::make('department_name')
                            ->label('Departemen (department)')
                            ->options(fn (): array => Department::query()
                                ->orderBy('name')
                                ->pluck('name', 'name')
                                ->all())
                            ->in(fn (): array => Department::query()->pluck('name')->all())
                            ->searchable()
                            ->required(),
                    ])
                    ->columns(2),

                Section::make('Term')
                    ->schema([
                        TextInput::make('duration_months')
                            ->label('Duration (months)')
                            ->required()
                            ->numeric()
                            ->minValue(1)
                            ->maxValue(60)
                            ->default(6)
                            ->live(onBlur: true),
                        DatePicker::make('start_date')
                            ->label('Start date')
                            ->required()
                            ->native()
                            ->displayFormat('d F Y')
                            ->live()
                            ->afterStateUpdated(fn (Set $set, Get $get, ?string $state) => self::syncEndDate($set, $get, $state)),
                        DatePicker::make('end_date')
                            ->label('End date')
                            ->required()
                            ->native()
                            ->displayFormat('d F Y')
                            ->helperText('Derived as start date + duration − 1 day. Adjust if the contract says otherwise.'),
                    ])
                    ->columns(3),
            ]);
    }

    /**
     * Keep the end date in step with the term. Both reference contracts run
     * 14 Sep 2026 -> 13 Mar 2027 for 6 months, i.e. the last day before the
     * anniversary rather than the anniversary itself.
     */
    private static function syncEndDate(Set $set, Get $get, ?string $start): void
    {
        $months = (int) $get('duration_months');

        if (! filled($start) || $months < 1) {
            return;
        }

        $set('end_date', Carbon::parse($start)
            ->addMonthsNoOverflow($months)
            ->subDay()
            ->toDateString());
    }
}
