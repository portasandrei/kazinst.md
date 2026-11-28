<?php

namespace Database\Seeders;

use App\Models\Page;
use Illuminate\Database\Seeder;

/**
 * Privacy policy for kazinst.md in Romanian and Russian (Law no. 195/2024 of the Republic of Moldova).
 *
 * It describes what this shop really processes: orders, call-back requests, the contact form, the chat
 * assistant and the strictly necessary cookies. Company details come from Admin → Settings through the
 * placeholders {company}, {idno}, {address}, {email}, {phone}, {site} and {domain} (see page_tokens()).
 *
 * Re-running overwrites the page text, so edit the policy in the admin only after the last run.
 */
class PrivacyPolicySeeder extends Seeder
{
    public function run(): void
    {
        Page::updateOrCreate(['slug' => 'privacy-policy'], [
            'title' => ['ro' => 'Politica de confidențialitate', 'ru' => 'Политика конфиденциальности'],
            'excerpt' => null,
            'content' => ['ro' => self::RO, 'ru' => self::RU],
            'seo_title' => ['ro' => 'Politica de confidențialitate | Kazinst', 'ru' => 'Политика конфиденциальности | Kazinst'],
            'seo_description' => [
                'ro' => 'Cum prelucrează Kazinst datele personale: comenzi, cereri de apel, formular de contact, chat și cookie-uri. Drepturile dvs. conform Legii nr. 195/2024.',
                'ru' => 'Как Kazinst обрабатывает персональные данные: заказы, заявки на звонок, форма связи, чат и cookie. Ваши права по Закону № 195/2024.',
            ],
            'status' => 'published',
            'type' => Page::TYPE_PAGE,
            'seo_noindex' => false,
        ]);
    }

