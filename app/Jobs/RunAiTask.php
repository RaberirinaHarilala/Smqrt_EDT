<?php
namespace App\Jobs;

use App\Models\AiTask;
use App\Services\{AIService,ContextService,ScheduleService};
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Throwable;

class RunAiTask implements ShouldQueue
{
    use Queueable;
    public int $tries=1;
    public int $timeout=180;
    public function __construct(public int $taskId) {}
    public function handle(AIService $ai, ContextService $context, ScheduleService $scheduler): void
    {
        $task=AiTask::findOrFail($this->taskId);
        if ($task->statut!=='en_attente') return;
        $task->update(['statut'=>'en_cours']);
        try {
            $input=$task->entree; $week=$input['semaine']; $userId=$task->user_id;
            $data=$context->forWeek($week);
            $result=match($task->cas) {
                'generation'=>$scheduler->generate($week),
                'assistant'=>$ai->assistantChat($input['message'],$data,$userId),
                'optimiseur'=>$ai->optimiserEDT($data,$userId),
                'generateur'=>$ai->genererEDTParIA($data['contraintes'],$data,$data['besoins'],$userId),
                'conflit'=>$ai->expliquerConflit($scheduler->conflicts($week)[$input['index']] ?? ['raison'=>'Ce conflit n’existe plus.'],$userId),
                'chatbot'=>$ai->chatbotFAQ($input['message'],array_values(array_filter($data['cours'],fn($row)=>$row['formateur_id']==$input['formateur_id'])),$userId),
                default=>throw new \InvalidArgumentException('Cas non pris en charge.'),
            };
            $task->update(['statut'=>'termine','resultat'=>$result]);
        } catch (Throwable $error) {
            report($error);
            $message=$error instanceof \Illuminate\Validation\ValidationException ? implode(' ', $error->validator->errors()->all()) : 'Le traitement a échoué. Vérifiez la configuration et les journaux serveur.';
            $task->update(['statut'=>'erreur','erreur'=>$message]);
        }
    }
    public function failed(?Throwable $exception): void
    {
        AiTask::whereKey($this->taskId)->update(['statut'=>'erreur','erreur'=>'Traitement interrompu ou délai dépassé.']);
    }
}
