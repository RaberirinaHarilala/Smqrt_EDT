<?php
namespace App\Http\Controllers;
use App\Http\Requests\WeekRequest;
use App\Models\Cours;
use Barryvdh\DomPDF\Facade\Pdf;
use Maatwebsite\Excel\Facades\Excel;
use App\Services\ScheduleExport;
class ExportController extends Controller
{
    public function excel(WeekRequest $request)
    {
        return Excel::download(new ScheduleExport($request->validated('semaine')),'emploi-du-temps.xlsx');
    }
    public function pdf(WeekRequest $request)
    {
        $week=$request->validated('semaine');
        $courses=Cours::with(['formateur','classe','matiere','salle','creneau'])->whereDate('semaine',$week)->get();
        return Pdf::loadView('exports.schedule',compact('courses','week'))->setPaper('a4','landscape')->download('emploi-du-temps.pdf');
    }
    public function index(WeekRequest $request)
    {
        return \App\Http\Resources\CourseResource::collection(Cours::with(['formateur','classe','matiere','salle','creneau'])->whereDate('semaine',$request->validated('semaine'))->get());
    }
}