    private const RO = <<<'HTML'
<p><em>Ultima actualizare: 28 noiembrie 2026</em></p>
<p>Această politică explică ce date personale colectează magazinul online <strong>{domain}</strong>, de ce le folosim, cât timp le păstrăm și ce drepturi aveți. Prelucrăm datele conform Legii Republicii Moldova nr. 195/2024 privind protecția datelor cu caracter personal.</p>

<h2>1. Cine suntem</h2>
<p>Operatorul datelor este <strong>{company}</strong>{idno}, cu sediul la {address}.</p>
<p>Pentru orice întrebare despre datele dvs. ne puteți scrie la <a href="mailto:{email}">{email}</a> sau ne puteți suna la {phone}.</p>

<h2>2. Ce date colectăm și de ce</h2>
<h3>Comenzi din magazin</h3>
<p>Când plasați o comandă colectăm numele, telefonul, adresa de email, orașul și adresa de livrare (dacă alegeți livrarea), comentariul și produsele comandate. Le folosim ca să confirmăm comanda, să o livrăm sau să o pregătim pentru ridicare, să vă trimitem confirmarea pe email și să emitem documentele de vânzare și garanție.</p>
<p><strong>Temei:</strong> încheierea și executarea contractului de vânzare și obligațiile legale contabile și fiscale.</p>

<h3>Cereri de apel, service și ofertă</h3>
<p>Formularele „Solicită apel”, „Programează un tehnician” și cererile de ofertă colectează numele, telefonul, mesajul, tipul cererii, produsul vizat și pagina de pe care ați scris. Le folosim ca să vă sunăm înapoi și să organizăm montajul, punerea în funcțiune, deservirea tehnică sau reparația.</p>
<p><strong>Temei:</strong> demersurile făcute la cererea dvs. înainte de încheierea unui contract, respectiv consimțământul dvs.</p>

<h3>Formularul de contact</h3>
<p>Formularul de pe pagina Contacte colectează numele, emailul, telefonul (opțional), subiectul și mesajul. Pentru protecția împotriva mesajelor automate (spam) păstrăm și o amprentă criptată a adresei IP, din care adresa nu poate fi refăcută, precum și tipul de browser.</p>
<p><strong>Temei:</strong> consimțământul dvs. pentru a vă răspunde și interesul nostru legitim de a proteja site-ul.</p>

<h3>Asistentul de chat</h3>
<p>Dacă folosiți chatul, păstrăm mesajele conversației, limba, pagina de pe care ați scris și adresa IP. Dacă lăsați în chat numele și telefonul, acestea devin o cerere de apel, ca mai sus.</p>
<p>Răspunsurile pot fi generate cu ajutorul unui serviciu de inteligență artificială (OpenAI). În acest caz, textul mesajelor este transmis acestui furnizor doar pentru a genera răspunsul. Vă rugăm să nu scrieți în chat date sensibile, de exemplu date despre sănătate, date bancare sau parole.</p>
<p><strong>Temei:</strong> consimțământul dvs., exprimat prin folosirea chatului.</p>

<h3>Securitate și funcționarea site-ului</h3>
<p>Serverul înregistrează automat date tehnice: adresa IP, data și ora, pagina accesată și browserul. Le folosim pentru a menține site-ul sigur, a limita încercările abuzive și a investiga erorile.</p>
<p><strong>Temei:</strong> interesul nostru legitim.</p>

<p>Nu folosim datele dvs. pentru decizii automate cu efecte juridice și nu le vindem. Nu vă trimitem mesaje publicitare fără acordul dvs. separat.</p>

<h2>3. Cookie-uri</h2>
<p>Site-ul folosește doar cookie-uri strict necesare funcționării:</p>
<ul>
<li>cookie-ul de sesiune, care ține minte coșul de cumpărături și conversația din chat;</li>
<li>cookie-ul de securitate XSRF-TOKEN, care protejează formularele împotriva atacurilor.</li>
</ul>
<p>Ele expiră la scurt timp după închiderea browserului sau după câteva ore de inactivitate. Nu folosim cookie-uri de analiză sau de publicitate și nu includem rețele de urmărire. Dacă vom adăuga astfel de instrumente, vom cere mai întâi acordul dvs.</p>

<h2>4. Cui transmitem datele</h2>
<p>Datele sunt accesibile doar angajaților Kazinst care au nevoie de ele: vânzări, service și contabilitate. Le transmitem numai când este necesar, către:</p>
<ul>
<li>serviciile de curierat, pentru livrarea comenzii (nume, telefon, adresă);</li>
<li>centrele de service autorizate ale producătorilor, pentru lucrări în garanție;</li>
<li>furnizorul de găzduire web și de email, care stochează datele în numele nostru;</li>
<li>furnizorul serviciului de inteligență artificială al chatului, doar textul mesajelor;</li>
<li>autoritățile publice, atunci când legea ne obligă.</li>
</ul>
<p>Toți acești destinatari au obligația să păstreze confidențialitatea datelor.</p>

<h2>5. Transfer în afara Republicii Moldova</h2>
<p>Când chatul folosește serviciul OpenAI, textul mesajelor poate fi prelucrat pe servere din Statele Unite sau din Uniunea Europeană. Transferul se face doar cu garanțiile cerute de Legea nr. 195/2024, cum ar fi clauzele contractuale standard. Celelalte date rămân la furnizorul nostru de găzduire.</p>

<h2>6. Cât timp păstrăm datele</h2>
<ul>
<li><strong>Comenzi și documente de vânzare:</strong> pe durata garanției și apoi cât cere legislația contabilă și fiscală.</li>
<li><strong>Cereri de apel, service și ofertă:</strong> cel mult 2 ani de la ultimul contact, dacă nu devin comandă.</li>
<li><strong>Mesaje din formularul de contact:</strong> cel mult 2 ani. Mesajele marcate ca spam se șterg periodic.</li>
<li><strong>Conversații din chat:</strong> cel mult 12 luni.</li>
<li><strong>Jurnale tehnice ale serverului:</strong> cel mult 30 de zile, cu excepția cazurilor în care sunt necesare pentru investigarea unui incident.</li>
</ul>
<p>După aceste termene, datele sunt șterse sau anonimizate.</p>

<h2>7. Cum protejăm datele</h2>
<p>Site-ul funcționează exclusiv prin conexiune criptată (HTTPS). Accesul la panoul de administrare este limitat prin conturi personale, roluri și parole. Formularele sunt protejate împotriva atacurilor automate. Parolele sunt păstrate doar în formă criptată ireversibil. Facem copii de rezervă și limităm accesul la date la persoanele care au nevoie de ele.</p>

<h2>8. Drepturile dumneavoastră</h2>
<p>Conform Legii nr. 195/2024 aveți dreptul:</p>
<ul>
<li>să fiți informat despre prelucrarea datelor și să primiți o copie a lor (dreptul de acces);</li>
<li>să cereți corectarea datelor inexacte sau incomplete;</li>
<li>să cereți ștergerea datelor („dreptul de a fi uitat”), dacă nu mai avem un temei legal să le păstrăm;</li>
<li>să cereți restricționarea prelucrării;</li>
<li>să primiți datele într-un format structurat și să le transmiteți altui operator (portabilitate);</li>
<li>să vă opuneți prelucrării bazate pe interesul nostru legitim;</li>
<li>să vă retrageți oricând consimțământul, fără a afecta prelucrarea făcută înainte;</li>
<li>să nu faceți obiectul unei decizii bazate exclusiv pe prelucrare automată.</li>
</ul>
<p>Pentru a vă exercita drepturile, scrieți-ne la <a href="mailto:{email}">{email}</a>. Vă răspundem în cel mult 30 de zile. Pentru a vă proteja datele, s-ar putea să vă cerem să confirmăm identitatea.</p>

<h2>9. Minori</h2>
<p>Magazinul se adresează persoanelor adulte. Nu colectăm intenționat date despre copii. Dacă aflați că un minor ne-a transmis date fără acordul părinților, scrieți-ne și le vom șterge.</p>

<h2>10. Plângeri</h2>
<p>Dacă considerați că v-am încălcat drepturile, vă rugăm să ne scrieți mai întâi; încercăm să rezolvăm orice problemă rapid. Aveți și dreptul să depuneți o plângere la autoritatea de supraveghere:</p>
<p>Centrul Național pentru Protecția Datelor cu Caracter Personal<br>MD-2004, mun. Chișinău, str. Serghei Lazo nr. 48<br>Tel.: (022) 820 801 · Email: <a href="mailto:centru@datepersonale.md">centru@datepersonale.md</a> · <a href="https://datepersonale.md" target="_blank" rel="noopener">datepersonale.md</a></p>

<h2>11. Modificări</h2>
<p>Putem actualiza această politică atunci când se schimbă serviciile noastre sau legislația. Versiunea în vigoare este mereu publicată pe această pagină, cu data ultimei actualizări.</p>
HTML;

