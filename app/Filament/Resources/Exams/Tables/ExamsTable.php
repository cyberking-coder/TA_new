<?php

namespace App\Filament\Resources\Exams\Tables;

use App\Mail\ResultPublishedMail;
use App\Models\Exam;
use App\Models\ResultRegistration;
use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;

class ExamsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('name')->searchable()->sortable(),
                TextColumn::make('short_code')->searchable()->toggleable(),
                TextColumn::make('status')
                    ->badge()
                    ->colors([
                        'gray'    => Exam::STATUS_DRAFT,
                        'success' => Exam::STATUS_PUBLISHED,
                        'warning' => Exam::STATUS_UNPUBLISHED,
                    ])
                    ->sortable(),
                TextColumn::make('result_registrations_count')
                    ->counts('resultRegistrations')
                    ->label('Registrations')
                    ->sortable(),
                TextColumn::make('published_at')->dateTime()->sortable()->toggleable(),
                TextColumn::make('updated_at')->dateTime()->sortable()->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                SelectFilter::make('status')->options([
                    Exam::STATUS_DRAFT       => 'Draft',
                    Exam::STATUS_PUBLISHED   => 'Published',
                    Exam::STATUS_UNPUBLISHED => 'Unpublished',
                ]),
            ])
            ->recordActions([
                ActionGroup::make([
                    EditAction::make(),

                    Action::make('publish')
                        ->label('Publish')
                        ->icon('heroicon-o-eye')
                        ->color('success')
                        ->visible(fn (Exam $r) => $r->status !== Exam::STATUS_PUBLISHED)
                        ->requiresConfirmation()
                        ->action(function (Exam $r) {
                            $r->update(['status' => Exam::STATUS_PUBLISHED]);
                            Notification::make()->title('Exam published')->success()->send();
                        }),

                    Action::make('unpublish')
                        ->label('Unpublish')
                        ->icon('heroicon-o-eye-slash')
                        ->color('warning')
                        ->visible(fn (Exam $r) => $r->status === Exam::STATUS_PUBLISHED)
                        ->requiresConfirmation()
                        ->action(function (Exam $r) {
                            $r->update(['status' => Exam::STATUS_UNPUBLISHED]);
                            Notification::make()->title('Exam unpublished')->warning()->send();
                        }),

                    Action::make('mark_draft')
                        ->label('Mark as draft')
                        ->icon('heroicon-o-document')
                        ->color('gray')
                        ->visible(fn (Exam $r) => $r->status !== Exam::STATUS_DRAFT)
                        ->requiresConfirmation()
                        ->action(function (Exam $r) {
                            $r->update(['status' => Exam::STATUS_DRAFT]);
                            Notification::make()->title('Exam moved to draft')->send();
                        }),

                    Action::make('notify_result')
                        ->label('Notify registrants — result published')
                        ->icon('heroicon-o-envelope')
                        ->color('primary')
                        ->requiresConfirmation()
                        ->modalHeading(fn (Exam $r) => "Email all {$r->resultRegistrations()->count()} registrants for {$r->name}?")
                        ->modalDescription('Every registrant for this examination will receive an email with their roll number and (optionally) a link to the result page or a short message from you.')
                        ->modalSubmitActionLabel('Send emails')
                        ->schema([
                            TextInput::make('result_url')
                                ->label('Result URL (optional)')
                                ->url()
                                ->placeholder('https://joinindianarmy.nic.in/results/...')
                                ->helperText('If set, a button linking here is included in the email.'),
                            Textarea::make('custom_message')
                                ->label('Extra message (optional)')
                                ->rows(4)
                                ->maxLength(1000)
                                ->placeholder('e.g. Cut-off marks are listed on the Join Indian Army portal under the Results tab.')
                                ->helperText('Shown above the result button. Plain text, line breaks preserved.'),
                        ])
                        ->action(function (Exam $r, array $data) {
                            $registrations = $r->resultRegistrations()->get();
                            if ($registrations->isEmpty()) {
                                Notification::make()
                                    ->title('No registrants to notify')
                                    ->body("No one has registered for \"{$r->name}\" yet.")
                                    ->warning()
                                    ->send();
                                return;
                            }
                            $sent = 0;
                            $failed = 0;

                            foreach ($registrations as $reg) {
                                if (empty($reg->email)) { continue; }
                                try {
                                    Mail::to($reg->email)->send(new ResultPublishedMail(
                                        name: $reg->name ?? '',
                                        examName: $r->name,
                                        rollNumber: $reg->roll_number,
                                        resultUrl: $data['result_url'] ?? null,
                                        customMessage: $data['custom_message'] ?? null,
                                    ));
                                    $sent++;
                                } catch (\Throwable $e) {
                                    $failed++;
                                    Log::warning('result-published mail failed', [
                                        'email' => $reg->email,
                                        'exam' => $r->name,
                                        'error' => $e->getMessage(),
                                    ]);
                                }
                            }

                            \App\Models\ExportLog::create([
                                'actor_id'     => auth()->id(),
                                'module'       => 'result_notifications',
                                'filters_json' => [
                                    'action' => 'send_result_notification',
                                    'exam_id' => $r->id,
                                    'has_url' => ! empty($data['result_url']),
                                    'has_message' => ! empty($data['custom_message']),
                                ],
                                'row_count'    => $sent,
                            ]);

                            Notification::make()
                                ->title("Emails sent: {$sent}".($failed ? " ({$failed} failed)" : ''))
                                ->body("Result notification for \"{$r->name}\" was sent to {$sent} registrant(s).")
                                ->success()
                                ->send();
                        }),

                    Action::make('delete_all_registrations')
                        ->label('Delete ALL registrations')
                        ->icon('heroicon-o-trash')
                        ->color('danger')
                        ->requiresConfirmation()
                        ->modalHeading('Delete every registration for this exam?')
                        ->modalDescription(fn (Exam $r) => 'This removes all '.$r->resultRegistrations()->count().' registration(s) for "'.$r->name.'". The exam itself is kept. This cannot be undone.')
                        ->modalSubmitActionLabel('Delete registrations')
                        ->action(function (Exam $r) {
                            $n = $r->resultRegistrations()->delete();
                            // Audit trail: write to the existing export_logs table.
                            \App\Models\ExportLog::create([
                                'actor_id'    => auth()->id(),
                                'module'      => 'result_registrations',
                                'filters_json'=> ['action' => 'bulk_delete_by_exam', 'exam_id' => $r->id],
                                'row_count'   => $n,
                            ]);
                            Notification::make()
                                ->title($n.' registration(s) deleted for "'.$r->name.'"')
                                ->success()
                                ->send();
                        }),
                ])->label('Actions'),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
            ]);
    }
}
