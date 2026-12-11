<?php
namespace App\Services;
use App\Models\{AiTask,Cours,Contrainte,Formateur};
use Illuminate\Support\Facades\{DB,Validator};

class AssistantActionService
{
    public function apply(int $taskId,int $userId): void
    {
        DB::transaction(function () use ($taskId,$userId) {
            $task=AiTask::where('user_id',$userId)->lockForUpdate()->findOrFail($taskId);
            abort_unless($task->statut==='termine' && ($task->resultat['possible'] ?? true),409,'Proposition non applicable.');
            if ($task->cas==='generateur') {
                app(ScheduleService::class)->publish($task->entree['semaine'],$task->resultat['edt_propose']);
            } else {
                abort_unless($task->cas==='assistant',422);
                Formateur::orderBy('id')->lockForUpdate()->get();
                foreach ($task->resultat['actions'] as $action) {
                    if ($action['type']==='deplacer_cours') {
                        $data=Validator::make($action,['cours_id'=>'required|integer|exists:cours,id','creneau_id'=>'required|integer|exists:creneaux,id','salle_id'=>'nullable|integer|exists:salles,id'])->validate();
                        $course=Cours::whereDate('semaine',$task->entree['semaine'])->findOrFail($data['cours_id']);
                        app(ScheduleService::class)->move($course,array_filter(array_intersect_key($data,array_flip(['creneau_id','salle_id'])),fn($value)=>$value!==null));
                    } else {
                        $data=Validator::make($action,[
                            'type_contrainte'=>'required|in:preferer,eviter,interdire,obliger',
                            'formateur_id'=>'nullable|integer|exists:formateurs,id','classe_id'=>'nullable|integer|exists:classes,id',
                            'jour'=>'nullable|in:'.implode(',',config('smart-edt.days')),'creneau_id'=>'nullable|integer|exists:creneaux,id',
                            'description'=>'required|string|max:2000','priorite'=>'required|integer|between:1,10',
                        ])->validate();
                        $data['type']=$data['type_contrainte']; $data['creneau']=$data['creneau_id'] ?? null;
                        unset($data['type_contrainte'],$data['creneau_id']); Contrainte::create($data);
                    }
                }
                $conflicts=app(ScheduleService::class)->conflicts($task->entree['semaine']);
                if ($conflicts) throw \Illuminate\Validation\ValidationException::withMessages(['actions'=>'Ces actions créeraient un conflit. Aucune modification enregistrée.']);
            }
            $task->update(['statut'=>'applique']);
        });
    }
}
