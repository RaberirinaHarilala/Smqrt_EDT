<?php
namespace App\Http\Resources;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
class CourseResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return ['id'=>$this->id,'semaine'=>$this->semaine->toDateString(),'formateur'=>$this->whenLoaded('formateur'),
            'classe'=>$this->whenLoaded('classe'),'matiere'=>$this->whenLoaded('matiere'),
            'salle'=>$this->whenLoaded('salle'),'creneau'=>$this->whenLoaded('creneau')];
    }
}
