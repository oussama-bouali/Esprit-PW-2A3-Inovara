# Validation 10 | Module C

## المعايير والأدلة

| المعيار | الوزن | الحالة |
|---|---:|---|
| CRUD المستخدمين | 10 | الوظائف ضمن كود الفريق. تحققنا من أعمدة المستخدمين بالقراءة فقط. إنشاء الحسابات وتحديثها وحذفها وتغيير أدوارها غير مختبرة وظيفياً. |
| وظائف الوحدة والأدوار | 10 | دُمجت مسارات الإعلان والطلب والإشراف. نجحت اختبارات المسارات للزائر وقراءة المستودع. يلزم عرض العمليات بحسابات فعلية. |
| الأمان والجلسات | 12 | روجعت شروط الدور والملكية والجلسة وCSRF وPDO. نجح اختبار إعادة توجيه الزائر ورفض PUT واختبار إخراج HTML. اختبارات الحسابات الفعلية وتغير الحالة غير منفذة. |
| فهم البنية | 8 | MVC وعلاقات UML وملكية البيانات موثقة. |
| تحقق PHP وJavaScript | 15 | نجح 38 فحص PHP واختبار JavaScript المعزول للإجراءات التسعة. |
| تكامل UX/UI | 15 | نجح عرض القالبين باستخدام بيانات اختبار. العرض المرئي في Chrome وتجاوب الصفحات بحسابات فعلية غير مختبرين. |
| Git/GitHub والمساهمة | 10 | حُفظت مساهمة `78759b4` وأضيفت التزامات في فرع معزول. فشل تحديث المراجع البعيدة. |
| GitHub Project Board | 5 | بطاقات محلية جاهزة. حالة اللوحة ومعرفات Issues غير متحققة. |
| README والتسمية | 5 | توثيق مستقل مرتبط بالملفات الحالية. README الفريق محفوظ. |
| استخدام Codex | 10 | استخدم للمقارنة والدمج المعزول ودعم التحقق والاختبارات والتوثيق. تظل المساهمة التاريخية المثبتة موثقة في `78759b4`. |

الأوزان من شبكة العمل المتاحة. لا تُحتسب درجة نهائية قبل مراجعة التقييم وإتمام العرض.

## الاختبارات المنفذة

- PHP 8.4.28 مع `pdo_mysql`. نجح lint على ثمانية ملفات PHP مضافة أو معدلة وعلى نموذج الإعلان التاريخي، ونجح `php tests/module-c.php`.
- Node.js 22.23.1. نجح `node --check public/js/module-c-validation.js` و`node tests/module-c-validation.cjs`.
- HTTP محلي. أعاد GET وPOST دون جلسة مصادق عليها `303` إلى تسجيل الدخول للمسارين. أعاد PUT الرمز `405` وأعيد ملف JavaScript بالرمز `200`.
- MySQL للقراءة فقط. نجح فحص أعمدة `users` و`annonces_residus` و`demandes_residus` باستخدام `SELECT ... LIMIT 0`. نجحت أربع قراءات عبر مستودع الوحدة. لم تنفذ أي كتابة أو ترحيل.
- عرض القالبين ببيانات اصطناعية. تحققنا من ظهور حقل CSRF وإخراج عنوان يتضمن علامات HTML بصيغة مهربة.
- أبلغ صاحب المشروع عن نجاح ست عمليات يدوية في نسخة سابقة. يوضح [دليل العرض](module-c.md) خطوات إعادة تنفيذها واختبار التعديل والإغلاق والرفض والإلغاء واختبار الأدوار والملكية بحسابات عرض معتمدة.


## التاريخ والتكامل

- الفرع `review/module-c-validation-10` مبني على `4286d3b` من `feature/Résidus`، مع بقاء `78759b4` في تاريخه. أُنشئت مساحة العمل باستخدام `git worktree` داخل نسخة من المستودع التاريخي.
- حين تعذّر الاتصال بـ GitHub على المنفذ 443، بقيت مراجع المقارنة عند `origin/main = 902d9da` و`origin/feature/Résidus = 78759b4`. كان الفرع الشخصي متقدماً بعشرة التزامات على المرجع البعيد المحفوظ. يشمل ذلك تسعة التزامات موجودة في main ودمجها في الفرع الشخصي.
- حُفظت شجرة العمل التاريخية بتعديلاتها وصفحاتها المتخصصة. النسخة الملتزم بها كانت تستخدم بيانات تجريبية. تستخدم نسخة المراجعة صفحتي FrontOffice وBackOffice مع المستودع الفعلي. يدعم نموذج الطلب الاسمين `getAnnonceId()` و`getIdAnnonce()`.
- التغييران المشتركان محصوران في السماح بـ GET وPOST لمساري الوحدة في `index.php` وإسناد مسار الإدارة مباشرة إلى متحكم الوحدة في `app/routes.php`. بقيت المصادقة والقوالب المشتركة و`AdminController` ضمن النسخة الأساسية.
- الالتزام `23490ed` يدمج الوظائف والتحقق على الجانبين. الالتزام `f1cbdbe` يضيف الاختبارات. تجمع وثائق الوحدة تقرير الاختبار ودليل العرض والتحضير الشفوي ومخطط SQL وبطاقات اللوحة.

## قبل النشر

1. حدّث مراجع GitHub عندما يتوفر الاتصال، وقارن الفرع مع `origin/main` و`origin/feature/Résidus` مجدداً.
2. افحص إمكانية التقديم المباشر إلى `feature/Résidus` بحساب الفريق. اعرض الاختلافات للمراجعة إذا تغير أي مرجع بعيد. تبقى شجرة العمل التاريخية مصدر التعديلات المحلية المحفوظة.
3. نفّذ العرض على حسابين للمزارعين وحساب إداري. تتطلب عمليات الكتابة إذناً منفصلاً وبيئة عرض معتمدة.
4. بعد الإذن بالنشر وتأكيد أن التحديث تقديم مباشر، ادفع فرع المراجعة إلى فرع الفريق الشخصي بالطريقة المعتادة. افتح PR بعد الإذن، واجعل `feature/Résidus` فرع المقارنة و`main` الفرع الأساسي. اربط البطاقات بمعرّفات Issues بعد التحقق منها.

[Issues المستودع](https://github.com/oussama-bouali/Inovara-Projet-web/issues) · [Project Board](https://github.com/oussama-bouali/Inovara-Projet-web/projects) · [بطاقات الوحدة](module-c-project-board.md)

## مسودة Pull Request

**Titre** — Module C · Gestion des résidus agricoles et Validation 10

Intègre la publication, la consultation, la modification et la fermeture des annonces, le suivi des demandes et la modération administrative. Les routes du module conservent les contrôles de session et de rôle du projet. Les formulaires sont validés côté PHP et JavaScript. Le dépôt PDO applique les règles de propriété et d’état.

Vérifications locales réussies. Lint PHP, 38 contrôles PHP, suite JavaScript, méthodes HTTP et redirection anonyme, rendu des deux vues avec des données fictives, schéma et requêtes MySQL en lecture seule. Les scénarios authentifiés avec écritures, la gestion des utilisateurs et la revue visuelle restent à valider sur l’environnement de démonstration. L’acceptation d’une demande ne réserve pas de stock.

La contribution UML historique est conservée dans `78759b4`. Codex a servi à comparer les versions, intégrer les changements dans un espace isolé et vérifier les tests et la documentation. Lier les Issues de développement, de validation et de démonstration à leurs cartes après vérification de leurs références.
