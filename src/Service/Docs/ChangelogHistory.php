<?php

namespace App\Service\Docs;

use App\Entity\Docs\ChangelogVersion;

/**
 * The versions of the site. Add each new version here: app:docs:sync-changelog creates the
 * missing ones in the database, so that a new installation has them all. The administrators can
 * then correct them in the back office, and the command does not change them again.
 */
final class ChangelogHistory
{
    /**
     * @var array<string, array{date: string, fr: list<string>, en: list<string>, ar: list<string>}> indexed by version
     */
    public const VERSIONS = [
        '1.0.0' => [
            'date' => '2026-12-09',
            'fr' => [
                "API : premiers services, les jours fériés, les wilayas et les communes.",
                "Compte : inscription avec confirmation de l'adresse e-mail, et tokens d'API. Un token donne accès à une seule API et permet 1 000 appels par jour.",
            ],
            'en' => [
                'API: first services, the public holidays, the wilayas and the communes.',
                'Account: registration with a confirmation of the email address, and API tokens. A token gives access to one API and allows 1,000 calls a day.',
            ],
            'ar' => [
                'الواجهة البرمجية: أولى الخدمات، العطل الرسمية والولايات والبلديات.',
                'الحساب: التسجيل مع تأكيد البريد الإلكتروني، ورموز الواجهة البرمجية. يمنح كل رمز الوصول إلى واجهة برمجية واحدة ويسمح بـ 1000 استدعاء في اليوم.',
            ],
        ],
        '1.1.0' => [
            'date' => '2026-12-10',
            'fr' => [
                'API : nouveau service des daïras. Les communes indiquent leur daïra.',
                'Outils : carte des wilayas au format GeoJSON.',
                "Compte : double authentification facultative, avec une application d'authentification (TOTP) et des codes de secours.",
            ],
            'en' => [
                'API: new dairas service. The communes give their daira.',
                'Tools: map of the wilayas in GeoJSON.',
                'Account: optional two-factor authentication, with an authenticator app (TOTP) and backup codes.',
            ],
            'ar' => [
                'الواجهة البرمجية: خدمة جديدة للدوائر. تذكر البلديات دائرتها.',
                'الأدوات: خريطة الولايات بصيغة GeoJSON.',
                'الحساب: مصادقة ثنائية اختيارية، بتطبيق مصادقة (TOTP) ورموز احتياطية.',
            ],
        ],
        '1.2.0' => [
            'date' => '2026-12-11',
            'fr' => [
                'API des jours fériés : le champ type et le filtre ?type= sont retirés.',
                "API : les réponses ont un en-tête ETag. Avec If-None-Match, l'API répond 304 quand les données n'ont pas changé.",
                "Documentation : chaque service a un formulaire pour appeler l'API depuis la page.",
                'Documentation : le fichier OpenAPI est disponible au téléchargement, pour Postman et les générateurs de clients.',
                "Site : une page affiche l'état de chaque API.",
                'Outils : wilayas, daïras et communes en CSV, JSON et SQL, et listes déroulantes à copier.',
                'Outils : six cartes GeoJSON (pays, wilayas, daïras et communes). Elles remplacent la carte unique des wilayas.',
                'Outils : cartes SVG des wilayas, avec ou sans les noms, en français et en arabe.',
                'Compte : téléchargement de vos données personnelles au format JSON.',
            ],
            'en' => [
                'Public holidays API: the type field and the ?type= filter are removed.',
                'API: the responses have an ETag header. With If-None-Match, the API answers 304 when the data did not change.',
                'Documentation: each service has a form to call the API from the page.',
                'Documentation: the OpenAPI file can be downloaded, for Postman and the client generators.',
                'Site: a page shows the status of each API.',
                'Tools: wilayas, daïras and communes in CSV, JSON and SQL, and dropdown lists to copy.',
                'Tools: six GeoJSON maps (country, wilayas, daïras and communes). They replace the single map of the wilayas.',
                'Tools: SVG maps of the wilayas, with or without the names, in French and in Arabic.',
                'Account: download of your personal data in JSON.',
            ],
            'ar' => [
                'واجهة العطل الرسمية: حُذف الحقل type والتصفية ?type=.',
                'الواجهة البرمجية: تحتوي الردود على الترويسة ETag. مع If-None-Match، ترد الواجهة بالرمز 304 عندما لا تتغير البيانات.',
                'التوثيق: لكل خدمة استمارة لاستدعاء الواجهة البرمجية من الصفحة.',
                'التوثيق: يمكن تنزيل ملف OpenAPI، لاستعماله في Postman ومولّدات العملاء.',
                'الموقع: صفحة تعرض حالة كل واجهة برمجية.',
                'الأدوات: الولايات والدوائر والبلديات بصيغ CSV و JSON و SQL، وقوائم منسدلة للنسخ.',
                'الأدوات: ست خرائط GeoJSON (البلد والولايات والدوائر والبلديات)، بدلًا من خريطة الولايات الوحيدة.',
                'الأدوات: خرائط SVG للولايات، مع الأسماء أو دونها، بالفرنسية والعربية.',
                'الحساب: تنزيل بياناتك الشخصية بصيغة JSON.',
            ],
        ],
        '1.2.1' => [
            'date' => '2026-12-11',
            'fr' => [
                "Newsletter : l'abonnement se confirme avec un bouton sur la page de confirmation. Ouvrir le lien de l'e-mail ne suffit plus.",
                "Newsletter : l'e-mail de confirmation explique comment se désabonner si vous n'avez pas demandé l'abonnement.",
                "Inscription : un lien de confirmation invalide affiche une page d'erreur 404 au lieu d'une erreur serveur.",
            ],
            'en' => [
                'Newsletter: the subscription is confirmed with a button on the confirmation page. Opening the link of the email is not enough any more.',
                'Newsletter: the confirmation email explains how to unsubscribe if you did not ask for the subscription.',
                'Registration: an invalid confirmation link shows a 404 error page instead of a server error.',
            ],
            'ar' => [
                'النشرة الإخبارية: يُؤكَّد الاشتراك بزر في صفحة التأكيد. لم يعد فتح رابط البريد الإلكتروني كافيًا.',
                'النشرة الإخبارية: يشرح بريد التأكيد كيفية إلغاء الاشتراك إذا لم تطلبه.',
                'التسجيل: يعرض رابط التأكيد غير الصالح صفحة الخطأ 404 بدلًا من خطأ في الخادم.',
            ],
        ],
        '1.3.0' => [
            'date' => '2026-12-12',
            'fr' => [
                "Accueil : la section des jeux de données présente aussi l'outil des cartes SVG.",
                "Pied de page : le nombre de visites depuis le lancement, les visites du jour et le nombre de visiteurs en ligne.",
                'Pied de page : le numéro de la version du site.',
                "Outils : chaque outil affiche le nombre de téléchargements de ses fichiers.",
            ],
            'en' => [
                'Home page: the datasets section also shows the SVG maps tool.',
                'Footer: the number of visits since the launch, the visits of the day and the number of visitors online.',
                'Footer: the version number of the site.',
                'Tools: each tool shows the number of downloads of its files.',
            ],
            'ar' => [
                'الصفحة الرئيسية: يعرض قسم مجموعات البيانات أداة خرائط SVG أيضًا.',
                'أسفل الصفحة: عدد الزيارات منذ الإطلاق، وزيارات اليوم، وعدد الزوار المتصلين الآن.',
                'أسفل الصفحة: رقم إصدار الموقع.',
                'الأدوات: تعرض كل أداة عدد مرات تنزيل ملفاتها.',
            ],
        ],
        '1.4.0' => [
            'date' => '2026-12-13',
            'fr' => [
                'API : les données suivent le découpage de 2026, en 69 wilayas. Les 108 communes des 11 nouvelles wilayas et leurs daïras ont un nouveau code.',
                "API : nouveau service « Position GPS », qui donne la commune, la daïra et la wilaya d'une position.",
                'Outils : calendrier des jours fériés, carte interactive des wilayas et carte des 1541 communes.',
                "Outils : données du territoire pour Laravel, Symfony, Django et Prisma, composants de formulaire et reconnaissance du nom d'une wilaya.",
                'Outils : les fichiers et les cartes suivent aussi les 69 wilayas. Les cartes SVG sont redessinées.',
            ],
            'en' => [
                'API: the data follow the division of 2026, in 69 wilayas. The 108 communes of the 11 new wilayas and their dairas have a new code.',
                'API: new GPS position service, which gives the commune, the daira and the wilaya of a position.',
                'Tools: calendar of the public holidays, interactive map of the wilayas and map of the 1,541 communes.',
                'Tools: territory data for Laravel, Symfony, Django and Prisma, form components and recognition of the name of a wilaya.',
                'Tools: the files and the maps also follow the 69 wilayas. The SVG maps are redrawn.',
            ],
            'ar' => [
                'الواجهة البرمجية: تتبع البيانات تقسيم 2026، إلى 69 ولاية. لبلديات الولايات الـ11 الجديدة، وعددها 108، ولدوائرها رموز جديدة.',
                'الواجهة البرمجية: خدمة جديدة «موقع GPS»، تعطي بلدية موقع ما ودائرته وولايته.',
                'الأدوات: تقويم العطل الرسمية، وخريطة تفاعلية للولايات، وخريطة البلديات الـ1541.',
                'الأدوات: بيانات الإقليم لـ Laravel و Symfony و Django و Prisma، ومكوّنات الاستمارات، والتعرف على اسم الولاية.',
                'الأدوات: تتبع الملفات والخرائط أيضًا الولايات الـ69. أُعيد رسم خرائط SVG.',
            ],
        ],
        '1.5.0' => [
            'date' => '2026-12-14',
            'fr' => [
                'API : nouveau service des codes postaux, avec leurs bureaux de poste, leurs quartiers, leurs villages et leur commune.',
                "API : nouveau service des taux de change officiels du dinar, publiés par la Banque d'Algérie.",
            ],
            'en' => [
                'API: new postal codes service, with their post offices, districts, villages and commune.',
                'API: new service of the official exchange rates of the dinar, published by the Bank of Algeria.',
            ],
            'ar' => [
                'الواجهة البرمجية: خدمة جديدة للرموز البريدية، مع مكاتب البريد والأحياء والقرى والبلدية.',
                'الواجهة البرمجية: خدمة جديدة لأسعار الصرف الرسمية للدينار، التي ينشرها بنك الجزائر.',
            ],
        ],
        '1.6.0' => [
            'date' => '2026-12-14',
            'fr' => [
                'API : nouveau service des vacances scolaires, par année scolaire, à partir de 2025-2026.',
            ],
            'en' => [
                'API: new school holidays service, by school year, from 2025-2026.',
            ],
            'ar' => [
                'الواجهة البرمجية: خدمة جديدة للعطل المدرسية، حسب السنة الدراسية، ابتداءً من 2025-2026.',
            ],
        ],
        '1.6.1' => [
            'date' => '2026-12-14',
            'fr' => [
                'Site : chaque erreur a sa page, avec une explication et des liens pour continuer.',
            ],
            'en' => [
                'Site: each error has its page, with an explanation and links to continue.',
            ],
            'ar' => [
                'الموقع: لكل خطأ صفحته، مع شرح وروابط للمتابعة.',
            ],
        ],
        '1.6.2' => [
            'date' => '2026-12-14',
            'fr' => [
                "Site : sur la page d'accueil, les jeux de données défilent trois par trois. Des boutons permettent d'avancer, de reculer ou d'arrêter le défilement.",
            ],
            'en' => [
                'Site: on the home page, the datasets scroll three by three. Buttons move forward, move back or stop the scrolling.',
            ],
            'ar' => [
                'الموقع: في الصفحة الرئيسية، تتوالى مجموعات البيانات ثلاثًا ثلاثًا. تتيح أزرار التقدم أو الرجوع أو إيقاف التمرير.',
            ],
        ],
        '1.6.3' => [
            'date' => '2026-12-14',
            'fr' => [
                "Administration : le menu a un lien « Mes tokens », vers les tokens de l'administrateur connecté.",
            ],
            'en' => [
                'Administration: the menu has a "My tokens" link, to the tokens of the signed-in administrator.',
            ],
            'ar' => [
                'الإدارة: تحتوي القائمة على رابط «رموزي» نحو رموز المدير المتصل.',
            ],
        ],
        '1.6.4' => [
            'date' => '2026-12-14',
            'fr' => [
                "Compte : les actions de l'adresse e-mail et de la double authentification sont des boutons.",
            ],
            'en' => [
                'Account: the actions of the email address and of the two-factor authentication are buttons.',
            ],
            'ar' => [
                'الحساب: أصبحت إجراءات البريد الإلكتروني والمصادقة الثنائية أزرارًا.',
            ],
        ],
        '1.7.0' => [
            'date' => '2026-12-15',
            'fr' => [
                "Administration : nouvelle page « E-mails envoyés ». Elle garde une copie de chaque e-mail du site, avec le résultat de l'envoi pour chaque destinataire. Une newsletter est un seul e-mail, avec tous ses abonnés.",
            ],
            'en' => [
                'Administration: new "Sent emails" page. It keeps a copy of each email of the site, with the result of the sending for each recipient. A newsletter is one email, with all its subscribers.',
            ],
            'ar' => [
                'الإدارة: صفحة جديدة «الرسائل المرسلة». تحتفظ بنسخة من كل رسالة يرسلها الموقع، مع نتيجة الإرسال لكل مستلم. النشرة الإخبارية رسالة واحدة مع جميع مشتركيها.',
            ],
        ],
        '1.7.1' => [
            'date' => '2026-12-15',
            'fr' => [
                "Site : nouveau logo, le croissant vert et l'étoile rouge du drapeau de l'Algérie, sur un fond vert très sombre. L'icône de l'onglet, les icônes de l'application et les images de partage changent aussi.",
            ],
            'en' => [
                'Site: new logo, the green crescent and the red star of the flag of Algeria, on a very dark green background. The icon of the tab, the icons of the app and the share images change too.',
            ],
            'ar' => [
                'الموقع: شعار جديد، الهلال الأخضر والنجمة الحمراء من علم الجزائر، على خلفية خضراء داكنة جدًا. تتغير أيضًا أيقونة التبويب وأيقونات التطبيق وصور المشاركة.',
            ],
        ],
        '1.7.2' => [
            'date' => '2026-12-15',
            'fr' => [
                "Compte : un bouton « Copier » à côté du nouveau token.",
                "Connexion : un membre qui avait ouvert une page de l'administration avant de se connecter arrive sur son compte, et non plus sur « Access Denied ».",
            ],
            'en' => [
                'Account: a "Copy" button next to the new token.',
                'Login: a member who opened a page of the administration before the login goes to the account page, and no longer to "Access Denied".',
            ],
            'ar' => [
                'الحساب: زر «نسخ» بجانب الرمز الجديد.',
                'تسجيل الدخول: العضو الذي فتح صفحة من الإدارة قبل تسجيل الدخول يصل إلى حسابه، وليس إلى «Access Denied».',
            ],
        ],
        '1.7.3' => [
            'date' => '2026-12-15',
            'fr' => [
                "Compte : dans l'historique des connexions, le drapeau du pays remplace son nom, devant l'adresse IP.",
            ],
            'en' => [
                'Account: in the login history, the flag of the country replaces its name, before the IP address.',
            ],
            'ar' => [
                'الحساب: في سجل تسجيلات الدخول، يحل علم البلد محل اسمه، أمام عنوان IP.',
            ],
        ],
        '1.7.4' => [
            'date' => '2026-12-16',
            'fr' => [
                "Compte : l'e-mail de mot de passe oublié part de la même adresse que les autres e-mails du site.",
            ],
            'en' => [
                'Account: the email of the forgotten password comes from the same address as the other emails of the site.',
            ],
            'ar' => [
                'الحساب: رسالة نسيان كلمة المرور تُرسل من نفس عنوان رسائل الموقع الأخرى.',
            ],
        ],
        '1.7.5' => [
            'date' => '2026-12-16',
            'fr' => [
                "Documentation : l'introduction ne répète plus la liste des services, qui reste dans le menu de gauche.",
            ],
            'en' => [
                'Documentation: the introduction no longer repeats the list of the services, which stays in the menu on the left.',
            ],
            'ar' => [
                'التوثيق: لم تعد المقدمة تكرر قائمة الخدمات، التي تبقى في القائمة الجانبية.',
            ],
        ],
    ];

    /**
     * @param array{date: string, fr: list<string>, en: list<string>, ar: list<string>} $data
     */
    public static function createVersion(string $version, array $data): ChangelogVersion
    {
        return (new ChangelogVersion())
            ->setVersion($version)
            ->setReleasedAt(new \DateTimeImmutable($data['date']))
            ->setChangesFr(implode("\n", $data['fr']))
            ->setChangesEn(implode("\n", $data['en']))
            ->setChangesAr(implode("\n", $data['ar']));
    }
}
