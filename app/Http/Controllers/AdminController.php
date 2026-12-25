<?php

namespace App\Http\Controllers;

use App\Models\Announcement;
use App\Models\Student;
use App\Models\Teacher;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class AdminController extends Controller
{
    private const RESOURCES = ['students', 'teachers', 'users', 'departments', 'formations', 'filieres', 'modules', 'registrations', 'evaluations', 'grades', 'announcements'];

    public function dashboard(): View
    {
        $stats = [
            ['label' => 'Étudiants', 'value' => DB::table('etudiant')->count(), 'icon' => '♙'],
            ['label' => 'Enseignants', 'value' => DB::table('enseignant')->count(), 'icon' => '♧'],
            ['label' => 'Modules', 'value' => DB::table('module')->count(), 'icon' => '▤'],
            ['label' => 'Formations', 'value' => DB::table('formation')->count(), 'icon' => '⌂'],
            ['label' => 'Inscriptions', 'value' => DB::table('inscription')->count(), 'icon' => '✓'],
            ['label' => 'Évaluations', 'value' => DB::table('evaluation')->count(), 'icon' => '✎'],
            ['label' => 'Notes saisies', 'value' => DB::table('note')->count(), 'icon' => '≡'],
        ];
        $average = DB::table('note as n')->join('evaluation as ev', 'ev.id_evaluation', '=', 'n.id_evaluation')->where('n.statut_validation', 'VALIDEE')->avg(DB::raw('n.valeur / NULLIF(ev.note_max, 0) * 20'));
        $stats[] = ['label' => 'Moyenne générale / 20', 'value' => $average === null ? null : round((float) $average, 2), 'icon' => '◉'];

        $byFiliere = DB::table('filiere as f')->leftJoin('inscription as i', function ($join) { $join->on('i.id_filiere', '=', 'f.id_filiere')->where('i.statut', 'VALIDEE'); })->leftJoin('etudiant as e', 'e.id_etudiant', '=', 'i.id_etudiant')->select('f.nom_filiere as label', DB::raw('COUNT(DISTINCT e.id_etudiant) as value'))->groupBy('f.id_filiere', 'f.nom_filiere')->orderByDesc('value')->get();
        $registrations = DB::table('annee_univ as a')->leftJoin('inscription as i', 'i.id_annee', '=', 'a.id_annee')->select('a.libelle as label', DB::raw('COUNT(i.id_inscription) as value'))->groupBy('a.id_annee', 'a.libelle', 'a.date_debut')->orderBy('a.date_debut')->get();
        $gradeBuckets = DB::table('note as n')->join('evaluation as ev', 'ev.id_evaluation', '=', 'n.id_evaluation')->where('n.statut_validation', 'VALIDEE')->selectRaw("CASE WHEN n.valeur / NULLIF(ev.note_max,0)*20 < 5 THEN '0–4,9' WHEN n.valeur / NULLIF(ev.note_max,0)*20 < 10 THEN '5–9,9' WHEN n.valeur / NULLIF(ev.note_max,0)*20 < 12 THEN '10–11,9' WHEN n.valeur / NULLIF(ev.note_max,0)*20 < 14 THEN '12–13,9' WHEN n.valeur / NULLIF(ev.note_max,0)*20 < 16 THEN '14–15,9' WHEN n.valeur / NULLIF(ev.note_max,0)*20 < 18 THEN '16–17,9' ELSE '18–20' END as label, COUNT(*) as value")->groupBy('label')->get();
        $averages = DB::table('note as n')->join('evaluation as ev', 'ev.id_evaluation', '=', 'n.id_evaluation')->join('enseignement as en', 'en.id_enseignement', '=', 'ev.id_enseignement')->join('module as m', 'm.id_module', '=', 'en.id_module')->where('n.statut_validation', 'VALIDEE')->groupBy('m.id_module', 'm.code_module', 'm.nom_module')->select('m.code_module as label')->selectRaw('ROUND(SUM(n.valeur / NULLIF(ev.note_max,0) * 20 * ev.coefficient) / NULLIF(SUM(ev.coefficient),0), 2) as value')->orderBy('m.nom_module')->get();
        $evalTypes = DB::table('evaluation')->select('type_evaluation as label')->selectRaw('COUNT(*) as value')->groupBy('type_evaluation')->get();
        $gradeStatuses = DB::table('note')->select('statut_validation as label')->selectRaw('COUNT(*) as value')->groupBy('statut_validation')->get();
        $recent = DB::table('note as n')->join('evaluation as ev', 'ev.id_evaluation', '=', 'n.id_evaluation')->join('enseignement as en', 'en.id_enseignement', '=', 'ev.id_enseignement')->join('module as m', 'm.id_module', '=', 'en.id_module')->join('inscription as i', 'i.id_inscription', '=', 'n.id_inscription')->join('etudiant as s', 's.id_etudiant', '=', 'i.id_etudiant')->select('s.prenom', 's.nom', 'm.code_module', 'ev.libelle', 'n.valeur', 'ev.note_max', 'n.date_saisie')->orderByDesc('n.date_saisie')->limit(6)->get();

        return view('admin.dashboard', compact('stats', 'byFiliere', 'registrations', 'gradeBuckets', 'averages', 'evalTypes', 'gradeStatuses', 'recent'));
    }

    public function resource(string $resource): View
    {
        abort_unless(in_array($resource, self::RESOURCES, true), 404);
        $records = match ($resource) {
            'students' => DB::table('etudiant as s')->join('utilisateur as u', 'u.id_utilisateur', '=', 's.id_utilisateur')->select('s.id_etudiant as id', 's.CNE', 's.nom', 's.prenom', 'u.email', 's.telephone','s.date_naissance','s.adresse')->orderBy('s.nom')->get(),
            'teachers' => DB::table('enseignant as e')->join('utilisateur as u', 'u.id_utilisateur', '=', 'e.id_utilisateur')->select('e.id_enseignant as id', 'e.matricule', 'e.nom', 'e.prenom', 'u.email', 'e.specialite','e.telephone')->orderBy('e.nom')->get(),
            'users' => DB::table('utilisateur')->select('id_utilisateur as id', 'nom_utilisateur', 'email', 'role', 'actif', 'date_creation')->orderBy('role')->get(),
            'departments' => DB::table('departement')->select('id_departement as id', 'code_dept', 'nom_dept', 'description')->orderBy('nom_dept')->get(),
            'formations' => DB::table('formation as f')->join('departement as d', 'd.id_departement', '=', 'f.id_departement')->select('f.id_formation as id', 'f.code_formation', 'f.nom_formation', 'f.niveau', 'd.nom_dept as departement')->orderBy('f.nom_formation')->get(),
            'filieres' => DB::table('filiere as f')->join('formation as fo', 'fo.id_formation', '=', 'f.id_formation')->select('f.id_filiere as id', 'f.code_filiere', 'f.nom_filiere', 'fo.nom_formation as formation')->orderBy('f.nom_filiere')->get(),
            'modules' => DB::table('module')->select('id_module as id', 'code_module', 'nom_module', 'description')->orderBy('nom_module')->get(),
            'registrations' => DB::table('inscription as i')->join('etudiant as s', 's.id_etudiant', '=', 'i.id_etudiant')->join('filiere as f', 'f.id_filiere', '=', 'i.id_filiere')->join('annee_univ as a', 'a.id_annee', '=', 'i.id_annee')->select('i.id_inscription as id', 's.CNE', 's.nom', 's.prenom', 'f.nom_filiere', 'a.libelle as annee', 'i.date_inscription', 'i.statut')->orderByDesc('i.date_inscription')->get(),
            'evaluations' => DB::table('evaluation as ev')->join('enseignement as en', 'en.id_enseignement', '=', 'ev.id_enseignement')->join('module as m', 'm.id_module', '=', 'en.id_module')->select('ev.id_evaluation as id', 'm.code_module', 'm.nom_module', 'ev.libelle', 'ev.type_evaluation', 'ev.date_evaluation', 'ev.note_max')->orderByDesc('ev.date_evaluation')->get(),
            'grades' => DB::table('note as n')->join('evaluation as ev', 'ev.id_evaluation', '=', 'n.id_evaluation')->join('enseignement as en', 'en.id_enseignement', '=', 'ev.id_enseignement')->join('module as m', 'm.id_module', '=', 'en.id_module')->join('inscription as i', 'i.id_inscription', '=', 'n.id_inscription')->join('etudiant as s', 's.id_etudiant', '=', 'i.id_etudiant')->select('n.id_note as id', 's.CNE', 's.nom', 's.prenom', 'm.code_module', 'ev.libelle', 'n.valeur', 'ev.note_max', 'n.statut_validation', 'n.date_saisie')->orderByDesc('n.date_saisie')->get(),
            'announcements' => Announcement::query()->selectRaw('annonce.*, id_annonce as id')->latest('date_publication')->get(),
        };

        $title = ['students' => 'Étudiants', 'teachers' => 'Enseignants', 'users' => 'Utilisateurs', 'departments' => 'Départements', 'formations' => 'Formations', 'filieres' => 'Filières', 'modules' => 'Modules', 'registrations' => 'Inscriptions', 'evaluations' => 'Évaluations', 'grades' => 'Notes', 'announcements' => 'Annonces'][$resource];
        return view('admin.resource', compact('resource', 'records', 'title'));
    }

    public function storeStudent(Request $request): RedirectResponse
    {
        $data = $request->validate(['nom_utilisateur' => ['required', 'string', 'max:100', 'unique:utilisateur,nom_utilisateur'], 'email' => ['required', 'email', 'max:150', 'unique:utilisateur,email'], 'password' => ['required', 'string', 'min:8'], 'CNE' => ['required', 'string', 'max:20', 'unique:etudiant,CNE'], 'nom' => ['required', 'string', 'max:100'], 'prenom' => ['required', 'string', 'max:100'], 'date_naissance' => ['required', 'date'], 'telephone' => ['nullable', 'string', 'max:20'], 'adresse' => ['nullable', 'string', 'max:255']]);
        DB::transaction(function () use ($data): void { $user = User::create(['nom_utilisateur' => $data['nom_utilisateur'], 'email' => $data['email'], 'mot_de_passe_hash' => Hash::make($data['password']), 'role' => 'ETUDIANT', 'actif' => 1]); Student::create(['id_utilisateur' => $user->id_utilisateur, 'CNE' => $data['CNE'], 'nom' => $data['nom'], 'prenom' => $data['prenom'], 'date_naissance' => $data['date_naissance'], 'telephone' => $data['telephone'] ?? null, 'adresse' => $data['adresse'] ?? null]); });
        return back()->with('status', 'Étudiant ajouté.');
    }

    public function storeTeacher(Request $request): RedirectResponse
    {
        $data = $request->validate(['nom_utilisateur' => ['required', 'string', 'max:100', 'unique:utilisateur,nom_utilisateur'], 'email' => ['required', 'email', 'max:150', 'unique:utilisateur,email'], 'password' => ['required', 'string', 'min:8'], 'matricule' => ['required', 'string', 'max:20', 'unique:enseignant,matricule'], 'nom' => ['required', 'string', 'max:100'], 'prenom' => ['required', 'string', 'max:100'], 'telephone' => ['nullable', 'string', 'max:20'], 'specialite' => ['nullable', 'string', 'max:150']]);
        DB::transaction(function () use ($data): void { $user = User::create(['nom_utilisateur' => $data['nom_utilisateur'], 'email' => $data['email'], 'mot_de_passe_hash' => Hash::make($data['password']), 'role' => 'ENSEIGNANT', 'actif' => 1]); Teacher::create(['id_utilisateur' => $user->id_utilisateur, 'matricule' => $data['matricule'], 'nom' => $data['nom'], 'prenom' => $data['prenom'], 'telephone' => $data['telephone'] ?? null, 'specialite' => $data['specialite'] ?? null]); });
        return back()->with('status', 'Enseignant ajouté.');
    }

    public function updateStudent(Request $request, int $student): RedirectResponse
    {
        $data=$request->validate(['CNE'=>['required','string','max:20',Rule::unique('etudiant','CNE')->ignore($student,'id_etudiant')],'nom'=>['required','string','max:100'],'prenom'=>['required','string','max:100'],'date_naissance'=>['required','date'],'telephone'=>['nullable','string','max:20'],'adresse'=>['nullable','string','max:255']]);
        abort_unless(DB::table('etudiant')->where('id_etudiant',$student)->exists(),404); DB::table('etudiant')->where('id_etudiant',$student)->update($data); return back()->with('status','Étudiant modifié.');
    }

    public function destroyStudent(int $student): RedirectResponse
    {
        $record=DB::table('etudiant')->where('id_etudiant',$student)->first(['id_utilisateur']); abort_unless($record,404);
        abort_if(DB::table('inscription')->where('id_etudiant',$student)->exists(),422,'Cet étudiant a des inscriptions et ne peut pas être supprimé.');
        DB::table('utilisateur')->where('id_utilisateur',$record->id_utilisateur)->delete(); return back()->with('status','Étudiant supprimé.');
    }

    public function updateTeacher(Request $request, int $teacher): RedirectResponse
    {
        $data=$request->validate(['matricule'=>['required','string','max:20',Rule::unique('enseignant','matricule')->ignore($teacher,'id_enseignant')],'nom'=>['required','string','max:100'],'prenom'=>['required','string','max:100'],'telephone'=>['nullable','string','max:20'],'specialite'=>['nullable','string','max:150']]);
        abort_unless(DB::table('enseignant')->where('id_enseignant',$teacher)->exists(),404); DB::table('enseignant')->where('id_enseignant',$teacher)->update($data); return back()->with('status','Enseignant modifié.');
    }

    public function destroyTeacher(int $teacher): RedirectResponse
    {
        $record=DB::table('enseignant')->where('id_enseignant',$teacher)->first(['id_utilisateur']); abort_unless($record,404);
        abort_if(DB::table('enseignement')->where('id_enseignant',$teacher)->exists(),422,'Cet enseignant possède des enseignements et ne peut pas être supprimé.');
        DB::table('utilisateur')->where('id_utilisateur',$record->id_utilisateur)->delete(); return back()->with('status','Enseignant supprimé.');
    }

    public function storeAnnouncement(Request $request): RedirectResponse
    {
        $data = $request->validate(['titre' => ['required', 'string', 'max:150'], 'contenu' => ['required', 'string'], 'destinataires' => ['required', Rule::in(['ETUDIANT', 'ENSEIGNANT', 'TOUS'])], 'date_expiration' => ['nullable', 'date', 'after_or_equal:today'], 'statut' => ['required', Rule::in(['BROUILLON', 'PUBLIEE'])]]);
        Announcement::create($data + ['date_publication' => $data['statut'] === 'PUBLIEE' ? now() : null]);
        return back()->with('status', 'Annonce enregistrée.');
    }

    public function updateAnnouncement(Request $request, Announcement $announcement): RedirectResponse
    {
        $data = $request->validate(['titre' => ['required', 'string', 'max:150'], 'contenu' => ['required', 'string'], 'destinataires' => ['required', Rule::in(['ETUDIANT', 'ENSEIGNANT', 'TOUS'])], 'date_expiration' => ['nullable', 'date'], 'statut' => ['required', Rule::in(['BROUILLON', 'PUBLIEE'])]]);
        $announcement->update($data + ['date_publication' => $data['statut'] === 'PUBLIEE' ? ($announcement->date_publication ?? now()) : null]);
        return back()->with('status', 'Annonce modifiée.');
    }

    public function destroyAnnouncement(Announcement $announcement): RedirectResponse
    {
        $announcement->delete();
        return back()->with('status', 'Annonce supprimée.');
    }
}
