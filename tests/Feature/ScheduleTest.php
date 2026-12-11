<?php
namespace Tests\Feature;
use App\Models\{Formateur,Classe,Salle,Matiere,Creneau,Cours,Besoin,Contrainte};
use App\Services\ScheduleService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class ScheduleTest extends TestCase
{
    use RefreshDatabase;
    private function fixtures(): array
    {
        Notification::fake();
        $trainer=Formateur::create(['nom'=>'Test','prenom'=>'Formateur','matricule'=>'T01','email'=>'test@example.test','specialite'=>'Informatique','max_heures_semaine'=>20,'actif'=>true]);
        $room=Salle::create(['nom'=>'Salle test','capacite'=>30,'type'=>'salle_info']);
        $class=Classe::create(['nom'=>'Classe test','niveau'=>'1','effectif'=>25]);
        $subject=Matiere::create(['nom'=>'Matière test','coefficient'=>1,'couleur'=>'#6366f1']);
        $slot=Creneau::create(['jour'=>'Lundi','heure_debut'=>'08:00','heure_fin'=>'10:00']);
        $row=['formateur_id'=>$trainer->id,'classe_id'=>$class->id,'matiere_id'=>$subject->id,'salle_id'=>$room->id,'creneau_id'=>$slot->id];
        Besoin::create(array_intersect_key($row,array_flip(['formateur_id','classe_id','matiere_id']))+['seances'=>1,'duree_minutes'=>120,'type_salle'=>'salle_info']);
        return compact('trainer','room','class','subject','slot','row');
    }
    public function test_generation_covers_needs_without_conflict(): void
    {
        $this->fixtures(); $service=app(ScheduleService::class);
        $result=$service->generate('2026-12-14');
        $this->assertSame(1,$result['nb_cours']); $this->assertSame([],$result['conflits']);
    }
    public function test_overlapping_distinct_slots_are_detected(): void
    {
        $data=$this->fixtures();
        Cours::create($data['row']+['semaine'=>'2026-12-14']);
        $overlap=Creneau::create(['jour'=>'Lundi','heure_debut'=>'09:00','heure_fin'=>'11:00']);
        Cours::create(array_replace($data['row'],['creneau_id'=>$overlap->id,'semaine'=>'2026-12-14']));
        $this->assertCount(2,app(ScheduleService::class)->conflicts('2026-12-14'));
    }
    public function test_failed_generation_preserves_existing_schedule(): void
    {
        $data=$this->fixtures(); $old=Cours::create($data['row']+['semaine'=>'2026-12-14']);
        Contrainte::create(['type'=>'interdire','formateur_id'=>$data['trainer']->id,'jour'=>'Lundi','description'=>'Indisponible','priorite'=>10]);
        try { app(ScheduleService::class)->generate('2026-12-14'); $this->fail('Une erreur était attendue.'); }
        catch (ValidationException) { $this->assertDatabaseHas('cours',['id'=>$old->id]); }
    }
    public function test_ai_proposal_cannot_exceed_room_capacity(): void
    {
        $data=$this->fixtures(); $data['room']->update(['capacite'=>10]);
        $this->expectException(ValidationException::class);
        app(ScheduleService::class)->publish('2026-12-14',[$data['row']]);
    }
    public function test_ai_proposal_cannot_omit_required_sessions(): void
    {
        $this->fixtures(); $this->expectException(ValidationException::class);
        app(ScheduleService::class)->publish('2026-12-14',[]);
    }
    public function test_courses_after_18_are_rejected(): void
    {
        $data=$this->fixtures(); $data['slot']->update(['heure_debut'=>'17:00','heure_fin'=>'19:00']);
        $this->expectException(ValidationException::class);
        app(ScheduleService::class)->publish('2026-12-14',[$data['row']]);
    }
    public function test_daily_limit_is_enforced(): void
    {
        $data=$this->fixtures(); $rows=[];
        foreach ([['07:00','10:00'],['10:00','13:00'],['13:00','16:00']] as [$start,$end]) {
            $slot=Creneau::create(['jour'=>'Mardi','heure_debut'=>$start,'heure_fin'=>$end]);
            $rows[]=array_replace($data['row'],['creneau_id'=>$slot->id]);
        }
        $this->expectException(ValidationException::class);
        app(ScheduleService::class)->publish('2026-12-14',$rows);
    }
    public function test_a_move_into_an_overlap_is_atomic(): void
    {
        $data=$this->fixtures(); $first=Cours::create($data['row']+['semaine'=>'2026-12-14']);
        $slot=Creneau::create(['jour'=>'Mardi','heure_debut'=>'08:00','heure_fin'=>'10:00']);
        $second=Cours::create(array_replace($data['row'],['semaine'=>'2026-12-14','creneau_id'=>$slot->id]));
        try { app(ScheduleService::class)->move($second,['creneau_id'=>$first->creneau_id]); $this->fail('Un conflit était attendu.'); }
        catch (ValidationException) { $this->assertSame($slot->id,$second->fresh()->creneau_id); }
    }
}
