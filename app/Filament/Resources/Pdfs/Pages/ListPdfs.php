<?php

namespace App\Filament\Resources\Pdfs\Pages;

use App\Filament\Resources\Pdfs\PdfResource;
use Filament\Actions\CreateAction;
use App\Models\Pdf;
use Filament\Resources\Pages\ListRecords;
use Filament\Schemas\Components\Tabs\Tab;
use Illuminate\Database\Eloquent\Builder;

class ListPdfs extends ListRecords
{
    protected static string $resource = PdfResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make()
                ->label(fn () => $this->activeTab === Pdf::CATEGORY_STUDY_MATERIAL ? 'Add study material' : 'New PDF')
                ->url(fn () => $this->activeTab === Pdf::CATEGORY_STUDY_MATERIAL
                    ? \App\Filament\Resources\StudyMaterials\StudyMaterialResource::getUrl('create')
                    : PdfResource::getUrl('create', array_filter(['category' => in_array($this->activeTab, array_keys(Pdf::categoryOptions()), true) ? $this->activeTab : null]))),
        ];
    }

    public function getTabs(): array
    {
        $tabs = ['all' => Tab::make('All')->badge(Pdf::query()->count())];
        foreach (Pdf::categoryOptions() as $key => $label) {
            $tabs[$key] = Tab::make(\Illuminate\Support\Str::before($label, ' ('))
                ->badge(Pdf::query()->where('category', $key)->count())
                ->modifyQueryUsing(fn (Builder $query) => $query->where('category', $key));
        }

        return $tabs;
    }
    public function getSubheading(): ?string
    {
        return 'PDF documents uploaded to the site — notifications, syllabi, sample question papers. Attach a PDF to a Page or Notice to show a download button.';
    }
}
