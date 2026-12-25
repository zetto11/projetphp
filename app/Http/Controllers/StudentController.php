<?php

namespace App\Http\Controllers;

use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class StudentController extends Controller
{
    private function studentId(): int { return (int) DB::table('etudiant')->where('id_utilisateur',auth()->id())->value('id_etudiant'); }
    public function dashboard(): View
    {
        $id=$this->studentId(); abort_unless($id,403,'Aucun profil étudiant n’est associé à ce compte.');
        $scope=DB::table('inscription as i')->join('enseignement as en',function($j){$j->on('en.id_filiere','=','i.id_filiere')->on('en.id_annee','=','i.id_annee');})->where('i.id_etudiant',$id)->where('i.statut','VALIDEE');
        $kpis=['modules'=>(clone $scope)->distinct()->count('en.id_module'),'evaluations'=>(clone $scope)->join('evaluation as ev','ev.id_enseignement','=','en.id_enseignement')->distinct()->count('ev.id_evaluation'),'grades'=>DB::table('note as n')->join('evaluation as ev','ev.id_evaluation','=','n.id_evaluation')->join('enseignement as en','en.id_enseignement','=','ev.id_enseignement')->join('inscription as i',function($j){$j->on('i.id_inscription','=','n.id_inscription')->on('i.id_filiere','=','en.id_filiere')->on('i.id_annee','=','en.id_annee');})->where('i.id_etudiant',$id)->where('i.statut','VALIDEE')->where('n.statut_validation','VALIDEE')->count(),'average'=>DB::table('note as n')->join('evaluation as ev','ev.id_evaluation','=','n.id_evaluation')->join('enseignement as en','en.id_enseignement','=','ev.id_enseignement')->join('inscription as i',function($j){$j->on('i.id_inscription','=','n.id_inscription')->on('i.id_filiere','=','en.id_filiere')->on('i.id_annee','=','en.id_annee');})->where('i.id_etudiant',$id)->where('i.statut','VALIDEE')->where('n.statut_validation','VALIDEE')->selectRaw('ROUND(SUM(n.valeur/NULLIF(ev.note_max,0)*20*ev.coefficient)/NULLIF(SUM(ev.coefficient),0),2) as avg')->value('avg')];
        $chart=DB::table('note as n')->join('evaluation as ev','ev.id_evaluation','=','n.id_evaluation')->join('enseignement as en','en.id_enseignement','=','ev.id_enseignement')->join('module as m','m.id_module','=','en.id_module')->join('inscription as i',function($j){$j->on('i.id_inscription','=','n.id_inscription')->on('i.id_filiere','=','en.id_filiere')->on('i.id_annee','=','en.id_annee');})->where('i.id_etudiant',$id)->where('i.statut','VALIDEE')->where('n.statut_validation','VALIDEE')->groupBy('m.code_module')->select('m.code_module as label')->selectRaw('ROUND(SUM(n.valeur/NULLIF(ev.note_max,0)*20*ev.coefficient)/NULLIF(SUM(ev.coefficient),0),2) as value')->get();
        $announcements=$this->announcements()->limit(5)->get(); return view('portal.dashboard',['role'=>'student','title'=>'Tableau de bord','kpis'=>$kpis,'chart'=>$chart,'announcements'=>$announcements]);
    }
    public function page(string $page): View
    {
        $id=$this->studentId(); abort_unless($id,403);
        $rows=match($page){
            'modules'=>DB::table('inscription as i')->join('enseignement as en',function($j){$j->on('en.id_filiere','=','i.id_filiere')->on('en.id_annee','=','i.id_annee');})->join('module as m','m.id_module','=','en.id_module')->join('enseignant as t','t.id_enseignant','=','en.id_enseignant')->where('i.id_etudiant',$id)->where('i.statut','VALIDEE')->select('m.code_module','m.nom_module','t.nom as enseignant','t.prenom as enseignant_prenom','en.coefficient_module')->distinct()->orderBy('m.nom_module')->get(),
            'evaluations'=>DB::table('inscription as i')->join('enseignement as en',function($j){$j->on('en.id_filiere','=','i.id_filiere')->on('en.id_annee','=','i.id_annee');})->join('evaluation as ev','ev.id_enseignement','=','en.id_enseignement')->join('module as m','m.id_module','=','en.id_module')->where('i.id_etudiant',$id)->where('i.statut','VALIDEE')->select('ev.libelle','ev.type_evaluation','ev.date_evaluation','ev.note_max','m.code_module')->distinct()->orderBy('ev.date_evaluation')->get(),
            'grades'=>DB::table('note as n')->join('evaluation as ev','ev.id_evaluation','=','n.id_evaluation')->join('enseignement as en','en.id_enseignement','=','ev.id_enseignement')->join('module as m','m.id_module','=','en.id_module')->join('inscription as i',function($j){$j->on('i.id_inscription','=','n.id_inscription')->on('i.id_filiere','=','en.id_filiere')->on('i.id_annee','=','en.id_annee');})->where('i.id_etudiant',$id)->where('i.statut','VALIDEE')->where('n.statut_validation','VALIDEE')->select('m.code_module','ev.libelle','n.valeur','ev.note_max','n.date_saisie')->orderByDesc('n.date_saisie')->get(),
            'announcements'=>$this->announcements()->get(),
            'notifications'=>DB::table('annonce as a')->leftJoin('annonce_lecture as l',function($j){$j->on('l.id_annonce','=','a.id_annonce')->where('l.id_utilisateur','=',auth()->id());})->where('a.statut','PUBLIEE')->where(fn($q)=>$q->where('a.destinataires','ETUDIANT')->orWhere('a.destinataires','TOUS'))->where(fn($q)=>$q->whereNull('a.date_expiration')->orWhereDate('a.date_expiration','>=',today()))->select('a.*','l.date_lecture')->orderByDesc('a.date_publication')->get(),
            'profile'=>DB::table('etudiant as e')->join('utilisateur as u','u.id_utilisateur','=','e.id_utilisateur')->where('e.id_etudiant',$id)->select('e.*','u.email','u.nom_utilisateur')->first(),
            default=>abort(404),
        }; return view('portal.page',['role'=>'student','page'=>$page,'title'=>match($page){'modules'=>'Mes modules','evaluations'=>'Mes évaluations','grades'=>'Mes notes','announcements'=>'Annonces','notifications'=>'Notifications','profile'=>'Mon profil'},'data'=>$rows]);
    }
    private function announcements(){return DB::table('annonce')->where('statut','PUBLIEE')->where(fn($q)=>$q->where('destinataires','ETUDIANT')->orWhere('destinataires','TOUS'))->where(fn($q)=>$q->whereNull('date_expiration')->orWhereDate('date_expiration','>=',today()))->orderByDesc('date_publication');}

    public function markAnnouncementRead(int $announcement): \Illuminate\Http\RedirectResponse
    {
        $visible=$this->announcements()->where('id_annonce',$announcement)->exists(); abort_unless($visible,404);
        DB::table('annonce_lecture')->updateOrInsert(['id_annonce'=>$announcement,'id_utilisateur'=>auth()->id()],['date_lecture'=>now()]); return back()->with('status','Annonce marquée comme lue.');
    }
}
