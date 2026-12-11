<?php
namespace App\Services;
use App\Models\{Import,Formateur};
use Illuminate\Support\Facades\{DB,Validator};
use Illuminate\Validation\Rule;

class ImportService
{
    public function confirm(int $id, int $userId): void
    {
        DB::transaction(function () use ($id,$userId) {
            $import=Import::where('user_id',$userId)->lockForUpdate()->findOrFail($id);
            abort_unless($import->statut==='a_confirmer',409,'Import déjà traité.');
            $rows=$import->resultat['donnees_nettoyees'];
            Validator::make(['rows'=>$rows],[
                'rows'=>'required|array|min:1|max:200',
                'rows.*.nom'=>'required|string|max:255','rows.*.prenom'=>'required|string|max:255',
                'rows.*.email'=>['required','email','distinct',Rule::unique('formateurs','email')],
                'rows.*.matricule'=>['required','string','max:255','distinct',Rule::unique('formateurs','matricule')],
                'rows.*.specialite'=>'required|string|max:255','rows.*.telephone'=>'nullable|string|max:40',
                'rows.*.max_heures_semaine'=>'required|integer|between:1,48','rows.*.actif'=>'required|boolean',
            ])->validate();
            foreach ($rows as $row) Formateur::create(array_intersect_key($row,array_flip((new Formateur)->getFillable())));
            $import->update(['statut'=>'importe']);
        });
    }
}
