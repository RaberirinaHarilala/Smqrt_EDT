<?php
namespace Tests\Feature;
use App\Models\AiLog;
use App\Services\AIService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use OpenAI\Laravel\Facades\OpenAI;
use Tests\TestCase;

class AIServiceTest extends TestCase
{
    use RefreshDatabase;
    private function mockChat(array $contents): void
    {
        OpenAI::fake(array_map(fn(string $content)=>\OpenAI\Responses\Chat\CreateResponse::fake([
            'choices'=>[['index'=>0,'message'=>['role'=>'assistant','content'=>$content],'finish_reason'=>'stop']],
        ]),$contents));
    }
    public function test_invalid_json_is_retried_and_each_attempt_logged(): void
    {
        $this->mockChat(['pas du json','{"answer":"valide"}']);
        $result=app(AIService::class)->askAI('Test','Données','assistant',['answer'=>'required|string']);
        $this->assertSame('valide',$result['answer']); OpenAI::assertSent(\OpenAI\Resources\Chat::class,2);
        $this->assertDatabaseCount('ai_logs',2);
        $this->assertNull(AiLog::first()->reponse_ia);
        $this->assertSame('succes',AiLog::latest('id')->first()->statut);
    }
    public function test_wrong_schema_is_retried(): void
    {
        $this->mockChat(['{"wrong":true}','{"answer":"ok"}']);
        app(AIService::class)->askAI('Test','Données','assistant',['answer'=>'required|string']);
        OpenAI::assertSent(\OpenAI\Resources\Chat::class,2);
    }
    public function test_two_failures_are_logged_without_saving_invalid_content(): void
    {
        $this->mockChat(['{','[]']);
        try { app(AIService::class)->askAI('Test','Données'); $this->fail('Un échec était attendu.'); }
        catch (\RuntimeException) {
            $this->assertDatabaseCount('ai_logs',2);
            $this->assertSame(0,AiLog::whereNotNull('reponse_ia')->count());
        }
    }
    public function test_impossible_request_is_a_valid_response(): void
    {
        $this->mockChat(['{"possible":false,"raison":"Aucun formateur fourni."}']);
        $result=app(AIService::class)->assistantChat('Mets un cours',[]);
        $this->assertFalse($result['possible']); $this->assertDatabaseCount('ai_logs',1);
    }
    public function test_invented_reference_is_rejected_before_logging_success(): void
    {
        $content='{"comprehension":"Déplacer","possible":true,"actions":[{"type":"deplacer_cours","cours_id":999,"creneau_id":999}],"raison_si_impossible":null}';
        $this->mockChat([$content,$content]);
        try { app(AIService::class)->assistantChat('Déplace',[]); $this->fail('Une référence inconnue devait être rejetée.'); }
        catch (\RuntimeException) { $this->assertSame(0,AiLog::where('statut','succes')->count()); }
    }
}
