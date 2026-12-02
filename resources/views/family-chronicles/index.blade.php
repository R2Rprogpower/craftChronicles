<!doctype html>
<html lang="ru">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Семейная летопись</title>
    <link rel="stylesheet" href="{{ asset('css/family-chronicles.css') }}">
</head>
<body>
<a class="fc-skip-link" href="#familyChronicles">Перейти к содержанию семейной летописи</a>
<main class="fc-shell" id="familyChronicles" tabindex="-1"
      data-state-url="{{ route('family-chronicles.state', [], false) }}"
      data-workspaces-url="{{ route('family-chronicles.workspaces.index', [], false) }}"
      data-workspace-store-url="{{ route('family-chronicles.workspaces.store', [], false) }}"
      data-workspace-invite-template="{{ route('family-chronicles.workspaces.invitations.store', ['workspace' => '__ID__'], false) }}"
      data-person-sharing-template="{{ route('family-chronicles.people.sharing.update', ['person' => '__ID__'], false) }}"
      data-people-url="{{ route('family-chronicles.people.store', [], false) }}"
      data-person-update-template="{{ route('family-chronicles.people.update', ['person' => '__ID__'], false) }}"
      data-biography-template="{{ route('family-chronicles.people.biography', ['person' => '__ID__'], false) }}"
      data-json-export-template="{{ route('family-chronicles.people.exports.json', ['person' => '__ID__'], false) }}"
      data-gedcom-export-template="{{ route('family-chronicles.people.exports.gedcom', ['person' => '__ID__'], false) }}"
      data-archive-export-template="{{ route('family-chronicles.people.exports.archive', ['person' => '__ID__'], false) }}"
      data-relative-store-template="{{ route('family-chronicles.relatives.store', ['person' => '__ID__'], false) }}"
      data-relative-delete-template="{{ route('family-chronicles.relatives.destroy', ['relative' => '__ID__'], false) }}"
      data-graph-url="{{ route('family-chronicles.graph', [], false) }}"
      data-relationship-store-template="{{ route('family-chronicles.relationships.store', ['person' => '__ID__'], false) }}"
      data-relationship-update-template="{{ route('family-chronicles.relationships.update', ['relationship' => '__ID__'], false) }}"
      data-relationship-delete-template="{{ route('family-chronicles.relationships.destroy', ['relationship' => '__ID__'], false) }}"
      data-research-url="{{ route('family-chronicles.research.index', [], false) }}"
      data-discovery-url="{{ route('family-chronicles.discovery.index', [], false) }}"
      data-event-store-url="{{ route('family-chronicles.events.store', [], false) }}"
      data-event-delete-template="{{ route('family-chronicles.events.destroy', ['event' => '__ID__'], false) }}"
      data-event-attachment-store-template="{{ route('family-chronicles.events.attachments.store', ['event' => '__EVENT__', 'attachment' => '__ATTACHMENT__'], false) }}"
      data-event-attachment-delete-template="{{ route('family-chronicles.events.attachments.destroy', ['event' => '__EVENT__', 'attachment' => '__ATTACHMENT__'], false) }}"
      data-claim-store-url="{{ route('family-chronicles.claims.store', [], false) }}"
      data-claim-delete-template="{{ route('family-chronicles.claims.destroy', ['claim' => '__ID__'], false) }}"
      data-medical-index-template="{{ route('family-chronicles.medical.index', ['person' => '__ID__'], false) }}"
      data-medical-store-template="{{ route('family-chronicles.medical.store', ['person' => '__ID__'], false) }}"
      data-medical-delete-template="{{ route('family-chronicles.medical.destroy', ['record' => '__ID__'], false) }}"
      data-answers-url="{{ route('family-chronicles.answers.store', [], false) }}"
      data-attachment-store-template="{{ route('family-chronicles.attachments.store', ['answer' => '__ID__'], false) }}"
      data-upload-start-template="{{ route('family-chronicles.uploads.start', ['answer' => '__ID__'], false) }}"
      data-upload-chunk-template="{{ route('family-chronicles.uploads.chunks.store', ['upload' => '__UPLOAD__', 'index' => '__INDEX__'], false) }}"
      data-upload-complete-template="{{ route('family-chronicles.uploads.complete', ['upload' => '__UPLOAD__'], false) }}"
      data-attachment-update-template="{{ route('family-chronicles.attachments.update', ['attachment' => '__ID__'], false) }}"
      data-attachment-delete-template="{{ route('family-chronicles.attachments.destroy', ['attachment' => '__ID__'], false) }}">
    @if (str_ends_with(auth()->user()->email, '@demo.craftchronicles.invalid'))
        <aside class="fc-card fc-demo-notice" role="note" aria-labelledby="demoAccountTitle">
            <h2 id="demoAccountTitle">Временный тестовый аккаунт</h2>
            <p><strong>Не вводите ничего личного.</strong> Используйте только вымышленные имена, истории и безопасные тестовые файлы.</p>
            <p>Для приглашения другого тестировщика создайте его вымышленную карточку и отправьте сгенерированную ссылку.</p>
            <p>Аккаунт удалится через 7 дней. После выхода войти в него снова не получится.</p>
        </aside>
    @endif

    <header class="fc-header">
        <div>
            <p class="fc-eyebrow">Craft Chronicles</p>
            <h1>Семейная летопись</h1>
            <p class="fc-lead">Сохраняйте воспоминания спокойно, по одному вопросу за раз.</p>
        </div>
        <div class="fc-header-meta">
            <span>{{ auth()->user()->name }}</span>
            <a href="{{ route('dashboard') }}">В кабинет</a>
        </div>
    </header>

    <details class="fc-card fc-profile" id="familySpacesDetails">
        <summary>Семейные пространства и совместный доступ</summary>
        <p class="fc-profile-intro">Старые профили остаются приватными. Доступ появляется только после явного выбора пространства и режима «Доступно семье».</p>
        <div id="familySpaceList" class="fc-research-list" aria-live="polite"></div>
        <form id="familySpaceForm" class="fc-relative-form">
            <label>Название пространства
                <input name="name" required maxlength="120" placeholder="Например: Семья Рагимовых">
            </label>
            <label class="fc-profile-notes">Описание
                <input name="description" maxlength="2000" placeholder="Необязательно">
            </label>
            <button class="fc-button fc-button-secondary" type="submit">Создать пространство</button>
        </form>
        <form id="familyInviteForm" class="fc-relative-form" hidden>
            <label>Пространство
                <select name="family_workspace_id" id="inviteWorkspace" required></select>
            </label>
            <label>Роль
                <select name="role" id="inviteRole" required>
                    <option value="viewer">Читатель</option>
                    <option value="researcher">Исследователь</option>
                    <option value="contributor">Участник</option>
                    <option value="admin">Администратор</option>
                </select>
            </label>
            <label>Кого приглашаете
                <select name="intended_person_id" id="invitePerson" required>
                    <option value="">Выберите человека</option>
                </select>
            </label>
            <p class="fc-profile-intro">Ссылка одноразовая и действует 7 дней. Отправляйте её только нужному человеку: доступ получит тот, кто первым примет приглашение.</p>
            <button class="fc-button fc-button-secondary" type="submit">Создать приглашение</button>
        </form>
        <div id="familyInviteResult" class="fc-profile-intro" aria-live="polite"></div>
    </details>

    <section class="fc-card fc-person-panel" aria-labelledby="peopleTitle">
        <div>
            <h2 id="peopleTitle">О чьей жизни рассказываем?</h2>
            <div class="fc-person-list" id="personList" role="group" aria-label="Профили людей" aria-live="polite"></div>
        </div>
        <details class="fc-add-person" id="addPersonDetails">
            <summary>+ Добавить человека</summary>
            <form id="personForm">
                <label>Имя
                    <input name="name" required maxlength="120" autocomplete="name">
                </label>
                <label>Дата рождения
                    <input name="birth_date" type="date" max="{{ now()->toDateString() }}">
                </label>
                <label>Кем приходится
                    <input name="relationship" maxlength="80" placeholder="Например: мама">
                </label>
                <button class="fc-button fc-button-primary" type="submit">Сохранить</button>
            </form>
        </details>

    </section>

    <section class="fc-card fc-progress" aria-label="Прогресс">
        <div class="fc-progress-copy">
            <strong id="progressLabel">0 из {{ $questionCount }}</strong>
            <span>вопросов получили ответ</span>
        </div>
        <div class="fc-progress-track" role="progressbar" aria-labelledby="progressLabel" aria-valuemin="0" aria-valuemax="100" aria-valuenow="0">
            <span id="progressBar"></span>
        </div>
    </section>

    <section class="fc-workspace" id="workspace" hidden>
        <details class="fc-card fc-profile" id="profileDetails">
            <summary>Профиль человека и родственники</summary>
            <p class="fc-profile-intro">Эти данные помогают скрывать неподходящие вопросы и подставлять имена родственников. Поля можно оставить пустыми.</p>
            <div class="fc-profile-exports" id="profileExports">
                <a class="fc-button fc-button-secondary" id="biographyLink" href="#" target="_blank" rel="noopener">Открыть биографию</a>
                <a class="fc-button fc-button-quiet" id="jsonExportLink" href="#">Скачать JSON-архив</a>
                <a class="fc-button fc-button-quiet" id="gedcomExportLink" href="#">Скачать GEDCOM</a>
                <a class="fc-button fc-button-quiet" id="archiveExportLink" href="#">Скачать полный архив</a>
            </div>

            <form id="profileForm" class="fc-profile-form">
                <label>Имя
                    <input name="name" required maxlength="120">
                </label>
                <label>Имя отдельно
                    <input name="first_name" maxlength="120" autocomplete="given-name">
                </label>
                <label>Отчество
                    <input name="middle_name" maxlength="120" autocomplete="additional-name">
                </label>
                <label>Фамилия
                    <input name="last_name" maxlength="120" autocomplete="family-name">
                </label>
                <label>Девичья фамилия
                    <input name="maiden_name" maxlength="120">
                </label>
                <label>Прежние фамилии и имена
                    <input name="previous_names_text" maxlength="1000" placeholder="Через запятую">
                </label>
                <label>Прозвища и варианты имени
                    <input name="alternative_names_text" maxlength="1500" placeholder="Через запятую">
                </label>
                <label>Дата рождения
                    <input name="birth_date" type="date" max="{{ now()->toDateString() }}">
                </label>
                <label>Кем приходится вам
                    <input name="relationship" maxlength="80" placeholder="Например: мама">
                </label>
                <label>Пол
                    <select name="gender">
                        <option value="">Не указано</option>
                        <option value="female">Женский</option>
                        <option value="male">Мужской</option>
                        <option value="other">Другой</option>
                        <option value="unspecified">Не хочу указывать</option>
                    </select>
                </label>
                <label>Место рождения
                    <input name="birth_place" maxlength="160">
                </label>
                <label>Дата смерти
                    <input name="death_date" type="date" max="{{ now()->toDateString() }}">
                </label>
                <label>Место смерти
                    <input name="death_place" maxlength="160">
                </label>
                <label>Место захоронения
                    <input name="burial_place" maxlength="200">
                </label>
                <label>Где живёт или жил
                    <input name="residence" maxlength="160">
                </label>
                <label>Профессия или занятие
                    <input name="occupation" maxlength="160">
                </label>
                <label>Языки
                    <input name="languages_text" maxlength="1000" placeholder="Через запятую">
                </label>
                <label>Гражданство
                    <input name="citizenship" maxlength="160">
                </label>
                <label>Язык интерфейса
                    <select name="locale">
                        <option value="ru">Русский</option>
                        <option value="uk">Українська</option>
                        <option value="en">English</option>
                    </select>
                    <small>Авторские вопросы пока показываются по-русски с явным fallback.</small>
                </label>
                <label>Семейное пространство
                    <select name="family_workspace_id" id="profileWorkspace">
                        <option value="">Без пространства</option>
                    </select>
                </label>
                <label>Доступ к профилю
                    <select name="visibility" id="profileVisibility">
                        <option value="private">Только мне</option>
                        <option value="workspace">Участникам пространства</option>
                    </select>
                </label>
                <label class="fc-profile-notes">Дополнительные сведения
                    <textarea name="profile_notes" rows="3" maxlength="5000" placeholder="Например: переезды, языки, вера, важные особенности биографии"></textarea>
                </label>
                <label class="fc-check fc-profile-notes">
                    <input name="relatives_complete" type="checkbox" value="1">
                    <span>Список близких родственников заполнен полностью. Тогда вопросы о несуществующих родственниках можно скрыть.</span>
                </label>
                <div class="fc-profile-notes">
                    <button class="fc-button fc-button-primary" type="submit">Сохранить профиль</button>
                </div>
            </form>

            <div class="fc-relatives">
                <h3>Известные родственники без отдельного профиля</h3>
                <p class="fc-profile-intro">Используйте этот список, если родственник упомянут в рассказе, но его отдельная биография пока не создаётся.</p>
                <div id="relativeList" class="fc-relative-list"></div>
                <form id="relativeForm" class="fc-relative-form">
                    <label>Кем приходится
                        <select name="relationship" id="relativeRelationship" required></select>
                    </label>
                    <label>Имя
                        <input name="name" maxlength="120" placeholder="Можно оставить пустым">
                    </label>
                    <label>Год рождения
                        <input name="birth_year" type="number" min="1850" max="{{ now()->year }}" inputmode="numeric">
                    </label>
                    <button class="fc-button fc-button-secondary" type="submit">Добавить родственника</button>
                </form>
            </div>

            <div class="fc-relatives fc-linked-relatives">
                <h3>Связанные профили</h3>
                <p class="fc-profile-intro">Свяжите двух уже созданных людей. Обратная связь появится автоматически в обоих профилях.</p>
                <div id="linkedRelationshipList" class="fc-relative-list"></div>
                <form id="linkedRelationshipForm" class="fc-relative-form">
                    <label>Человек
                        <select name="related_person_id" id="linkedPerson" required></select>
                    </label>
                    <label>Кем приходится этому человеку
                        <select name="relationship" id="linkedRelationshipType" required></select>
                    </label>
                    <label class="fc-profile-notes">Примечание к связи
                        <input name="notes" maxlength="1000" placeholder="Например: приёмная мама или второй брак">
                    </label>
                    <button class="fc-button fc-button-secondary" type="submit">Связать профили</button>
                </form>
            </div>
        </details>

        <details class="fc-card fc-research" id="medicalDetails">
            <summary>Семейная медицинская история</summary>
            <p class="fc-profile-intro">Чувствительные сведения отделены от общей хронологии. Приватные записи видит только владелец профиля; семейные — владелец, администраторы и исследователи пространства.</p>
            <div id="medicalList" class="fc-research-list" aria-live="polite"></div>
            <form id="medicalForm" class="fc-research-form">
                <label>Тип записи
                    <select name="category" id="medicalCategory" required></select>
                </label>
                <label>Название
                    <input name="title" required maxlength="180" placeholder="Например: аллергия на пенициллин">
                </label>
                <label>Год
                    <input name="year" type="number" min="1700" max="{{ now()->year }}" inputmode="numeric">
                </label>
                <label>Статус
                    <select name="status" id="medicalStatus" required></select>
                </label>
                <label>Доступ
                    <select name="visibility" required>
                        <option value="private">Только владелец профиля</option>
                        <option value="workspace">Медицинские исследователи семьи</option>
                    </select>
                </label>
                <label>Уверенность
                    <select name="confidence" id="medicalConfidence" required></select>
                </label>
                <label>Источник
                    <input name="source_reference" maxlength="500" placeholder="Документ, рассказ, выписка">
                </label>
                <label class="fc-profile-notes">Подробности
                    <textarea name="details" rows="4" maxlength="20000"></textarea>
                </label>
                <div class="fc-profile-notes">
                    <button class="fc-button fc-button-secondary" type="submit">Добавить медицинскую запись</button>
                </div>
            </form>
        </details>

        <details class="fc-card fc-family-tree" id="familyTreeDetails">
            <summary>Семейное древо</summary>
            <p class="fc-profile-intro">Древо показывает только связанные профили вашего аккаунта. Несвязанные люди остаются отдельными карточками.</p>
            <div id="familyTree" class="fc-tree" aria-live="polite"></div>
        </details>

        <details class="fc-card fc-research" id="discoveryDetails">
            <summary>Family Discovery — что ещё исследовать</summary>
            <p class="fc-profile-intro">Раздел показывает пробелы и совпадения только по доступным вам источникам. Он не делает медицинских или исторических выводов автоматически.</p>
            <button class="fc-button fc-button-secondary" id="refreshDiscovery" type="button">Обновить подсказки</button>
            <div id="discoverySummary" class="fc-research-list" aria-live="polite"></div>
        </details>

        <details class="fc-card fc-research" id="researchDetails">
            <summary>Семейная хронология и свидетельства</summary>
            <p class="fc-profile-intro">События и рассказы хранятся отдельно. Если родственники помнят одно событие по-разному, добавьте несколько свидетельств — приложение сохранит обе версии.</p>
            <label class="fc-research-search">Поиск по хронологии
                <input id="researchSearch" type="search" maxlength="100" placeholder="Имя, место, событие, источник или фраза">
            </label>

            <section class="fc-research-section" aria-labelledby="eventSectionTitle">
                <h3 id="eventSectionTitle">События</h3>
                <div class="fc-event-map" id="eventMapSection" hidden>
                    <h4>География событий</h4>
                    <p>Координаты показываются локально и не передаются внешним картографическим сервисам.</p>
                    <div id="eventMap" class="fc-event-map-canvas" role="img" aria-label="Схематическая карта мест семейных событий"></div>
                    <ul id="eventMapList" class="fc-event-map-list"></ul>
                </div>
                <div id="eventList" class="fc-research-list"></div>
                <form id="eventForm" class="fc-research-form">
                    <label>Название события
                        <input name="title" required maxlength="180" placeholder="Например: переезд в Харьков">
                    </label>
                    <label>Тип
                        <select name="event_type" id="eventType" required></select>
                    </label>
                    <label>Точная дата
                        <input name="occurred_on" type="date">
                    </label>
                    <label>Или год
                        <input name="occurred_year" type="number" min="1700" max="{{ now()->year }}" inputmode="numeric">
                    </label>
                    <label>Точность даты
                        <select name="date_precision" id="eventDatePrecision" required></select>
                    </label>
                    <label>Место
                        <input name="place" maxlength="180">
                    </label>
                    <label>Широта (необязательно)
                        <input name="latitude" type="number" min="-90" max="90" step="0.000001" inputmode="decimal" placeholder="50.450100">
                    </label>
                    <label>Долгота (необязательно)
                        <input name="longitude" type="number" min="-180" max="180" step="0.000001" inputmode="decimal" placeholder="30.523400">
                    </label>
                    <label>Насколько уверены
                        <select name="confidence" id="eventConfidence" required></select>
                    </label>
                    <fieldset class="fc-profile-notes">
                        <legend>Участники события</legend>
                        <div id="eventPeople" class="fc-person-checkboxes"></div>
                    </fieldset>
                    <label class="fc-profile-notes">Описание
                        <textarea name="description" rows="4" maxlength="20000"></textarea>
                    </label>
                    <div class="fc-profile-notes">
                        <button class="fc-button fc-button-secondary" type="submit">Добавить событие</button>
                    </div>
                </form>
            </section>

            <section class="fc-research-section" aria-labelledby="claimSectionTitle">
                <h3 id="claimSectionTitle">Свидетельства и версии</h3>
                <div id="claimList" class="fc-research-list"></div>
                <form id="claimForm" class="fc-research-form">
                    <label>О ком рассказ
                        <select name="subject_person_id" id="claimSubject" required></select>
                    </label>
                    <label>Кто рассказал
                        <select name="author_person_id" id="claimAuthor"></select>
                    </label>
                    <label>Связанное событие
                        <select name="family_life_event_id" id="claimEvent"></select>
                    </label>
                    <label>Тема или утверждение
                        <input name="topic" required maxlength="180" placeholder="Например: год переезда">
                    </label>
                    <label>Тип источника
                        <select name="source_type" id="claimSourceType" required></select>
                    </label>
                    <label>Ссылка или описание источника
                        <input name="source_reference" maxlength="500" placeholder="Архив, письмо, номер документа">
                    </label>
                    <label>Насколько уверены
                        <select name="confidence" id="claimConfidence" required></select>
                    </label>
                    <label>Статус проверки
                        <select name="status" id="claimStatus" required></select>
                    </label>
                    <label class="fc-profile-notes">Что именно известно
                        <textarea name="statement" rows="4" required maxlength="50000"></textarea>
                    </label>
                    <div class="fc-profile-notes">
                        <button class="fc-button fc-button-secondary" type="submit">Сохранить свидетельство</button>
                    </div>
                </form>
            </section>
        </details>

        <nav class="fc-modes" aria-label="Режим вопросов">
            <button type="button" class="fc-mode is-active" data-mode="daily" aria-pressed="true">Вопрос дня</button>
            <button type="button" class="fc-mode" data-mode="story" aria-pressed="false">История по порядку</button>
            <button type="button" class="fc-mode" data-mode="explorer" aria-pressed="false">Исследовать тему</button>
            <button type="button" class="fc-mode" data-mode="interview" aria-pressed="false">Интервью</button>
            <button type="button" class="fc-mode" data-mode="random" aria-pressed="false">Случайный вопрос</button>
        </nav>
        <p class="fc-mode-hint" id="modeHint">Один стабильный вопрос на сегодня.</p>

        <section class="fc-card fc-filters" aria-label="Фильтры вопросов">
            <label>Тема
                <select id="categoryFilter"><option value="">Все темы</option></select>
            </label>
            <label>Период жизни
                <select id="stageFilter"><option value="">Все периоды</option></select>
            </label>
            <button class="fc-button fc-button-secondary" type="button" id="pickRandom">Другой вопрос</button>
        </section>

        <article class="fc-card fc-question" id="questionCard">
            <div class="fc-question-meta">
                <span id="questionCategory"></span>
                <span id="questionStage"></span>
                <span class="fc-status" id="answerStatus" role="status" aria-live="polite" aria-atomic="true">Не начато</span>
            </div>
            <h2 id="questionText" aria-live="polite" aria-atomic="true">Выберите человека, чтобы начать.</h2>

            <section class="fc-follow-ups" id="followUpSection" aria-labelledby="followUpTitle" hidden>
                <h3 id="followUpTitle">Если хочется рассказать подробнее</h3>
                <div id="followUpList"></div>
            </section>

            <label class="fc-answer-label" for="answerText">Ваш рассказ</label>
            <textarea id="answerText" rows="10" maxlength="100000" placeholder="Можно писать свободно и возвращаться к ответу позже. Черновик сохранится автоматически."></textarea>
            <div class="fc-save-line">
                <span id="saveState" role="status" aria-live="polite" aria-atomic="true">Изменений нет</span>
                <span id="characterCount">0 знаков</span>
            </div>

            <section class="fc-attachments" aria-labelledby="attachmentsTitle">
                <div>
                    <h3 id="attachmentsTitle">Фото, аудио, видео или документ</h3>
                    <p>До 250 МБ на файл. Большие файлы загружаются частями и продолжатся после обрыва связи.</p>
                </div>
                <label class="fc-file-button">
                    <input id="attachmentInput" type="file" accept="image/jpeg,image/png,image/webp,audio/*,video/mp4,video/webm,application/pdf">
                    Добавить файл
                </label>
                <div class="fc-recorder" id="audioRecorder">
                    <button class="fc-button fc-button-secondary" type="button" id="recordAudio">Записать аудио</button>
                    <button class="fc-button fc-button-secondary" type="button" id="recordVideo">Записать видео</button>
                    <button class="fc-button fc-button-quiet" type="button" id="stopRecording" hidden>Остановить</button>
                    <span id="recordingState" role="status" aria-live="polite" aria-atomic="true">Микрофон и камера включаются только после нажатия.</span>
                </div>
                <div class="fc-upload-progress" id="uploadProgress" hidden aria-live="polite">
                    <progress id="uploadProgressBar" max="100" value="0"></progress>
                    <span id="uploadProgressLabel">Подготовка загрузки…</span>
                </div>
                <div class="fc-attachment-list" id="attachmentList"></div>
            </section>

            <div class="fc-actions">
                <button class="fc-button fc-button-primary" type="button" id="markAnswered">Сохранить ответ</button>
                <button class="fc-button fc-button-secondary" type="button" id="deferQuestion">Отложить</button>
                <button class="fc-button fc-button-quiet" type="button" id="skipQuestion">Пропустить</button>
                <button class="fc-button fc-button-next" type="button" id="nextQuestion">Следующий →</button>
            </div>
        </article>

        <details class="fc-card fc-archive" id="archiveDetails">
            <summary>Архив материалов этого человека</summary>
            <p class="fc-profile-intro">Все загруженные фото, записи, видео и документы собраны здесь. Доступ остаётся приватным.</p>
            <div id="archiveList" class="fc-archive-list"></div>
        </details>
    </section>

    <section class="fc-card fc-empty" id="emptyState">
        <h2>Добавьте первого человека</h2>
        <p>Это может быть ваша мама, папа, бабушка, дедушка или вы сами. Для каждого человека будет отдельная история.</p>
    </section>

    <div class="fc-toast" id="toast" role="status" aria-live="polite"></div>
</main>
<script src="{{ asset('js/family-chronicles.js') }}" defer></script>
</body>
</html>
