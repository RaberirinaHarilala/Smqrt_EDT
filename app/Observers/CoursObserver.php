<?php
namespace App\Observers;
use App\Models\{Cours,User};
use App\Notifications\CourseChanged;
use Illuminate\Support\Facades\Notification;

class CoursObserver
{
    public function created(Cours $course): void { $this->notify($course,'Cours ajouté'); }
    public function updated(Cours $course): void { $this->notify($course,'Cours modifié'); }
    public function deleted(Cours $course): void { $this->notify($course,'Cours supprimé'); }
    private function notify(Cours $course,string $title): void
    {
        // Notification déterministe : disponible même sans clé OpenAI.
        $course->loadMissing(['formateur','classe','matiere','creneau']);
        $email=$course->formateur->email;
        $recipients=User::where('is_admin',true)->orWhere('email',$email)->get();
        Notification::send($recipients,new CourseChanged([
            'titre'=>$title,'message'=>$course->matiere->nom.' · '.$course->classe->nom.' · '.$course->creneau->jour.' '.substr($course->creneau->heure_debut,0,5),
            'cours_id'=>$course->id,'semaine'=>$course->semaine->toDateString(),
        ]));
    }
}
