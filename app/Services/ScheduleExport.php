<?php
namespace App\Services;
use App\Models\Cours;
use Maatwebsite\Excel\Concerns\{FromCollection,WithHeadings,WithMapping,WithCustomValueBinder};
use PhpOffice\PhpSpreadsheet\Cell\{StringValueBinder,Cell,DataType};
class ScheduleExport extends StringValueBinder implements FromCollection, WithHeadings, WithMapping, WithCustomValueBinder
{
    public function __construct(private string $week) {}
    public function collection() { return Cours::with(['formateur','classe','matiere','salle','creneau'])->whereDate('semaine',$this->week)->get(); }
    public function headings(): array { return ['Semaine','Jour','Début','Fin','Formateur','Classe','Matière','Salle']; }
    public function map($course): array
    {
        return [$this->week,$course->creneau->jour,$course->creneau->heure_debut,$course->creneau->heure_fin,$course->formateur->nom.' '.$course->formateur->prenom,$course->classe->nom,$course->matiere->nom,$course->salle->nom];
    }
    // Force les valeurs en texte : empêche les formules Excel injectées dans un libellé.
    public function bindValue(Cell $cell, $value): bool { $cell->setValueExplicit((string)$value,DataType::TYPE_STRING); return true; }
}