    private const RU = <<<'HTML'
<p><em>Последнее обновление: 28 ноября 2026 года</em></p>
<p>Эта политика объясняет, какие персональные данные собирает интернет-магазин <strong>{domain}</strong>, зачем мы их используем, сколько храним и какие у вас есть права. Мы обрабатываем данные в соответствии с Законом Республики Молдова № 195/2024 о защите персональных данных.</p>

<h2>1. Кто мы</h2>
<p>Оператор данных — <strong>{company}</strong>{idno}, адрес: {address}.</p>
<p>По любым вопросам о ваших данных пишите на <a href="mailto:{email}">{email}</a> или звоните по телефону {phone}.</p>

<h2>2. Какие данные мы собираем и зачем</h2>
<h3>Заказы в магазине</h3>
<p>При оформлении заказа мы собираем имя, телефон, адрес электронной почты, город и адрес доставки (если выбрана доставка), комментарий и заказанные товары. Мы используем их, чтобы подтвердить заказ, доставить его или подготовить к самовывозу, отправить подтверждение на email и оформить документы продажи и гарантии.</p>
<p><strong>Основание:</strong> заключение и исполнение договора купли-продажи и требования бухгалтерского и налогового законодательства.</p>

<h3>Заявки на звонок, сервис и коммерческое предложение</h3>
<p>Формы «Заказать звонок», «Вызвать мастера» и запросы предложения собирают имя, телефон, сообщение, тип заявки, интересующий товар и страницу, с которой вы написали. Мы используем их, чтобы перезвонить вам и организовать монтаж, ввод в эксплуатацию, техническое обслуживание или ремонт.</p>
<p><strong>Основание:</strong> действия по вашей просьбе до заключения договора, а также ваше согласие.</p>

<h3>Форма обратной связи</h3>
<p>Форма на странице «Контакты» собирает имя, email, телефон (необязательно), тему и сообщение. Для защиты от автоматических сообщений (спама) мы также храним зашифрованный отпечаток IP-адреса, по которому сам адрес восстановить нельзя, и тип браузера.</p>
<p><strong>Основание:</strong> ваше согласие на получение ответа и наш законный интерес в защите сайта.</p>

<h3>Чат-ассистент</h3>
<p>Если вы пользуетесь чатом, мы сохраняем сообщения разговора, язык, страницу, с которой вы написали, и IP-адрес. Если вы оставите в чате имя и телефон, они становятся заявкой на звонок, как описано выше.</p>
<p>Ответы могут создаваться с помощью сервиса искусственного интеллекта (OpenAI). В этом случае текст сообщений передаётся этому поставщику только для формирования ответа. Пожалуйста, не пишите в чат чувствительные данные: сведения о здоровье, банковские данные или пароли.</p>
<p><strong>Основание:</strong> ваше согласие, выраженное использованием чата.</p>

<h3>Безопасность и работа сайта</h3>
<p>Сервер автоматически записывает технические данные: IP-адрес, дату и время, открытую страницу и браузер. Мы используем их, чтобы поддерживать безопасность сайта, ограничивать злоупотребления и расследовать ошибки.</p>
<p><strong>Основание:</strong> наш законный интерес.</p>

<p>Мы не принимаем на основе ваших данных автоматических решений с юридическими последствиями и не продаём их. Рекламные сообщения отправляем только с вашего отдельного согласия.</p>

<h2>3. Файлы cookie</h2>
<p>Сайт использует только cookie, строго необходимые для работы:</p>
<ul>
<li>сессионный cookie, который запоминает корзину и разговор в чате;</li>
<li>защитный cookie XSRF-TOKEN, который защищает формы от атак.</li>
</ul>
<p>Они удаляются вскоре после закрытия браузера или после нескольких часов неактивности. Мы не используем аналитические или рекламные cookie и не подключаем сети отслеживания. Если мы добавим такие инструменты, сначала попросим вашего согласия.</p>

<h2>4. Кому мы передаём данные</h2>
<p>Доступ к данным есть только у сотрудников Kazinst, которым они нужны для работы: продажи, сервис и бухгалтерия. Мы передаём данные только при необходимости:</p>
<ul>
<li>курьерским службам — для доставки заказа (имя, телефон, адрес);</li>
<li>авторизованным сервисным центрам производителей — для гарантийных работ;</li>
<li>хостинг-провайдеру и почтовому сервису, которые хранят данные по нашему поручению;</li>
<li>поставщику сервиса искусственного интеллекта для чата — только текст сообщений;</li>
<li>государственным органам — когда этого требует закон.</li>
</ul>
<p>Все получатели обязаны соблюдать конфиденциальность данных.</p>

<h2>5. Передача данных за пределы Республики Молдова</h2>
<p>Когда чат использует сервис OpenAI, текст сообщений может обрабатываться на серверах в США или Европейском союзе. Передача осуществляется только с гарантиями, которых требует Закон № 195/2024, например со стандартными договорными условиями. Остальные данные хранятся у нашего хостинг-провайдера.</p>

<h2>6. Сколько мы храним данные</h2>
<ul>
<li><strong>Заказы и документы продажи:</strong> в течение гарантийного срока, а затем столько, сколько требует бухгалтерское и налоговое законодательство.</li>
<li><strong>Заявки на звонок, сервис и предложение:</strong> не более 2 лет с последнего контакта, если они не стали заказом.</li>
<li><strong>Сообщения из формы обратной связи:</strong> не более 2 лет. Сообщения, отмеченные как спам, регулярно удаляются.</li>
<li><strong>Разговоры в чате:</strong> не более 12 месяцев.</li>
<li><strong>Технические журналы сервера:</strong> не более 30 дней, кроме случаев, когда они нужны для расследования инцидента.</li>
</ul>
<p>По истечении этих сроков данные удаляются или обезличиваются.</p>

<h2>7. Как мы защищаем данные</h2>
<p>Сайт работает только через зашифрованное соединение (HTTPS). Доступ к панели управления ограничен личными учётными записями, ролями и паролями. Формы защищены от автоматических атак. Пароли хранятся только в необратимо зашифрованном виде. Мы делаем резервные копии и ограничиваем доступ к данным только теми, кому он нужен.</p>

<h2>8. Ваши права</h2>
<p>По Закону № 195/2024 вы имеете право:</p>
<ul>
<li>получать информацию об обработке ваших данных и их копию (право на доступ);</li>
<li>требовать исправления неточных или неполных данных;</li>
<li>требовать удаления данных («право на забвение»), если у нас больше нет законного основания их хранить;</li>
<li>требовать ограничения обработки;</li>
<li>получить свои данные в структурированном формате и передать их другому оператору (переносимость);</li>
<li>возражать против обработки, основанной на нашем законном интересе;</li>
<li>в любой момент отозвать согласие; это не влияет на обработку, выполненную до отзыва;</li>
<li>не подвергаться решению, основанному исключительно на автоматической обработке.</li>
</ul>
<p>Чтобы воспользоваться своими правами, напишите нам на <a href="mailto:{email}">{email}</a>. Мы ответим не позднее чем через 30 дней. Для защиты ваших данных мы можем попросить подтвердить личность.</p>

<h2>9. Несовершеннолетние</h2>
<p>Магазин предназначен для взрослых. Мы намеренно не собираем данные детей. Если вы узнали, что несовершеннолетний передал нам данные без согласия родителей, напишите нам, и мы их удалим.</p>

<h2>10. Жалобы</h2>
<p>Если вы считаете, что мы нарушили ваши права, пожалуйста, сначала напишите нам: мы постараемся быстро решить вопрос. Вы также вправе подать жалобу в надзорный орган:</p>
<p>Национальный центр по защите персональных данных (Centrul Național pentru Protecția Datelor cu Caracter Personal)<br>MD-2004, мун. Кишинэу, ул. Серджиу Лазо, 48<br>Тел.: (022) 820 801 · Email: <a href="mailto:centru@datepersonale.md">centru@datepersonale.md</a> · <a href="https://datepersonale.md" target="_blank" rel="noopener">datepersonale.md</a></p>

<h2>11. Изменения</h2>
<p>Мы можем обновлять эту политику при изменении наших услуг или законодательства. Действующая версия всегда опубликована на этой странице с датой последнего обновления.</p>
HTML;
}
