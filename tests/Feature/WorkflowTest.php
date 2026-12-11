<?php
namespace Tests\Feature;
use App\Models\{User,AiTask,Import,Formateur};
use App\Services\{AssistantActionService,ImportService};
use App\Livewire\Workspace;
use App\Jobs\RunAiTask;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Queue;
use Illuminate\Validation\ValidationException;
use Livewire\Livewire;
use Tests\TestCase;

class WorkflowTest extends TestCase
{
    use RefreshDatabase;
    private function admin(): User
    {
        $user=User::factory()->create(); $user->forceFill(['is_admin'=>true])->save(); return $user;
    }
    public function test_assistant_uses_queue_and_does_not_apply_actions_automatically(): void
    {
        Queue::fake(); $this->actingAs($this->admin());
        Livewire::test(Workspace::class,['page'=>'assistant'])->set('message','Aide-moi')->call('startTask','assistant')->assertHasNoErrors();
        Queue::assertPushed(RunAiTask::class);
        $this->assertDatabaseHas('ai_tasks',['statut'=>'en_attente','cas'=>'assistant']);
        $this->assertDatabaseCount('cours',0);
    }
    public function test_import_is_atomic_when_a_row_is_duplicate(): void
    {
        $user=$this->admin();
        $row=['nom'=>'Test','prenom'=>'Personne','matricule'=>'T1','email'=>'test@example.test','specialite'=>'Test','max_heures_semaine'=>20,'actif'=>true];
        Formateur::create($row);
        $import=Import::create(['user_id'=>$user->id,'nom_fichier'=>'test.xlsx','chemin'=>'imports/test.xlsx','statut'=>'a_confirmer','resultat'=>['donnees_nettoyees'=>[$row,array_replace($row,['matricule'=>'T2','email'=>'new@example.test'])]]]);
        try { app(ImportService::class)->confirm($import->id,$user->id); $this->fail('Doublon attendu.'); }
        catch (ValidationException) {
            $this->assertDatabaseCount('formateurs',1); $this->assertSame('a_confirmer',$import->fresh()->statut);
        }
    }
    public function test_a_user_cannot_confirm_another_users_import(): void
    {
        $owner=$this->admin(); $other=$this->admin();
        $import=Import::create(['user_id'=>$owner->id,'nom_fichier'=>'test.csv','chemin'=>'imports/test.csv','statut'=>'a_confirmer','resultat'=>['donnees_nettoyees'=>[]]]);
        $this->expectException(\Illuminate\Database\Eloquent\ModelNotFoundException::class);
        app(ImportService::class)->confirm($import->id,$other->id);
    }
    public function test_a_proposal_can_only_be_applied_once(): void
    {
        $user=$this->admin();
        $task=AiTask::create(['user_id'=>$user->id,'cas'=>'assistant','statut'=>'termine','entree'=>['semaine'=>'2026-12-14'],'resultat'=>['possible'=>true,'actions'=>[]]]);
        $service=app(AssistantActionService::class); $service->apply($task->id,$user->id);
        $this->assertSame('applique',$task->fresh()->statut);
        $this->expectException(\Symfony\Component\HttpKernel\Exception\HttpException::class);
        $service->apply($task->id,$user->id);
    }
}
