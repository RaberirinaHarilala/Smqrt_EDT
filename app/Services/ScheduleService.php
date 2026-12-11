<?php
namespace App\Services;

use App\Models\{Cours,Creneau,Formateur,Classe,Salle,Contrainte,Besoin};
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class ScheduleService
{
    private array $slots;
    private array $trainers;
    private array $rooms;
    private array $classes;
    private array $constraints;

    private function load(): void
    {
        $this->slots = Creneau::all()->keyBy('id')->toArray();
        $this->trainers = Formateur::all()->keyBy('id')->toArray();
        $this->rooms = Salle::all()->keyBy('id')->toArray();
        $this->classes = Classe::all()->keyBy('id')->toArray();
        $this->constraints = Contrainte::orderByDesc('priorite')->get()->toArray();
    }

    public static function minutes(string $time): int
    {
        $parts = explode(':',$time);
        return (int)$parts[0]*60+(int)$parts[1];
    }

    private function duration(array $slot): int
    {
        return self::minutes($slot['heure_fin'])-self::minutes($slot['heure_debut']);
    }

    private function overlap(array $first, array $second): bool
    {
        return $first['jour']===$second['jour'] && self::minutes($first['heure_debut']) < self::minutes($second['heure_fin']) && self::minutes($second['heure_debut']) < self::minutes($first['heure_fin']);
    }

    private function violations(array $candidate, array $placed): array
    {
        $errors = [];
        $slot = $this->slots[$candidate['creneau_id']] ?? null;
        $trainer = $this->trainers[$candidate['formateur_id']] ?? null;
        $room = $this->rooms[$candidate['salle_id']] ?? null;
        $class = $this->classes[$candidate['classe_id']] ?? null;
        if (!$slot || !$trainer || !$room || !$class) return ['Référence manquante.'];
        if (!$trainer['actif']) $errors[] = 'Formateur inactif.';
        if ($room['capacite'] < $class['effectif']) $errors[] = 'Capacité de salle insuffisante.';
        if ($this->duration($slot)<=0 || self::minutes($slot['heure_fin'])>1080) $errors[] = 'Horaire invalide ou après 18h.';
        $daily = $weekly = $this->duration($slot);
        foreach ($placed as $other) {
            $otherSlot = $this->slots[$other['creneau_id']] ?? null;
            if (!$otherSlot) { $errors[] = 'Créneau inconnu.'; continue; }
            if ($other['formateur_id']==$candidate['formateur_id']) {
                $weekly += $this->duration($otherSlot);
                if ($slot['jour']===$otherSlot['jour']) $daily += $this->duration($otherSlot);
            }
            if ($this->overlap($slot,$otherSlot)) {
                foreach (['formateur_id'=>'Formateur','classe_id'=>'Classe','salle_id'=>'Salle'] as $key=>$label) {
                    if ($other[$key]==$candidate[$key]) $errors[] = "$label déjà occupé(e), cours ".($other['id'] ?? 'proposé').'.';
                }
            }
        }
        if ($daily>480) $errors[] = 'Plus de 8h par jour pour le formateur.';
        if ($weekly > $trainer['max_heures_semaine']*60) $errors[] = 'Plafond hebdomadaire du formateur dépassé.';
        foreach ($this->constraints as $constraint) {
            if (!$this->applies($constraint,$candidate)) continue;
            $matches = (!$constraint['jour'] || $constraint['jour']===$slot['jour']) && (!$constraint['creneau'] || $constraint['creneau']==$candidate['creneau_id']);
            if (($constraint['type']==='interdire' && $matches) || ($constraint['type']==='obliger' && !$matches)) $errors[] = $constraint['description'];
        }
        return array_unique($errors);
    }

    private function applies(array $constraint, array $course): bool
    {
        return (!$constraint['formateur_id'] || $constraint['formateur_id']==$course['formateur_id']) && (!$constraint['classe_id'] || $constraint['classe_id']==$course['classe_id']);
    }

    private function penalty(array $course): int
    {
        $score=0; $slot=$this->slots[$course['creneau_id']];
        foreach ($this->constraints as $constraint) {
            if (!$this->applies($constraint,$course)) continue;
            $match=(!$constraint['jour'] || $constraint['jour']===$slot['jour']) && (!$constraint['creneau'] || $constraint['creneau']==$course['creneau_id']);
            if (($constraint['type']==='eviter' && $match) || ($constraint['type']==='preferer' && !$match)) $score+=$constraint['priorite'];
        }
        return $score;
    }

    public function conflicts(string $week): array
    {
        $this->load();
        $rows=Cours::with(['formateur','classe','matiere','salle','creneau'])->whereDate('semaine',$week)->get()->toArray();
        $conflicts=[];
        foreach ($rows as $index=>$row) {
            $others=$rows; unset($others[$index]);
            $errors=$this->violations($row,$others);
            if ($errors) $conflicts[]=['cours'=>$row,'erreurs'=>array_values($errors),'cours_lies'=>array_values(array_filter($others,fn($other)=>$this->overlap($row['creneau'],$other['creneau']) && ($row['formateur_id']===$other['formateur_id'] || $row['classe_id']===$other['classe_id'] || $row['salle_id']===$other['salle_id'])))];
        }
        return $conflicts;
    }

    /** Retour arrière borné : aucun résultat partiel n'est publié en cas d'échec. */
    public function generate(string $week): array
    {
        return DB::transaction(function () use ($week) {
            $this->lock(); $this->load();
            $sessions=[];
            foreach (Besoin::all() as $need) {
                $options=[];
                foreach ($this->slots as $slot) {
                    if ($this->duration($slot)!==$need->duree_minutes) continue;
                    foreach ($this->rooms as $room) {
                        if ($need->type_salle && $room['type']!==$need->type_salle) continue;
                        $course=['formateur_id'=>$need->formateur_id,'classe_id'=>$need->classe_id,'matiere_id'=>$need->matiere_id,'salle_id'=>$room['id'],'creneau_id'=>$slot['id']];
                        if (!$this->violations($course,[])) $options[]=$course;
                    }
                }
                usort($options,fn($a,$b)=>$this->penalty($a)<=>$this->penalty($b));
                for ($i=0;$i<$need->seances;$i++) $sessions[]=$options;
            }
            if (!$sessions) throw ValidationException::withMessages(['generation'=>'Saisissez des besoins pédagogiques avant de générer.']);
            usort($sessions,fn($a,$b)=>count($a)<=>count($b));
            $placed=[]; $nodes=0;
            $search=function(int $index) use (&$search,&$placed,&$nodes,$sessions): bool {
                if (++$nodes>50000) return false;
                if ($index===count($sessions)) return true;
                foreach ($sessions[$index] as $candidate) {
                    if ($this->violations($candidate,$placed)) continue;
                    $placed[]=$candidate;
                    if ($search($index+1)) return true;
                    array_pop($placed);
                }
                return false;
            };
            if (!$search(0)) throw ValidationException::withMessages(['generation'=>'Aucune solution trouvée dans la limite de recherche. Vérifiez créneaux, salles, contraintes et charges. L’ancien EDT est conservé.']);
            $this->replace($week,$placed);
            return ['nb_cours'=>count($placed),'conflits'=>$this->conflicts($week)];
        });
    }

    /** L'IA ne contourne jamais les invariants ni les besoins pédagogiques. */
    public function publish(string $week, array $rows): void
    {
        DB::transaction(function () use ($week,$rows) {
            $this->lock(); $this->load(); $placed=[];
            foreach ($rows as $row) {
                $errors=$this->violations($row,$placed);
                if ($errors) throw ValidationException::withMessages(['edt'=>implode(' ',$errors)]);
                $placed[]=$row;
            }
            $remaining=$rows;
            foreach (Besoin::all() as $need) {
                $count=0;
                foreach ($remaining as $index=>$row) {
                    if ($row['formateur_id']==$need->formateur_id && $row['classe_id']==$need->classe_id && $row['matiere_id']==$need->matiere_id && $this->duration($this->slots[$row['creneau_id']])===$need->duree_minutes && (!$need->type_salle || $this->rooms[$row['salle_id']]['type']===$need->type_salle) && $count<$need->seances) {
                        unset($remaining[$index]); $count++;
                    }
                }
                if ($count!==$need->seances) throw ValidationException::withMessages(['edt'=>'Les besoins pédagogiques ne sont pas couverts.']);
            }
            if ($remaining || !$rows) throw ValidationException::withMessages(['edt'=>'Cours supplémentaires ou planning vide.']);
            $this->replace($week,$rows);
        });
    }

    public function move(Cours $course, array $changes): void
    {
        DB::transaction(function () use ($course,$changes) {
            $this->lock(); $this->load(); $course->refresh();
            $row=array_merge($course->toArray(),$changes);
            $others=Cours::whereDate('semaine',$course->semaine)->whereKeyNot($course->id)->get()->toArray();
            $errors=$this->violations($row,$others);
            if ($errors) throw ValidationException::withMessages(['cours'=>implode(' ',$errors)]);
            $course->update($changes);
        });
    }

    private function lock(): void
    {
        // Verrou commun à tous les écrivains : empêche les chevauchements concurrents.
        Formateur::orderBy('id')->lockForUpdate()->get();
    }

    private function replace(string $week,array $rows): void
    {
        // Les événements Eloquent déclenchent les notifications après validation transactionnelle.
        Cours::whereDate('semaine',$week)->get()->each->delete();
        foreach ($rows as $row) Cours::create(array_intersect_key($row,array_flip(['formateur_id','classe_id','matiere_id','salle_id','creneau_id']))+['semaine'=>$week]);
    }
}
