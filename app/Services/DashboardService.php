<?php
namespace App\Services;
use App\Models\{Formateur,Cours,Salle,Creneau};

class DashboardService
{
    public function stats(string $week): array
    {
        $slots=Creneau::all(); $available=0;
        // Union des intervalles pour ne pas compter deux fois les créneaux chevauchants.
        foreach ($slots->groupBy('jour') as $day) {
            $end=0;
            foreach ($day->sortBy('heure_debut') as $slot) {
                $start=ScheduleService::minutes($slot->heure_debut); $finish=min(1080,ScheduleService::minutes($slot->heure_fin));
                $available+=max(0,$finish-max($start,$end)); $end=max($end,$finish);
            }
        }
        $courses=Cours::with('creneau')->whereDate('semaine',$week)->get();
        $occupied=0;
        foreach ($courses->groupBy(fn($course)=>$course->salle_id.'-'.$course->creneau->jour) as $group) {
            $end=0;
            foreach ($group->sortBy('creneau.heure_debut') as $course) {
                $start=ScheduleService::minutes($course->creneau->heure_debut); $finish=min(1080,ScheduleService::minutes($course->creneau->heure_fin));
                $occupied+=max(0,$finish-max($start,$end)); $end=max($end,$finish);
            }
        }
        $capacity=$available*Salle::count();
        return ['formateurs'=>Formateur::where('actif',true)->count(),'cours'=>$courses->count(),
            'conflits'=>count(app(ScheduleService::class)->conflicts($week)),
            'occupation'=>$capacity ? round(100*$occupied/$capacity,1) : 0];
    }
}
