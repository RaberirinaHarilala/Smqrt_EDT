<?php
namespace App\Http\Requests;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;
use Carbon\CarbonImmutable;
class WeekRequest extends FormRequest
{
    public function authorize(): bool { return $this->user()?->can('manage-edt') ?? false; }
    public function rules(): array { return ['semaine'=>'required|date_format:Y-m-d']; }
    public function after(): array
    {
        return [function (Validator $validator): void {
            if (!$validator->errors()->has('semaine') && !CarbonImmutable::parse($this->input('semaine'))->isMonday()) {
                $validator->errors()->add('semaine','La semaine doit commencer un lundi.');
            }
        }];
    }
}
