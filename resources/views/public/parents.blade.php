@extends('layouts.public')

@section('title', 'Le rôle des parents : accompagner son enfant nageur')
@section('meta_description', 'Parents de nageurs au CNBB : 6 gestes qui aident, ce qu\'il vaut mieux éviter, les besoins de votre enfant en période de compétition et les réponses aux questions fréquentes.')

@php
    // Six gestes qui aident (texte du club, simplifié)
    $gestes = [
        ['fa-car', "L'amener à chaque séance, à l'heure", "La régularité est la clé du progrès, et l'entraîneur s'appuie sur les nageurs présents. Tant que votre enfant ne peut pas venir seul, c'est vous qui rendez cela possible. Une absence ? Prévenez dans « Mes présences / absences »."],
        ['fa-hand-holding-heart', "Féliciter l'effort, pas le talent", "Dites « tu as bien travaillé » plutôt que « tu es doué ». Travailler avec ardeur est une compétence qui servira à votre enfant à l'école, au travail et avec les autres."],
        ['fa-comments', "L'encourager à être franc", "S'il veut manquer un entraînement (examen, sortie…), qu'il le dise simplement à son entraîneur. Un mensonge abîme la confiance, et la confiance est longue à regagner."],
        ['fa-scale-balanced', "Le responsabiliser", "Pas d'excuses : une séance manquée ou une course ratée font partie de l'apprentissage. Votre enfant doit comprendre que ses efforts influencent ses résultats."],
        ['fa-lock', "Garder ses doutes pour l'entraîneur", "Vous n'êtes pas d'accord avec un choix ? N'en parlez pas devant votre enfant : il pourrait perdre confiance en son entraîneur. Demandez plutôt un rendez-vous."],
        ['fa-person-chalkboard', "Le laisser parler lui-même à son entraîneur", "Avec l'âge, c'est à votre enfant de poser ses questions et d'exprimer ses difficultés. C'est ainsi que se construit une bonne relation nageur–entraîneur."],
    ];
    // Charte de bonnes pratiques FFN : à éviter
    $eviter = [
        "Donner des consignes depuis les gradins ou contredire l'entraîneur pendant l'entraînement ou la compétition.",
        "Mettre la pression sur les temps et les résultats.",
        "Analyser la course ou la technique dans la voiture du retour.",
        "Critiquer l'entraîneur, les autres nageurs ou les autres parents devant votre enfant.",
        "Filmer ou photographier d'autres enfants sans autorisation (au bord du bassin, aux vestiaires).",
        "Utiliser un langage inadapté devant les enfants.",
    ];
    // Questions fréquentes, rangées par thème
    $faq = [
        'Communication' => [
            ["Comment le club communique-t-il avec les familles ?", "Par l'application CNBB (notifications : convocations, séances, changements d'horaire, infos du club, et « Mes notifications »), par la messagerie de votre espace adhérent, par WhatsApp et par e-mail. Installez l'application et activez les notifications pour ne rien manquer."],
            ["Comment contacter un entraîneur ?", "Par la messagerie de votre espace adhérent, par WhatsApp ou par e-mail, ou en demandant un rendez-vous avant ou après la séance. Pendant l'entraînement, l'entraîneur s'occupe des nageurs : évitez de l'interrompre."],
            ["Un entraînement est annulé ou l'horaire change : comment le saurai-je ?", "Vous recevez une notification « Horaires » sur votre téléphone (elle reste aussi dans « Mes notifications »), et/ou un e-mail du club ou un message WhatsApp."],
            ["Je n'ai pas reçu de réponse à mon message.", "Les entraîneurs et les dirigeants sont souvent bénévoles : comptez quelques jours. Nous répondons toujours aux messages des nageurs et des parents."],
        ],
        'Entraînements et absences' => [
            ["Combien d'entraînements par semaine pour mon enfant ?", "Cela dépend de son groupe et de son âge : voyez les créneaux sur « Groupes et horaires », et parlez-en avec l'entraîneur. Ensuite, indiquez ses jours d'entraînement dans votre espace adhérent (« Mes présences / absences ») : seules ces séances vous seront demandées."],
            ["Comment prévenir d'une absence ?", "Dans votre espace adhérent, « Mes présences / absences » : un clic sur « Absent » pour une séance, ou « Absent sur une période » pour des vacances ou une blessure. L'entraîneur le voit tout de suite."],
            ["Puis-je regarder l'entraînement ?", "Cela dépend des règles de la piscine et du groupe : demandez à l'entraîneur. Si vous restez, soyez un spectateur discret, sans consignes depuis le bord du bassin."],
        ],
        'Groupes' => [
            ["Qui décide du groupe de mon enfant ?", "Les entraîneurs, selon l'âge, le niveau, la motivation et l'assiduité, en lien avec le parcours du nageur, et en accord avec les parents et le nageur."],
            ["Quand un changement de groupe peut-il avoir lieu ?", "En général en début de saison, et souvent en cours d'année : quand le nageur est prêt (par exemple aux vacances), ou quand il n'est pas assidu, pas investi ou perturbe le déroulement des séances."],
            ["Mon enfant voudrait changer de groupe (horaires, copains…).", "Parlez-en à l'entraîneur. La décision reste sportive : un groupe trop fort ou trop facile ne l'aide pas à progresser."],
        ],
        'Responsabilités' => [
            ["Qui est responsable de mon enfant, et à quel moment ?", "L'entraîneur est responsable pendant la séance, sur le bassin. Avant et après, dans le hall, les vestiaires ou le parking, c'est vous. Pour les plus jeunes, accompagnez votre enfant et vérifiez que l'entraîneur est présent."],
            ["Mon enfant peut-il rentrer seul après l'entraînement ?", "Ce sont les parents qui sont responsables de leur enfant avant et après la séance : c'est donc à vous de décider s'il peut rentrer seul, et de l'organiser."],
            ["Que font le club, l'entraîneur et les parents ?", "Le club organise (créneaux, licences, compétitions, encadrement). L'entraîneur entraîne et prépare les compétitions : c'est la partie sportive. Les parents accompagnent, préviennent des absences, répondent aux convocations et soutiennent leur enfant."],
        ],
        'Compétitions et déplacements' => [
            ["Comment fonctionne le covoiturage pour les compétitions ?", "Dans « Mes compétitions », pour chaque convocation, indiquez votre déplacement : « Nous cherchons une place en voiture », « Nous participons au covoiturage » (avec le nombre de places), « Nous partons seuls ou avec… » ou « Nous nous rendons directement sur place ». Une famille qui a de la place clique sur « Je l'emmène » : vous êtes prévenu."],
            ["Mon numéro de téléphone est-il visible ?", "Seulement si vous l'acceptez, et uniquement par les familles des nageurs de votre voiture et par l'encadrement."],
            ["Personne ne peut emmener mon enfant : que faire ?", "Trois jours avant la compétition, les familles qui ont une voiture reçoivent un rappel. Si rien ne se débloque, prévenez l'entraîneur."],
            ["Un adulte du club peut-il transporter mon enfant ?", "Selon la charte de la FFN, un nageur n'est pas seul en voiture avec un adulte sans l'autorisation écrite et nominative de ses parents."],
            ["Que dire après une mauvaise course ?", "Pas grand-chose ! Laissez-le parler en premier, écoutez, félicitez l'effort. Une question ouverte aide : « Qu'est-ce que tu as ressenti ? ». L'analyse technique, c'est le rôle de l'entraîneur, plus tard."],
            ["Mon enfant est très stressé avant les compétitions.", "Restez calme vous-même : il copie souvent votre état d'esprit. Préparez le sac la veille, partez tôt, ne parlez pas de temps à faire. Prévenez l'entraîneur : il a l'habitude et saura l'aider."],
        ],
        'Stages' => [
            ["Comment se passent les stages ?", "Les stages sont proposés pendant les vacances à certains groupes. L'inscription se fait auprès de l'entraîneur ; une participation financière peut être demandée selon le type de stage."],
            ["Un stage avec nuitée : quelles règles ?", "D'après la charte de la FFN : au moins deux adultes encadrent ; les chambres sont partagées entre jeunes du même sexe et d'âge proche ; un adulte ne partage une chambre avec des enfants qu'avec l'autorisation des parents."],
        ],
        'Bien-être et sécurité' => [
            ["Mon enfant n'a plus envie de venir.", "Écoutez sans juger et posez des questions ouvertes : fatigue, copains, école, peur de la compétition ? Parlez-en ensuite avec l'entraîneur. Une baisse de motivation est fréquente et souvent passagère."],
            ["Faut-il un régime ou des compléments ?", "Pour un enfant, des repas équilibrés et réguliers, une gourde à chaque séance et un bon sommeil suffisent dans la grande majorité des cas. Pour toute question de santé, parlez-en à votre médecin."],
            ["Puis-je filmer ou prendre des photos ?", "Votre enfant, oui, avec discrétion. Les autres enfants, seulement avec l'accord de leurs parents et du club. Jamais aux vestiaires. Et prévenez les enfants si vous filmez."],
            ["À qui parler si une situation me paraît anormale ?", "Comportement inadapté d'un adulte, harcèlement, changement brutal du comportement de votre enfant : parlez-en tout de suite à l'entraîneur ou à un dirigeant du club. La charte de la FFN demande à chacun d'être vigilant."],
        ],
        'Désaccords' => [
            ["Je ne suis pas d'accord avec l'entraîneur. Que faire ?", "Demandez un rendez-vous en dehors des séances (avant ou après, ou par la messagerie de votre espace). Évitez d'en parler devant votre enfant et pendant l'entraînement. Si le désaccord persiste, vous pouvez écrire au président du club en détaillant les éléments de votre désaccord."],
            ["Je ne suis pas d'accord avec le fonctionnement du club ou de l'entraîneur. Que faire ?", "Écrivez au comité directeur en détaillant les éléments de votre désaccord, et surtout en précisant vos suggestions et les pistes d'amélioration que vous proposez. Un message clair, factuel et constructif permet au comité d'étudier la question et de vous répondre."],
            ["Je suis à la fois parent et membre du club, et je ne suis pas d'accord avec les entraîneurs.", "Listez les éléments du désaccord et préparez un projet concret pour améliorer la situation, puis présentez-le au comité directeur. Gardez à l'esprit que la partie sportive (contenu des entraînements, groupes, engagements en compétition) relève de la compétence des entraîneurs. Pour enrichir votre projet, vous pouvez demander conseil et des pistes de solution à des entraîneurs d'autres clubs."],
        ],
    ];
