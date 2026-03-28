<?php

namespace Database\Seeders;

use App\Models\Specialist;
use App\Services\AnonymizationService;
use App\Services\EncryptionService;
use Illuminate\Database\Seeder;

class SpecialistSeeder extends Seeder
{
    public function run(): void
    {
        $enc = app(EncryptionService::class);
        $anon = app(AnonymizationService::class);

        $phone = '393494243583';
        $phoneEncrypted = $enc->encrypt($phone);

        $specialists = [
            ['name' => 'Dott.ssa Maria Ferretti', 'title' => 'Psicologa clinica', 'specs' => ['violenza domestica', 'trauma', 'PTSD'], 'location' => 'Roma', 'avail' => 'Lun-Ven 9-18', 'max' => 5, 'verified' => true, 'rating' => 4.8, 'consults' => 47, 'rate' => 96.0],
            ['name' => 'Dott. Alessandro Ruggeri', 'title' => 'Psicoterapeuta', 'specs' => ['abuso psicologico', 'dipendenza affettiva'], 'location' => 'Milano', 'avail' => 'Lun-Gio 10-19', 'max' => 4, 'verified' => true, 'rating' => 4.6, 'consults' => 31, 'rate' => 92.0],
            ['name' => 'Dott.ssa Giulia Santoro', 'title' => 'Assistente sociale', 'specs' => ['violenza domestica', 'minori', 'mediazione familiare'], 'location' => 'Napoli', 'avail' => 'Lun-Ven 8:30-16:30', 'max' => 6, 'verified' => true, 'rating' => 4.5, 'consults' => 63, 'rate' => 89.0],
            ['name' => 'Dott.ssa Francesca Colombo', 'title' => 'Psicologa dell\'emergenza', 'specs' => ['crisi', 'stalking', 'pericolo immediato'], 'location' => 'Online', 'avail' => '24/7', 'max' => 3, 'verified' => true, 'rating' => 4.9, 'consults' => 22, 'rate' => 100.0],
            ['name' => 'Avv. Roberto Mancini', 'title' => 'Avvocato penalista', 'specs' => ['diritto penale', 'ordini di protezione', 'stalking'], 'location' => 'Torino', 'avail' => 'Lun-Ven 9-17', 'max' => 4, 'verified' => false, 'rating' => null, 'consults' => 0, 'rate' => null],
            ['name' => 'Dott.ssa Elena Bianchi', 'title' => 'Psicologa forense', 'specs' => ['perizie', 'violenza domestica', 'minori'], 'location' => 'Bologna', 'avail' => 'Mar-Sab 9-17', 'max' => 3, 'verified' => true, 'rating' => 4.7, 'consults' => 38, 'rate' => 94.0],
            ['name' => 'Dott. Marco Vitale', 'title' => 'Psichiatra', 'specs' => ['trauma', 'PTSD', 'farmacoterapia'], 'location' => 'Roma', 'avail' => 'Lun-Ven 8-14', 'max' => 4, 'verified' => true, 'rating' => 4.4, 'consults' => 55, 'rate' => 87.0],
            ['name' => 'Dott.ssa Chiara Lombardi', 'title' => 'Psicoterapeuta EMDR', 'specs' => ['EMDR', 'trauma', 'dissociazione'], 'location' => 'Firenze', 'avail' => 'Lun-Ven 10-18', 'max' => 5, 'verified' => true, 'rating' => 4.9, 'consults' => 29, 'rate' => 97.0],
            ['name' => 'Avv. Sara Pellegrini', 'title' => 'Avvocata civilista', 'specs' => ['separazioni', 'affido minori', 'ordini di protezione'], 'location' => 'Milano', 'avail' => 'Lun-Ven 9-18', 'max' => 5, 'verified' => true, 'rating' => 4.3, 'consults' => 41, 'rate' => 90.0],
            ['name' => 'Dott.ssa Paola Ricci', 'title' => 'Psicologa clinica', 'specs' => ['violenza di genere', 'autostima', 'ansia'], 'location' => 'Palermo', 'avail' => 'Lun-Gio 9-17', 'max' => 4, 'verified' => true, 'rating' => 4.6, 'consults' => 33, 'rate' => 91.0],
            ['name' => 'Dott. Luca Moretti', 'title' => 'Psicoterapeuta cognitivo-comportamentale', 'specs' => ['abuso psicologico', 'gaslighting', 'manipolazione'], 'location' => 'Genova', 'avail' => 'Mar-Ven 10-19', 'max' => 4, 'verified' => true, 'rating' => 4.5, 'consults' => 27, 'rate' => 93.0],
            ['name' => 'Dott.ssa Valentina Costa', 'title' => 'Assistente sociale', 'specs' => ['violenza domestica', 'housing', 'servizi sociali'], 'location' => 'Cagliari', 'avail' => 'Lun-Ven 8-16', 'max' => 7, 'verified' => true, 'rating' => 4.2, 'consults' => 71, 'rate' => 85.0],
            ['name' => 'Dott. Andrea Greco', 'title' => 'Psicologo dell\'emergenza', 'specs' => ['crisi', 'primo soccorso psicologico', 'defusing'], 'location' => 'Online', 'avail' => 'Reperibile 24/7', 'max' => 3, 'verified' => true, 'rating' => 4.8, 'consults' => 18, 'rate' => 100.0],
            ['name' => 'Avv. Federica Martini', 'title' => 'Avvocata penalista', 'specs' => ['maltrattamenti', 'violenza sessuale', 'atti persecutori'], 'location' => 'Roma', 'avail' => 'Lun-Ven 9-18', 'max' => 5, 'verified' => true, 'rating' => 4.7, 'consults' => 52, 'rate' => 88.0],
            ['name' => 'Dott.ssa Silvia Fontana', 'title' => 'Psicologa perinatale', 'specs' => ['violenza in gravidanza', 'maternità', 'depressione post-partum'], 'location' => 'Verona', 'avail' => 'Lun-Mer-Ven 9-16', 'max' => 3, 'verified' => true, 'rating' => 4.9, 'consults' => 15, 'rate' => 100.0],
            ['name' => 'Dott. Fabio Romano', 'title' => 'Psicoterapeuta sistemico', 'specs' => ['dinamiche familiari', 'violenza assistita', 'minori'], 'location' => 'Bari', 'avail' => 'Mar-Sab 10-18', 'max' => 4, 'verified' => false, 'rating' => null, 'consults' => 0, 'rate' => null],
            ['name' => 'Dott.ssa Laura Galli', 'title' => 'Criminologa clinica', 'specs' => ['stalking', 'profiling', 'valutazione rischio'], 'location' => 'Torino', 'avail' => 'Lun-Ven 9-17', 'max' => 3, 'verified' => true, 'rating' => 4.6, 'consults' => 24, 'rate' => 92.0],
            ['name' => 'Dott.ssa Monica Conti', 'title' => 'Mediatrice culturale', 'specs' => ['violenza domestica', 'donne migranti', 'barriere linguistiche'], 'location' => 'Milano', 'avail' => 'Lun-Ven 9-17', 'max' => 6, 'verified' => true, 'rating' => 4.4, 'consults' => 58, 'rate' => 86.0],
            ['name' => 'Dott. Stefano De Luca', 'title' => 'Psicoterapeuta', 'specs' => ['violenza economica', 'controllo coercitivo', 'recovery'], 'location' => 'Catania', 'avail' => 'Lun-Gio 10-18', 'max' => 4, 'verified' => true, 'rating' => 4.3, 'consults' => 19, 'rate' => 89.0],
            ['name' => 'Dott.ssa Alessia Marini', 'title' => 'Psicologa giuridica', 'specs' => ['CTU', 'perizie', 'affido'], 'location' => 'Padova', 'avail' => 'Lun-Ven 9-16', 'max' => 3, 'verified' => true, 'rating' => 4.5, 'consults' => 36, 'rate' => 94.0],
            ['name' => 'Dott.ssa Roberta Esposito', 'title' => 'Psicologa clinica', 'specs' => ['violenza domestica', 'bambini testimoni', 'resilienza'], 'location' => 'Napoli', 'avail' => 'Lun-Ven 9-17', 'max' => 5, 'verified' => true, 'rating' => 4.7, 'consults' => 44, 'rate' => 95.0],
            ['name' => 'Avv. Giuseppe Ferraro', 'title' => 'Avvocato matrimonialista', 'specs' => ['separazioni', 'divorzi', 'violenza in famiglia'], 'location' => 'Roma', 'avail' => 'Lun-Ven 9-18', 'max' => 6, 'verified' => true, 'rating' => 4.1, 'consults' => 67, 'rate' => 82.0],
            ['name' => 'Dott.ssa Anna Marchetti', 'title' => 'Psicoterapeuta', 'specs' => ['PTSD', 'trauma complesso', 'dissociazione'], 'location' => 'Bologna', 'avail' => 'Mar-Sab 10-18', 'max' => 3, 'verified' => true, 'rating' => 4.8, 'consults' => 21, 'rate' => 100.0],
            ['name' => 'Dott. Davide Rossi', 'title' => 'Psicologo del lavoro', 'specs' => ['mobbing', 'violenza economica', 'reinserimento'], 'location' => 'Brescia', 'avail' => 'Lun-Ven 9-17', 'max' => 4, 'verified' => false, 'rating' => null, 'consults' => 0, 'rate' => null],
            ['name' => 'Dott.ssa Federica Neri', 'title' => 'Neuropsicologa', 'specs' => ['trauma cranico', 'violenza fisica', 'riabilitazione'], 'location' => 'Trieste', 'avail' => 'Lun-Gio 8-15', 'max' => 3, 'verified' => true, 'rating' => 4.6, 'consults' => 14, 'rate' => 93.0],
            ['name' => 'Dott.ssa Sofia Morandi', 'title' => 'Sessuologa clinica', 'specs' => ['violenza sessuale', 'trauma sessuale', 'recovery'], 'location' => 'Firenze', 'avail' => 'Mer-Sab 10-18', 'max' => 3, 'verified' => true, 'rating' => 4.9, 'consults' => 16, 'rate' => 100.0],
            ['name' => 'Dott. Paolo Gatto', 'title' => 'Psicoterapeuta relazionale', 'specs' => ['isolamento', 'controllo sociale', 'recovery'], 'location' => 'Perugia', 'avail' => 'Lun-Ven 10-18', 'max' => 4, 'verified' => true, 'rating' => 4.4, 'consults' => 28, 'rate' => 89.0],
            ['name' => 'Avv. Martina Rizzo', 'title' => 'Avvocata', 'specs' => ['diritto penale', 'revenge porn', 'cyberstalking'], 'location' => 'Online', 'avail' => 'Lun-Ven 9-18', 'max' => 5, 'verified' => true, 'rating' => 4.5, 'consults' => 34, 'rate' => 91.0],
            ['name' => 'Dott.ssa Irene Barbieri', 'title' => 'Psicologa clinica', 'specs' => ['ansia', 'depressione', 'trauma relazionale'], 'location' => 'Lecce', 'avail' => 'Lun-Ven 9-17', 'max' => 5, 'verified' => true, 'rating' => 4.3, 'consults' => 39, 'rate' => 87.0],
            ['name' => 'Dott. Nicola Bruno', 'title' => 'Medico legale', 'specs' => ['certificazioni', 'lesioni', 'perizie medico-legali'], 'location' => 'Roma', 'avail' => 'Lun-Ven 8-14', 'max' => 4, 'verified' => true, 'rating' => 4.7, 'consults' => 43, 'rate' => 95.0],
            ['name' => 'Dott.ssa Elisa Tosi', 'title' => 'Educatrice professionale', 'specs' => ['minori', 'case protette', 'percorsi di autonomia'], 'location' => 'Reggio Emilia', 'avail' => 'Lun-Ven 8-16', 'max' => 6, 'verified' => true, 'rating' => 4.2, 'consults' => 52, 'rate' => 84.0],
            ['name' => 'Dott.ssa Giorgia Fiore', 'title' => 'Psicoterapeuta', 'specs' => ['violenza domestica', 'empowerment', 'gruppo di auto-aiuto'], 'location' => 'Ancona', 'avail' => 'Mar-Ven 10-18', 'max' => 5, 'verified' => true, 'rating' => 4.6, 'consults' => 25, 'rate' => 92.0],
            ['name' => 'Avv. Claudio Fabbri', 'title' => 'Avvocato civilista', 'specs' => ['risarcimento danni', 'tutela vittima', 'ordini protezione'], 'location' => 'Genova', 'avail' => 'Lun-Ven 9-17', 'max' => 4, 'verified' => false, 'rating' => null, 'consults' => 0, 'rate' => null],
            ['name' => 'Dott.ssa Teresa Caruso', 'title' => 'Psicologa transculturale', 'specs' => ['donne migranti', 'tratta', 'violenza culturale'], 'location' => 'Prato', 'avail' => 'Lun-Ven 9-17', 'max' => 5, 'verified' => true, 'rating' => 4.5, 'consults' => 48, 'rate' => 88.0],
            ['name' => 'Dott. Emanuele Serra', 'title' => 'Psicoterapeuta', 'specs' => ['abuso narcisistico', 'manipolazione', 'gaslighting'], 'location' => 'Online', 'avail' => 'Lun-Sab 9-20', 'max' => 6, 'verified' => true, 'rating' => 4.8, 'consults' => 61, 'rate' => 93.0],
            ['name' => 'Dott.ssa Lucia Mazza', 'title' => 'Assistente sociale', 'specs' => ['protezione minori', 'allontanamento', 'servizi territoriali'], 'location' => 'Catanzaro', 'avail' => 'Lun-Ven 8-15', 'max' => 7, 'verified' => true, 'rating' => 4.1, 'consults' => 73, 'rate' => 81.0],
            ['name' => 'Dott. Matteo Grassi', 'title' => 'Psicologo clinico', 'specs' => ['violenza assistita', 'minori', 'intervento precoce'], 'location' => 'Modena', 'avail' => 'Lun-Ven 9-17', 'max' => 4, 'verified' => true, 'rating' => 4.4, 'consults' => 20, 'rate' => 90.0],
            ['name' => 'Dott.ssa Beatrice Leone', 'title' => 'Psicoterapeuta EMDR', 'specs' => ['EMDR', 'violenza sessuale', 'flashback'], 'location' => 'Venezia', 'avail' => 'Mar-Gio 10-18', 'max' => 3, 'verified' => true, 'rating' => 4.9, 'consults' => 17, 'rate' => 100.0],
            ['name' => 'Avv. Simona Messina', 'title' => 'Avvocata dei minori', 'specs' => ['tutela minori', 'affido', 'violenza assistita'], 'location' => 'Palermo', 'avail' => 'Lun-Ven 9-17', 'max' => 4, 'verified' => true, 'rating' => 4.6, 'consults' => 29, 'rate' => 93.0],
            ['name' => 'Dott.ssa Clara Rinaldi', 'title' => 'Psicologa clinica', 'specs' => ['isolamento sociale', 'depressione', 'violenza psicologica'], 'location' => 'Bergamo', 'avail' => 'Lun-Ven 9-18', 'max' => 5, 'verified' => true, 'rating' => 4.5, 'consults' => 35, 'rate' => 91.0],
            ['name' => 'Dott. Riccardo Piras', 'title' => 'Psichiatra', 'specs' => ['farmacoterapia', 'crisi acute', 'disturbo da stress'], 'location' => 'Cagliari', 'avail' => 'Lun-Ven 8-14', 'max' => 3, 'verified' => true, 'rating' => 4.3, 'consults' => 42, 'rate' => 86.0],
            ['name' => 'Dott.ssa Patrizia Longo', 'title' => 'Operatrice CAV', 'specs' => ['accoglienza', 'orientamento', 'casa rifugio'], 'location' => 'Messina', 'avail' => 'Lun-Ven 9-17', 'max' => 8, 'verified' => true, 'rating' => 4.2, 'consults' => 89, 'rate' => 80.0],
            ['name' => 'Dott. Antonio Ferrara', 'title' => 'Psicoterapeuta', 'specs' => ['trauma', 'resilienza', 'mindfulness'], 'location' => 'Salerno', 'avail' => 'Lun-Gio 10-19', 'max' => 4, 'verified' => false, 'rating' => null, 'consults' => 0, 'rate' => null],
            ['name' => 'Dott.ssa Marta Pellegrino', 'title' => 'Psicologa giuridica', 'specs' => ['ascolto protetto', 'minori', 'perizie'], 'location' => 'Trento', 'avail' => 'Lun-Ven 9-16', 'max' => 3, 'verified' => true, 'rating' => 4.7, 'consults' => 23, 'rate' => 96.0],
            ['name' => 'Avv. Lorenzo Vitali', 'title' => 'Avvocato penalista', 'specs' => ['codice rosso', 'maltrattamenti', 'processo penale'], 'location' => 'Firenze', 'avail' => 'Lun-Ven 9-18', 'max' => 5, 'verified' => true, 'rating' => 4.4, 'consults' => 37, 'rate' => 89.0],
            ['name' => 'Dott.ssa Daniela Sala', 'title' => 'Psicologa dell\'eta\' evolutiva', 'specs' => ['minori vittime', 'violenza assistita', 'gioco terapeutico'], 'location' => 'Como', 'avail' => 'Lun-Ven 9-16', 'max' => 4, 'verified' => true, 'rating' => 4.8, 'consults' => 26, 'rate' => 96.0],
            ['name' => 'Dott. Giovanni Basile', 'title' => 'Criminologo', 'specs' => ['profiling', 'rischio recidiva', 'stalking'], 'location' => 'Roma', 'avail' => 'Lun-Ven 10-18', 'max' => 3, 'verified' => true, 'rating' => 4.5, 'consults' => 19, 'rate' => 95.0],
            ['name' => 'Dott.ssa Serena Pagano', 'title' => 'Psicoterapeuta', 'specs' => ['dipendenza affettiva', 'co-dipendenza', 'confini'], 'location' => 'Online', 'avail' => 'Lun-Sab 10-20', 'max' => 5, 'verified' => true, 'rating' => 4.6, 'consults' => 45, 'rate' => 91.0],
            ['name' => 'Dott.ssa Viviana Conte', 'title' => 'Assistente sociale', 'specs' => ['emergenza abitativa', 'reddito', 'reinserimento'], 'location' => 'Livorno', 'avail' => 'Lun-Ven 8-15', 'max' => 6, 'verified' => true, 'rating' => 4.0, 'consults' => 64, 'rate' => 83.0],
            ['name' => 'Dott. Carlo Miele', 'title' => 'Neuropsichiatra infantile', 'specs' => ['minori', 'trauma infantile', 'ADHD post-trauma'], 'location' => 'Torino', 'avail' => 'Lun-Ven 9-16', 'max' => 3, 'verified' => true, 'rating' => 4.7, 'consults' => 13, 'rate' => 100.0],
        ];

        echo "Importing " . count($specialists) . " specialists...\n";

        foreach ($specialists as $i => $s) {
            $thisPhoneHash = $anon->generatePhoneHash($phone . '_sp_' . $i);

            Specialist::updateOrCreate(
                ['phone_hash' => $thisPhoneHash],
                [
                    'name_encrypted' => $enc->encrypt($s['name']),
                    'title_encrypted' => $enc->encrypt($s['title']),
                    'phone_encrypted' => $phoneEncrypted,
                    'email_encrypted' => $enc->encrypt(strtolower(str_replace([' ', '.', '\''], '', $s['name'])) . '@safechat.ai'),
                    'specializations' => $s['specs'],
                    'bio' => "Professionista con esperienza nel campo di " . implode(', ', $s['specs']) . ". Disponibile presso {$s['location']}.",
                    'location' => $s['location'],
                    'availability' => $s['avail'],
                    'is_available' => true,
                    'max_active_cases' => $s['max'],
                    'active_cases_count' => 0,
                    'is_verified' => $s['verified'],
                    'avg_rating' => $s['rating'],
                    'total_consultations' => $s['consults'],
                    'response_rate' => $s['rate'],
                ]
            );
        }

        echo "Done. " . count($specialists) . " specialists seeded.\n";
    }
}
