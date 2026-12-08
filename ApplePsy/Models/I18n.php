<?php
declare(strict_types=1);

/**
 * Gestion multilingue du Front Office (Français, Arabe, Anglais).
 */
final class I18n
{
    public const SUPPORTED = ['fr', 'ar', 'en'];

    public static function locale(): string
    {
        $lang = $_SESSION['apple_locale'] ?? 'fr';
        return in_array($lang, self::SUPPORTED, true) ? $lang : 'fr';
    }

    public static function setLocale(string $lang): void
    {
        if (in_array($lang, self::SUPPORTED, true)) {
            $_SESSION['apple_locale'] = $lang;
        }
    }

    public static function isRtl(): bool
    {
        return self::locale() === 'ar';
    }

    public static function t(string $key, ?string $fallback = null): string
    {
        $lang = self::locale();
        $dict = self::translations();
        if (isset($dict[$key][$lang])) {
            return $dict[$key][$lang];
        }
        if (isset($dict[$key]['fr'])) {
            return $dict[$key]['fr'];
        }
        return $fallback ?? $key;
    }

    /**
     * @return array<string, array{fr: string, ar: string, en: string}>
     */
    private static function translations(): array
    {
        return [
            'nav.platform' => [
                'fr' => 'PLATEFORME MEDLINK',
                'ar' => 'منصة ميدلينك',
                'en' => 'MEDLINK PLATFORM',
            ],
            'nav.home' => [
                'fr' => "Page d'accueil",
                'ar' => 'الصفحة الرئيسية',
                'en' => 'Home',
            ],
            'nav.nutrition' => [
                'fr' => 'Nutrition',
                'ar' => 'التغذية',
                'en' => 'Nutrition',
            ],
            'nav.mental_apple' => [
                'fr' => 'Santé mentale · APPLE',
                'ar' => 'الصحة النفسية · APPLE',
                'en' => 'Mental Health · APPLE',
            ],
            'nav.my_tests' => [
                'fr' => 'Mes tests',
                'ar' => 'اختباراتي',
                'en' => 'My tests',
            ],
            'nav.take_test' => [
                'fr' => 'Passer un test',
                'ar' => 'إجراء اختبار',
                'en' => 'Take a test',
            ],
            'nav.my_bilans' => [
                'fr' => 'Mes bilans',
                'ar' => 'تقاريري',
                'en' => 'My reports',
            ],
            'nav.assistance' => [
                'fr' => "Demande d'assistance",
                'ar' => 'طلب مساعدة',
                'en' => 'Assistance request',
            ],
            'nav.appointments' => [
                'fr' => 'Rendez-vous',
                'ar' => 'المواعيد',
                'en' => 'Appointments',
            ],
            'nav.marketplace' => [
                'fr' => 'Marketplace',
                'ar' => 'المتجر',
                'en' => 'Marketplace',
            ],
            'nav.soon' => [
                'fr' => 'À venir',
                'ar' => 'قريباً',
                'en' => 'Coming soon',
            ],
            'nav.confidential' => [
                'fr' => 'APPLE · Espace patient confidentiel',
                'ar' => 'APPLE · فضاء المريض السري',
                'en' => 'APPLE · Confidential patient space',
            ],
            'nav.language' => [
                'fr' => 'Langue',
                'ar' => 'اللغة',
                'en' => 'Language',
            ],
            'notif.goal_title' => [
                'fr' => 'Petit objectif atteint',
                'ar' => 'تم تحقيق هدف صغير',
                'en' => 'Small goal achieved',
            ],
            'notif.positive_title' => [
                'fr' => 'Notification positive du jour',
                'ar' => 'الإشعار الإيجابي لليوم',
                'en' => 'Daily positive note',
            ],
            'notif.wellness_title' => [
                'fr' => 'Notification pause bien-être',
                'ar' => 'إشعار استراحة العافية',
                'en' => 'Wellness break reminder',
            ],
            'notif.wellness_done' => [
                'fr' => 'Pause terminée ✓',
                'ar' => 'انتهت الاستراحة ✓',
                'en' => 'Break completed ✓',
            ],
            'notif.suggestion_title' => [
                'fr' => 'Suggestion personnalisée',
                'ar' => 'اقتراح مخصص',
                'en' => 'Personalized suggestion',
            ],
            'home.eyebrow' => [
                'fr' => 'ESPACE PATIENT · BIENVENUE',
                'ar' => 'فضاء المريض · مرحباً بكم',
                'en' => 'PATIENT SPACE · WELCOME',
            ],
            'home.hero_title_1' => [
                'fr' => 'Prenez soin de votre',
                'ar' => 'اعتنِ بـ',
                'en' => 'Take care of your',
            ],
            'home.hero_title_highlight' => [
                'fr' => 'santé mentale',
                'ar' => 'صحتك النفسية',
                'en' => 'mental health',
            ],
            'home.hero_title_2' => [
                'fr' => 'à votre rythme.',
                'ar' => 'على إيقاعك الخاص.',
                'en' => 'at your own pace.',
            ],
            'home.hero_desc' => [
                'fr' => 'Évaluez votre état émotionnel en quelques minutes, consultez vos bilans publiés et suivez vos progrès en toute confidentialité.',
                'ar' => 'قيّم حالتك العاطفية في دقائق، واطلع على تقاريرك المنشورة وتابع تقدمك بسرية تامة.',
                'en' => 'Assess your emotional well-being in minutes, review your published reports, and track your progress confidentially.',
            ],
            'home.cta_test' => [
                'fr' => 'Passer un test',
                'ar' => 'إجراء اختبار',
                'en' => 'Take a test',
            ],
            'home.cta_bilans' => [
                'fr' => 'Voir mes bilans',
                'ar' => 'عرض تقاريري',
                'en' => 'View my reports',
            ],
            'home.card1_title' => [
                'fr' => 'Questionnaire rapide',
                'ar' => 'استبيان سريع',
                'en' => 'Quick questionnaire',
            ],
            'home.card1_desc' => [
                'fr' => 'Six indicateurs simples pour exprimer votre ressenti actuel et calculer votre score automatiquement.',
                'ar' => 'ستة مؤشرات بسيطة للتعبير عن شعورك الحالي وحساب نتيجتك تلقائياً.',
                'en' => 'Six simple indicators to express how you feel and calculate your score automatically.',
            ],
            'home.card2_title' => [
                'fr' => 'Bilans validés',
                'ar' => 'تقارير معتمدة',
                'en' => 'Validated reports',
            ],
            'home.card2_desc' => [
                'fr' => 'Retrouvez les interprétations et recommandations publiées par votre équipe de suivi, téléchargeables en PDF.',
                'ar' => 'اطلع على التفسيرات والتوصيات المنشورة من فريق المتابعة، مع إمكانية تحميلها بصيغة PDF.',
                'en' => 'Access interpretations and recommendations published by your care team, downloadable as PDF.',
            ],
            'home.card3_title' => [
                'fr' => 'Confidentialité MEDLINK',
                'ar' => 'سرية ميدلينك',
                'en' => 'MEDLINK Confidentiality',
            ],
            'home.card3_desc' => [
                'fr' => 'Vos réponses restent strictement liées à votre session et protégées dans votre espace personnel.',
                'ar' => 'تبقى إجاباتك مرتبطة بجلستك ومحمية داخل فضائك الشخصي.',
                'en' => 'Your answers remain strictly tied to your session and protected in your personal space.',
            ],
            'weekly.eyebrow' => [
                'fr' => 'SUIVI PERSONNEL',
                'ar' => 'المتابعة الشخصية',
                'en' => 'PERSONAL TRACKING',
            ],
            'weekly.title' => [
                'fr' => 'Résumé hebdomadaire personnel',
                'ar' => 'الملخص الأسبوعي الشخصي',
                'en' => 'Personal weekly summary',
            ],
            'weekly.period' => [
                'fr' => '7 derniers jours',
                'ar' => 'آخر 7 أيام',
                'en' => 'Last 7 days',
            ],
            'weekly.tests' => [
                'fr' => 'Test(s) effectué(s)',
                'ar' => 'اختبار(ات) منجزة',
                'en' => 'Test(s) completed',
            ],
            'weekly.activities' => [
                'fr' => 'Activité(s) bien-être',
                'ar' => 'نشاط(ات) العافية',
                'en' => 'Wellness activity(ies)',
            ],
            'weekly.bilans' => [
                'fr' => 'Bilan(s) consulté(s)',
                'ar' => 'تقرير(ات) تمت معاينتها',
                'en' => 'Report(s) viewed',
            ],
            'home.disclaimer_label' => [
                'fr' => 'Information importante :',
                'ar' => 'معلومة مهمة:',
                'en' => 'Important notice:',
            ],
            'home.disclaimer_text' => [
                'fr' => "les questionnaires, bilans IA et réponses de l'assistant ont un rôle purement informatif et ne constituent pas un diagnostic médical. En cas de détresse ou de danger immédiat, contactez un professionnel de santé ou les secours (15, 112 ou 3114 en France).",
                'ar' => 'الاستبيانات وتقارير الذكاء الاصطناعي ذات طابع إعلامي فقط ولا تشكل تشخيصاً طبياً. في حالة الطوارئ، يرجى الاتصال بأخصائي صحة أو بخدمات الإسعاف.',
                'en' => 'questionnaires and AI reports are for informational purposes only and do not constitute a medical diagnosis. In case of immediate distress, contact a healthcare professional or emergency services.',
            ],
        ];
    }
}

function __(string $key, ?string $fallback = null): string
{
    return I18n::t($key, $fallback);
}
