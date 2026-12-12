<?php

namespace App\Service\Docs;

use App\Entity\Docs\ChangelogVersion;

/**
 * The versions of the site before the changelog moved to the database. The command
 * app:docs:sync-changelog and the fixtures create them. The administrators add the next
 * versions in the back office, not here.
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