@endphp

@section('content')
<x-public.hero
    class="cd-hero"
    :video="false"
    title="Le rôle des parents"
    eyebrow="Le parcours du nageur"
    icon="fa-water"
    lead="Votre soutien compte autant que l'entraînement. Quelques repères simples pour accompagner votre enfant, de la piscine à la compétition.">
    <a href="{{ route('parcours') }}" class="btn btn-outline-light">Le parcours du nageur</a>
    <a href="#faq" class="btn btn-warning fw-bold">Questions fréquentes</a>
</x-public.hero>

<div class="pa cd-data">
    <div class="container-lg py-4 py-lg-5">

        {{-- Sommaire --}}
        <nav class="pa-toc mb-4" aria-label="Sur cette page">
            <a href="#trio">Une équipe à trois</a>
            <a href="#gestes">6 gestes qui aident</a>
            <a href="#eviter">À éviter</a>
            <a href="#quotidien">Au quotidien</a>
            <a href="#competition">En compétition</a>
            <a href="#faq">Questions</a>
        </nav>

        {{-- Le trio --}}
        <section id="trio" class="mb-5" aria-labelledby="t-trio">
            <h2 id="t-trio" class="ea-section-title mt-0"><i class="fas fa-water me-2" aria-hidden="true"></i>Une équipe à trois</h2>
            <p class="pa-lead">Le nageur, l'entraîneur et les parents forment une équipe. Tout se passe mieux quand chacun connaît son rôle et que la confiance règne entre les trois.</p>
            <div class="row g-3">
                @foreach ([
                    ['fa-person-swimming', 'Le nageur', 'nage, s\'entraîne, apprend et prend du plaisir.'],
                    ['fa-stopwatch', "L'entraîneur", 'entraîne, conseille la technique et prépare les compétitions.'],
                    ['fa-heart', 'Les parents', 'soutiennent, encouragent, organisent la vie autour du bassin.'],
                ] as [$icon, $qui, $role])
                    <div class="col-md-4">
                        <div class="pa-role h-100">
                            <p class="mb-0"><strong>{{ $qui }}</strong> {{ $role }}</p>
                        </div>
                    </div>
                @endforeach
            </div>
        </section>

        {{-- 6 gestes --}}
        <section id="gestes" class="mb-5" aria-labelledby="t-gestes">
            <h2 id="t-gestes" class="ea-section-title mt-0"><i class="fas fa-water me-2" aria-hidden="true"></i>6 gestes qui aident votre enfant</h2>
            <p class="pa-lead">Pour l'aider à construire une bonne relation avec son entraîneur, basée sur la communication, la confiance et le respect.</p>
            <ol class="pa-gestes">
                @foreach ($gestes as [$icon, $titre, $texte])
                    <li>
                        <span class="pa-num" aria-hidden="true">{{ $loop->iteration }}</span>
                        <div>
                            <h3>{{ $titre }}</h3>
                            <p class="mb-0">{{ $texte }}</p>
                        </div>
                    </li>
                @endforeach
            </ol>
        </section>

        {{-- À éviter --}}
        <section id="eviter" class="mb-5" aria-labelledby="t-eviter">
            <h2 id="t-eviter" class="ea-section-title mt-0"><i class="fas fa-water me-2" aria-hidden="true"></i>Ce qu'il vaut mieux éviter</h2>
            <p class="pa-lead">D'après la charte de bonnes pratiques de la Fédération Française de Natation, que le club applique.</p>
            <ul class="pa-eviter">
                @foreach ($eviter as $item)
                    <li>{{ $item }}</li>
                @endforeach
            </ul>
            <p class="pa-astuce"><span><strong>À la place :</strong> encouragez, écoutez quand c'est difficile, soyez attentif aux changements de comportement, et prenez rendez-vous avec l'entraîneur pour parler des progrès de votre enfant.</span></p>
        </section>

        {{-- Au quotidien --}}
        <section id="quotidien" class="mb-5" aria-labelledby="t-quotidien">
            <h2 id="t-quotidien" class="ea-section-title mt-0"><i class="fas fa-water me-2" aria-hidden="true"></i>Au quotidien : ce que l'entraîneur ne voit pas</h2>
            <p class="pa-lead">L'entraîneur s'occupe du bassin. À la maison, vous avez une grande influence sur les habitudes qui font progresser.</p>
            <div class="row g-3">
                @foreach ([
                    ['fa-bed', 'Le sommeil', "Une heure de coucher régulière, même en déplacement. Les jeunes sportifs dorment souvent moins qu'il ne faudrait."],
                    ['fa-utensils', 'Les repas', 'Des repas équilibrés et pris à des heures adaptées aux entraînements et aux courses.'],
                    ['fa-bottle-water', "L'hydratation", 'Une gourde à chaque séance : on transpire aussi dans l\'eau.'],
                    ['fa-scale-unbalanced', "L'équilibre", "École, amis, natation : aidez-le à tout concilier, sans surcharge. Le plaisir reste le moteur."],
                ] as [$icon, $titre, $texte])
                    <div class="col-sm-6 col-lg-3">
                        <div class="pa-card h-100">
                            <h3>{{ $titre }}</h3>
                            <p class="mb-0">{{ $texte }}</p>
                        </div>
                    </div>
                @endforeach
            </div>
        </section>

        {{-- En compétition --}}
        <section id="competition" class="mb-5" aria-labelledby="t-competition">
            <h2 id="t-competition" class="ea-section-title mt-0"><i class="fas fa-water me-2" aria-hidden="true"></i>En période de compétition</h2>
            <div class="pa-timeline">
                <div class="pa-step">
                    <div class="pa-step-head">La veille</div>
                    <ul>
                        <li>Préparer le sac ensemble : maillot, bonnet, lunettes (et de rechange), serviette, gourde, en-cas.</li>
                        <li>Un dîner habituel, et au lit à l'heure.</li>
                        <li>Répondre à la convocation dans l'espace adhérent si ce n'est pas fait.</li>
                    </ul>
                </div>
                <div class="pa-step">
                    <div class="pa-step-head">Le jour J</div>
                    <ul>
                        <li>Arriver à l'heure du rendez-vous fixé par l'entraîneur, pour l'échauffement et l'appel.</li>
                        <li>Lire le programme avec votre enfant les premières fois, puis le laisser faire seul : il gagne en autonomie.</li>
                        <li>Rester calme : votre enfant copie souvent votre état d'esprit.</li>
                        <li>Encourager depuis les gradins, sans consignes techniques.</li>
                    </ul>
                </div>
                <div class="pa-step">
                    <div class="pa-step-head">Après la course</div>
                    <ul>
                        <li>Le laisser parler en premier, et surtout écouter.</li>
                        <li>Féliciter l'effort, quel que soit le temps.</li>
                        <li>Garder l'analyse de la course pour l'entraîneur.</li>
                    </ul>
                </div>
            </div>
            <div class="pa-voiture">
                <div>
                    <h3>Le trajet du retour</h3>
                    <p class="mb-0">C'est un moment fragile pour un nageur, mais aussi un moment privilégié entre vous. Préférez « Quand t'es-tu senti le plus engagé aujourd'hui ? » à « Pourquoi tu as raté ton virage ? ». Votre rôle : la sécurité affective. Celui de l'entraîneur : la technique.</p>
                </div>
            </div>
        </section>

        {{-- FAQ --}}
        <section id="faq" class="mb-5" aria-labelledby="t-faq">
            <h2 id="t-faq" class="ea-section-title mt-0"><i class="fas fa-water me-2" aria-hidden="true"></i>Questions fréquentes des parents</h2>
            <nav class="pa-faq-themes mb-3" aria-label="Thèmes des questions">
                @foreach (array_keys($faq) as $theme)
                    <a href="#faq-{{ \Illuminate\Support\Str::slug($theme) }}">{{ $theme }}</a>
                @endforeach
            </nav>
            @foreach ($faq as $theme => $questions)
                <h3 id="faq-{{ \Illuminate\Support\Str::slug($theme) }}" class="pa-faq-theme">{{ $theme }}</h3>
                @foreach ($questions as [$q, $a])
                    <details class="pa-faq"><summary>{{ $q }}</summary><p class="mb-0">{{ $a }}</p></details>
                @endforeach
            @endforeach
        </section>

        {{-- Liens --}}
        <section class="pa-links" aria-labelledby="t-links">
            <h2 id="t-links" class="ea-subsection-title mt-0">Pour aller plus loin</h2>
            <div class="row g-2">
                @foreach ([
                    ['Charte de bonnes pratiques (FFN)', 'https://www.ffnatation.fr/sites/default/files/fiches-pdf/charte_bonnes_pratiques%20%281%29.pdf', 'Les engagements des nageurs, parents, entraîneurs et dirigeants.'],
                    ["L'art d'accompagner la performance (FFN)", 'https://www.ffnatation.fr/sites/default/files/2026-12/L_Art_d_Accompagner_la_Performance%20%28003%29.pdf', 'Document de la Fédération sur l\'accompagnement des jeunes sportifs.'],
                    ['Le rôle du parent de nageur (Nataswim)', 'https://nataswim.fr/articles/role-du-parent-de-nageur', 'Le triangle nageur – entraîneur – parents, le trajet du retour, les habitudes.'],
                    ['Ce dont les nageurs ont besoin en compétition (Nataswim)', 'https://nataswim.fr/articles/nageurs-besoin-periode-de-competition', 'Sommeil, repas, jour de course, après la course.'],
                ] as [$titre, $url, $desc])
                    <div class="col-md-6">
                        <a href="{{ $url }}" target="_blank" rel="noopener" class="pa-link">
                            <span><strong>{{ $titre }}</strong><br><small>{{ $desc }}</small></span>
                            <span class="visually-hidden"> (nouvel onglet)</span>
                        </a>
                    </div>
                @endforeach
            </div>
            <div class="d-flex flex-wrap gap-2 mt-4">
                <a href="{{ route('schedule') }}" class="btn btn-dark">Groupes et horaires</a>
                <a href="{{ route('parcours') }}" class="btn btn-outline-dark">Le parcours du nageur</a>
                <a href="{{ route('contact') }}" class="btn btn-outline-dark">Contacter le club</a>
            </div>
        </section>
    </div>
