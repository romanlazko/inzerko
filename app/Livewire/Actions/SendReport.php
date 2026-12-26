<?php

namespace App\Livewire\Actions;

use Livewire\Attributes\Locked;
use App\Models\Announcement;
use App\Models\ReportOption;
use Livewire\Component;
use Filament\Actions\Action;
use Filament\Actions\Concerns\InteractsWithActions;
use Filament\Actions\Contracts\HasActions;
use Filament\Forms\Concerns\InteractsWithForms;
use Filament\Forms\Contracts\HasForms;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\ToggleButtons;

class SendReport extends Component implements HasForms, HasActions
{
    use InteractsWithActions;
    use InteractsWithForms;

    #[Locked]
    public ?int $announcement_id = null;

    public function render()
    {
        $actions = [
            'sendReport',
        ];

        return view('livewire.layouts.actions', compact('actions'));
    }

    public function sendReport()
    {
        if (! $announcement = Announcement::find($this->announcement_id)) {
            return Action::make('sendReport')
                ->hidden()
                ->extraAttributes([
                    'class' => 'hidden',
                ]);
        }

        $action = Action::make('sendReport')
            ->hiddenLabel()
            ->icon('heroicon-o-exclamation-triangle')
            ->color('warning')
            ->link()
            ->modalWidth('xl');

        if (auth()->guest()) {
            return $action
                ->requiresConfirmation()
                ->modalHeading(__('livewire.should_be_loggined'))
                ->modalDescription('')
                ->extraModalFooterActions([
                    Action::make('login')
                        ->label(__('livewire.login'))
                        ->color('primary')
                        ->action(fn () => redirect(route('login')))
                ])
                ->modalSubmitAction(false)
                ->modalCancelAction(false);
        }

        if (auth()->user()->isBanned()) {
            return $action
                ->action(fn () => redirect(route('profile.banned')));
        }

        if ($announcement->user->id == auth()->id()) {
            return $action
                ->modalHeading(__('livewire.you_cant_report_yourself'))
                ->requiresConfirmation()
                ->modalDescription('')
                ->modalSubmitAction(false);
        }

        return $action
            ->modalHeading(__('livewire.report'))
            ->modalHeading(false)
            ->form([
                ToggleButtons::make('report_option_id')
                    ->hiddenLabel()
                    ->label(__('livewire.labels.report_reason'))
                    ->required()
                    ->options(ReportOption::where('is_active', true)->orderBy('order_number')->get()->pluck('name', 'id')),
                Textarea::make('descpirtion')
                    ->hiddenLabel()
                    ->placeholder(__('livewire.placeholders.report_description'))
                    ->required()
                    ->rules(['max:255'])
                    ->rows(5),
            ])
            ->action(function (array $data) use ($announcement) {
                $announcement->reports()->create([
                    'reporter_id' => auth()->user()->id,
                    'report_option_id' => $data['report_option_id'],
                    'description' => $data['descpirtion'],
                ]);
            });
    }
}