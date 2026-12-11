<?php
namespace App\Services;

use App\Models\{Formateur,Classe,Salle,Matiere,Creneau,Cours,Contrainte,Besoin};

class ContextService
{
    public function forWeek(string $week): array
    {
        return [
            'semaine'=>$week,
            'formateurs'=>Formateur::where('actif',true)->get(['id','nom','prenom','specialite','max_heures_semaine','actif'])->toArray(),
            'classes'=>Classe::all()->toArray(), 'salles'=>Salle::all()->toArray(),
            'matieres'=>Matiere::all()->toArray(), 'creneaux'=>Creneau::all()->toArray(),
            'cours'=>Cours::with(['formateur:id,nom,prenom','classe','matiere','salle','creneau'])->whereDate('semaine',$week)->get()->toArray(),
            'contraintes'=>Contrainte::all()->toArray(), 'besoins'=>Besoin::all()->toArray(),
        ];
    }
}
