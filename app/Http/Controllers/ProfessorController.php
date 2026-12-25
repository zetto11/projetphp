<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class ProfessorController extends Controller
{
    private function teacherId(): int { return (int) DB::table('enseignant')->where('id_utilisateur', auth()->id())->value('id_enseignant'); }

    public function dashboard(): View
    {
        $id = $this->teacherId();
        abort_unless($id, 403, 'Aucun profil enseignant n’est associé à ce compte.');
        $teaching = DB::table('enseignement')->where('id_enseignant', $id);
        $kpis = [
            'modules' => (clone $teaching)->distinct()->count('id_module'),
            'students' => DB::table('enseignement as en')->join('inscription as i', function ($j) { $j->on('i.id_filiere','=','en.id_filiere')->on('i.id_annee','=','en.id_annee')->where('i.statut','=','VALIDEE'); })->where('en.id_enseignant',$id)->distinct()->count('i.id_etudiant'),
            'evaluations' => DB::table('evaluation as ev')->join('enseignement as en','en.id_enseignement','=','ev.id_enseignement')->where('en.id_enseignant',$id)->count(),
            'grades' => DB::table('note as n')->join('evaluation as ev','ev.id_evaluation','=','n.id_evaluation')->join('enseignement as en','en.id_enseignement','=','ev.id_enseignement')->where('en.id_enseignant',$id)->count(),
        ];
        $modules = $this->modulesQuery($id)->get();
        $byModule = DB::table('enseignement as en')->join('module as m','m.id_module','=','en.id_module')->leftJoin('evaluation as ev','ev.id_enseignement','=','en.id_enseignement')->leftJoin('note as n','n.id_evaluation','=','ev.id_evaluation')->where('en.id_enseignant',$id)->groupBy('m.code_module')->select('m.code_module as label')->selectRaw('COUNT(DISTINCT n.id_note) as value')->get();
        $announcements = $this->announcements('ENSEIGNANT')->limit(5)->get();
        return view('portal.dashboard', ['role'=>'professor','title'=>'Tableau de bord','kpis'=>$kpis,'modules'=>$modules,'chart'=>$byModule,'announcements'=>$announcements]);
    }

    private function modulesQuery(int $id) { return DB::table('enseignement as en')->join('module as m','m.id_module','=','en.id_module')->join('filiere as f','f.id_filiere','=','en.id_filiere')->join('annee_univ as a','a.id_annee','=','en.id_annee')->join('semestre as s','s.id_semestre','=','en.id_semestre')->where('en.id_enseignant',$id)->select('en.id_enseignement','en.id_filiere','en.id_annee','en.statut','m.code_module','m.nom_module','f.nom_filiere','a.libelle as annee','s.libelle as semestre','en.coefficient_module'); }

    private function filteredModules(int $id, Request $request)
    {
        $query=$this->modulesQuery($id);
        foreach(['id_module'=>'en.id_module','id_annee'=>'en.id_annee','id_semestre'=>'en.id_semestre'] as $key=>$column) if($request->integer($key)>0) $query->where($column,$request->integer($key));
        return $query->orderBy('m.nom_module')->get();
    }

    public function page(Request $request, string $page): View
    {
        $id = $this->teacherId(); abort_unless($id,403);
        $data = match ($page) {
            'modules' => $this->filteredModules($id,$request),
            'students' => DB::table('enseignement as en')->join('inscription as i',function($j){$j->on('i.id_filiere','=','en.id_filiere')->on('i.id_annee','=','en.id_annee')->where('i.statut','=','VALIDEE');})->join('etudiant as s','s.id_etudiant','=','i.id_etudiant')->join('module as m','m.id_module','=','en.id_module')->where('en.id_enseignant',$id)->select('s.CNE','s.nom','s.prenom','m.code_module','m.nom_module')->distinct()->orderBy('m.code_module')->orderBy('s.nom')->get(),
            'evaluations' => DB::table('evaluation as ev')->join('enseignement as en','en.id_enseignement','=','ev.id_enseignement')->join('module as m','m.id_module','=','en.id_module')->where('en.id_enseignant',$id)->select('ev.*','m.code_module','m.nom_module')->orderByDesc('ev.date_evaluation')->get(),
            'grades' => DB::table('note as n')->join('evaluation as ev','ev.id_evaluation','=','n.id_evaluation')->join('enseignement as en','en.id_enseignement','=','ev.id_enseignement')->join('inscription as i','i.id_inscription','=','n.id_inscription')->join('etudiant as s','s.id_etudiant','=','i.id_etudiant')->join('module as m','m.id_module','=','en.id_module')->where('en.id_enseignant',$id)->select('n.*','s.nom','s.prenom','s.CNE','ev.libelle','m.code_module')->orderByDesc('n.date_saisie')->get(),
            'announcements' => $this->announcements('ENSEIGNANT')->get(),
            'notifications' => DB::table('Annonce as a')->leftJoin('AnnonceLecture as l',function($j){$j->on('l.id_annonce','=','a.id_annonce')->where('l.id_utilisateur','=',auth()->id());})->where('a.statut','PUBLIEE')->where(fn($q)=>$q->where('a.destinataires','ENSEIGNANT')->orWhere('a.destinataires','TOUS'))->where(fn($q)=>$q->whereNull('a.date_expiration')->orWhereDate('a.date_expiration','>=',today()))->select('a.*','l.date_lecture')->orderByDesc('a.date_publication')->get(),
            'profile' => DB::table('enseignant as e')->join('utilisateur as u','u.id_utilisateur','=','e.id_utilisateur')->where('e.id_enseignant',$id)->select('e.*','u.email','u.nom_utilisateur')->first(),
            default => abort(404),
        };
        $studentsForGrade = $page === 'grades' ? DB::table('enseignement as en')->join('inscription as i',function($j){$j->on('i.id_filiere','=','en.id_filiere')->on('i.id_annee','=','en.id_annee')->where('i.statut','=','VALIDEE');})->join('etudiant as s','s.id_etudiant','=','i.id_etudiant')->where('en.id_enseignant',$id)->select('i.id_inscription','s.nom','s.prenom')->distinct()->orderBy('s.nom')->get() : collect();
        $evaluationOptions = $page === 'grades' ? DB::table('evaluation as ev')->join('enseignement as en','en.id_enseignement','=','ev.id_enseignement')->join('module as m','m.id_module','=','en.id_module')->where('en.id_enseignant',$id)->select('ev.id_evaluation','ev.libelle','ev.note_max','m.code_module')->orderBy('m.code_module')->get() : collect();
        $moduleOptions = $page === 'modules' ? [
            'modules'=>DB::table('enseignement as en')->join('module as m','m.id_module','=','en.id_module')->where('en.id_enseignant',$id)->orderBy('m.code_module')->pluck('m.code_module','m.id_module'),
            'years'=>DB::table('enseignement as en')->join('annee_univ as a','a.id_annee','=','en.id_annee')->where('en.id_enseignant',$id)->orderByDesc('a.date_debut')->pluck('a.libelle','a.id_annee'),
            'semesters'=>DB::table('enseignement as en')->join('semestre as s','s.id_semestre','=','en.id_semestre')->where('en.id_enseignant',$id)->orderBy('s.numero_semestre')->pluck('s.libelle','s.id_semestre'),
        ] : [];
        $moduleRosters = [];
        if ($page === 'modules') foreach ($data as $module) $moduleRosters[$module->id_enseignement] = DB::table('inscription as i')->join('etudiant as s','s.id_etudiant','=','i.id_etudiant')->join('utilisateur as u','u.id_utilisateur','=','s.id_utilisateur')->where('i.id_filiere',$module->id_filiere)->where('i.id_annee',$module->id_annee)->where('i.statut','VALIDEE')->select('s.CNE','s.nom','s.prenom','u.email')->orderBy('s.nom')->get();
        return view('portal.page', ['role'=>'professor','page'=>$page,'title'=>['announcements'=>'Annonces','notifications'=>'Notifications','students'=>'Mes étudiants','modules'=>'Mes modules','grades'=>'Notes','evaluations'=>'Évaluations','profile'=>'Mon profil'][$page],'data'=>$data,'studentsForGrade'=>$studentsForGrade,'evaluationOptions'=>$evaluationOptions,'moduleRosters'=>$moduleRosters,'moduleOptions'=>$moduleOptions,'moduleFilters'=>['id_module'=>$request->integer('id_module'),'id_annee'=>$request->integer('id_annee'),'id_semestre'=>$request->integer('id_semestre')]]);
    }

    private function announcements(string $audience) { return DB::table('annonce')->where('statut','PUBLIEE')->where(function($q)use($audience){$q->where('destinataires',$audience)->orWhere('destinataires','TOUS');})->where(fn($q)=>$q->whereNull('date_expiration')->orWhereDate('date_expiration','>=',today()))->orderByDesc('date_publication'); }

    public function markAnnouncementRead(int $announcement): \Illuminate\Http\RedirectResponse
    {
        $visible=$this->announcements('ENSEIGNANT')->where('id_annonce',$announcement)->exists(); abort_unless($visible,404);
        DB::table('AnnonceLecture')->updateOrInsert(['id_annonce'=>$announcement,'id_utilisateur'=>auth()->id()],['date_lecture'=>now()]); return back()->with('status','Annonce marquée comme lue.');
    }

    public function saveGrade(Request $request): \Illuminate\Http\RedirectResponse
    {
        $data=$request->validate(['id_inscription'=>['required','integer'],'id_evaluation'=>['required','integer'],'valeur'=>['required','numeric','min:0'],'commentaire'=>['nullable','string','max:500']]);
        $teacher=$this->teacherId();
        $evaluation=DB::table('evaluation as ev')->join('enseignement as en','en.id_enseignement','=','ev.id_enseignement')->where('ev.id_evaluation',$data['id_evaluation'])->where('en.id_enseignant',$teacher)->first(['ev.note_max']);
        abort_unless($evaluation,403); abort_if($data['valeur']>$evaluation->note_max,422,'La note dépasse le barème de l’évaluation.');
        $allowed=DB::table('enseignement as en')->join('evaluation as ev','ev.id_enseignement','=','en.id_enseignement')->join('inscription as i',function($j){$j->on('i.id_filiere','=','en.id_filiere')->on('i.id_annee','=','en.id_annee');})->where('en.id_enseignant',$teacher)->where('ev.id_evaluation',$data['id_evaluation'])->where('i.id_inscription',$data['id_inscription'])->where('i.statut','VALIDEE')->exists(); abort_unless($allowed,403);
        DB::table('note')->updateOrInsert(['id_inscription'=>$data['id_inscription'],'id_evaluation'=>$data['id_evaluation']],['valeur'=>$data['valeur'],'observation'=>$data['commentaire']??null,'statut_validation'=>'VALIDEE','date_saisie'=>now()]); return back()->with('status','Note enregistrée.');
    }
}