</div>
@endsection

@push('styles')
@include('partials.club-data-styles')
<style>
    .pa { background: #fff; color: #1c2111; }
    /* Sous-titres : grands, #efa425 sur fond #12344d */
    .pa h2.ea-section-title { background: #12344d; color: #efa425; font-size: clamp(1.35rem, 2.4vw, 1.8rem); font-weight: 800; padding: .7rem 1rem; border-bottom: 0; margin-bottom: 1rem; }
    .pa h2.ea-section-title i { color: #efa425; }
    .pa-lead { font-size: 1.05rem; color: #4a5560; max-width: 760px; }
    .pa-toc { display: flex; flex-wrap: wrap; gap: .4rem; }
    .pa .pa-toc a { padding: .4rem .9rem; border: 1px solid #ccc; background: #f5f5f5; color: #222; font-weight: 600; text-decoration: none; font-size: .9rem; }
    .pa .pa-toc a:hover, .pa .pa-toc a:focus-visible { background: #35434b; border-color: #35434b; color: #fff; }
    .pa-role { display: flex; gap: .8rem; align-items: center; border: 1px solid #ddd; border-left: 4px solid #35434b; padding: 1rem; background: #fff; }
    .pa-role i { font-size: 1.6rem; color: #efa525; width: 2rem; text-align: center; }
    .pa-gestes { list-style: none; padding: 0; margin: 0; display: grid; gap: .8rem; grid-template-columns: repeat(auto-fit, minmax(300px, 1fr)); }
    .pa-gestes li { display: flex; gap: .9rem; border: 1px solid #ddd; padding: 1rem 1.1rem; background: #fff; }
    .pa-gestes h3 { font-size: 1.05rem; font-weight: 700; margin-bottom: .35rem; }
    .pa-gestes h3 i { color: #12344d; }
    .pa-num { flex: 0 0 2.4rem; height: 2.4rem; display: inline-grid; place-items: center; background: #35434b; color: #fff; font-weight: 800; font-size: 1.1rem; }
    .pa-eviter { list-style: none; padding: 0; margin: 0 0 1rem; display: grid; gap: .5rem; grid-template-columns: repeat(auto-fit, minmax(300px, 1fr)); }
    .pa-eviter li { padding: .7rem .9rem; background: #fdf1f1; border-left: 4px solid #b02a37; }
    .pa-eviter i { color: #b02a37; margin-top: .2rem; }
    .pa-astuce { display: flex; gap: .7rem; background: #fff8e6; border-left: 4px solid #efa525; padding: .8rem 1rem; margin: 0; }
    .pa-astuce i { color: #b7791f; margin-top: .2rem; }
    .pa-card { border: 1px solid #ddd; border-top: 4px solid #12344d; padding: 1rem; background: #fff; }
    .pa-card i { font-size: 1.5rem; color: #efa525; margin-bottom: .4rem; }
    .pa-card h3 { font-size: 1rem; font-weight: 700; text-transform: uppercase; letter-spacing: .03em; }
    .pa-timeline { display: grid; gap: 0; grid-template-columns: repeat(auto-fit, minmax(260px, 1fr)); border: 1px solid #ddd; margin-bottom: 1rem; }
    .pa-step + .pa-step { border-left: 1px solid #ddd; }
    .pa-step-head { background: #35434b; color: #fff; text-transform: uppercase; font-weight: 700; font-size: 13px; letter-spacing: .04em; padding: 8px 12px; }
    .pa-step ul { margin: 0; padding: .8rem 1rem .8rem 2rem; }
    .pa-step li { margin-bottom: .35rem; }
    .pa-voiture { display: flex; gap: 1rem; align-items: flex-start; background: #12344d; background-image: linear-gradient(314deg, #12344d 85%, #efa525 85px); color: #fff; padding: 1.1rem 1.3rem; }
    .pa-voiture i { font-size: 1.8rem; color: #fff; }
    .pa-voiture h3 { color: #fff; font-size: 1.1rem; font-weight: 700; }
    .pa-faq-themes { display: flex; flex-wrap: wrap; gap: .35rem; }
    .pa .pa-faq-themes a { padding: .3rem .75rem; border: 1px solid #12344d; color: #12344d; font-weight: 600; font-size: .88rem; text-decoration: none; }
    .pa .pa-faq-themes a:hover, .pa .pa-faq-themes a:focus-visible { background: #12344d; color: #efa425; }
    .pa-faq-theme { font-size: 1.05rem; font-weight: 800; text-transform: uppercase; letter-spacing: .04em; color: #12344d; border-bottom: 2px solid #efa425; padding-bottom: .3rem; margin: 1.4rem 0 .7rem; scroll-margin-top: 90px; }
    .pa-faq { border: 1px solid #ddd; background: #fff; padding: .75rem 1rem; margin-bottom: .5rem; }
    .pa-faq summary { font-weight: 700; cursor: pointer; }
    .pa-faq[open] summary { margin-bottom: .45rem; }
    .pa .pa-link { display: flex; gap: .7rem; align-items: flex-start; height: 100%; padding: .75rem .9rem; border: 1px solid #ddd; background: #fff; color: #1c2111; text-decoration: none; }
    .pa .pa-link i { color: #12344d; margin-top: .2rem; }
    .pa .pa-link:hover, .pa .pa-link:focus-visible { border-color: #35434b; background: #f3f5f2; }
    @media (max-width: 575.98px) { .pa-step + .pa-step { border-left: 0; border-top: 1px solid #ddd; } }
    @media print { .pa-faq { break-inside: avoid; } .pa-faq[open] summary, .pa-faq summary { list-style: none; } }
</style>
@endpush

@push('scripts')
<script>
    // À l'impression, toutes les questions sont ouvertes
    window.addEventListener('beforeprint', () => document.querySelectorAll('.pa-faq').forEach(d => d.open = true));
</script>
@endpush
