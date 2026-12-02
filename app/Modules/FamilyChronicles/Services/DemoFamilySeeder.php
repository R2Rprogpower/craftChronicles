<?php

declare(strict_types=1);

namespace App\Modules\FamilyChronicles\Services;

use App\Models\User;
use App\Modules\FamilyChronicles\Models\BiographyAnswer;
use App\Modules\FamilyChronicles\Models\FamilyClaim;
use App\Modules\FamilyChronicles\Models\FamilyLifeEvent;
use App\Modules\FamilyChronicles\Models\FamilyMedicalRecord;
use App\Modules\FamilyChronicles\Models\FamilyPerson;
use App\Modules\FamilyChronicles\Models\FamilyRelationship;
use App\Modules\FamilyChronicles\Models\FamilyWorkspace;
use Illuminate\Support\Facades\DB;

final class DemoFamilySeeder
{
    /** @var array<string, array<string, mixed>> */
    private const PEOPLE = [
        'alex' => [
            'name' => 'Алекс Маркович Доу', 'first_name' => 'Алекс', 'middle_name' => 'Маркович', 'last_name' => 'Доу',
            'maiden_name' => null, 'previous_names' => ['Алекс Маркович Северин'], 'alternative_names' => ['Алекс Доу', 'Лекс'],
            'birth_year' => 1995, 'birth_date' => '1995-04-18', 'relationship' => 'Я', 'gender' => 'male',
            'birth_place' => 'вымышленный город Северный', 'death_date' => null, 'death_year' => null,
            'death_place' => null, 'burial_place' => null, 'residence' => 'вымышленный район Старой гавани, Северный',
            'occupation' => 'архивист семейных историй', 'languages' => ['русский', 'украинский', 'английский'],
            'citizenship' => 'вымышленная Республика Полярия',
            'profile_notes' => 'Полностью вымышленный владелец демо. Любит систематизировать письма, карты и устные рассказы семьи.',
        ],
        'mira' => [
            'name' => 'Мира Элисовна Доу', 'first_name' => 'Мира', 'middle_name' => 'Элисовна', 'last_name' => 'Доу',
            'maiden_name' => 'Озёрная', 'previous_names' => ['Мира Элисовна Озёрная'], 'alternative_names' => ['Мира Доу', 'Мими'],
            'birth_year' => 1968, 'birth_date' => '1968-09-02', 'relationship' => 'мама', 'gender' => 'female',
            'birth_place' => 'вымышленный посёлок Озёрный', 'death_date' => null, 'death_year' => null,
            'death_place' => null, 'burial_place' => null, 'residence' => 'вымышленная улица Фонарей, Северный',
            'occupation' => 'библиотекарь и хранительница краеведческого фонда', 'languages' => ['русский', 'украинский', 'польский'],
            'citizenship' => 'вымышленная Республика Полярия',
            'profile_notes' => 'Полностью вымышленный персонаж. Собирает открытки, записывает семейные рецепты и устраивает Праздник фонарей.',
        ],
        'victor' => [
            'name' => 'Виктор Антонович Доу', 'first_name' => 'Виктор', 'middle_name' => 'Антонович', 'last_name' => 'Доу',
            'maiden_name' => null, 'previous_names' => ['Виктор Антонович Доваль'], 'alternative_names' => ['Виктор Доу', 'Вит'],
            'birth_year' => 1966, 'birth_date' => '1966-01-27', 'relationship' => 'папа', 'gender' => 'male',
            'birth_place' => 'вымышленный город Каменный мост', 'death_date' => null, 'death_year' => null,
            'death_place' => null, 'burial_place' => null, 'residence' => 'вымышленная улица Фонарей, Северный',
            'occupation' => 'инженер мостовых конструкций', 'languages' => ['русский', 'украинский', 'немецкий'],
            'citizenship' => 'вымышленная Республика Полярия',
            'profile_notes' => 'Полностью вымышленный персонаж. Ремонтирует радиоприёмники, рисует мосты и ведёт тетрадь домашних изобретений.',
        ],
        'lina' => [
            'name' => 'Лина Викторовна Доу', 'first_name' => 'Лина', 'middle_name' => 'Викторовна', 'last_name' => 'Доу',
            'maiden_name' => null, 'previous_names' => ['Лина Викторовна Северина'], 'alternative_names' => ['Лина Доу', 'Лин'],
            'birth_year' => 1998, 'birth_date' => '1998-11-11', 'relationship' => 'сестра', 'gender' => 'female',
            'birth_place' => 'вымышленный город Северный', 'death_date' => null, 'death_year' => null,
            'death_place' => null, 'burial_place' => null, 'residence' => 'вымышленный квартал Маяков, Северный',
            'occupation' => 'иллюстратор и автор городских путеводителей', 'languages' => ['русский', 'украинский', 'английский', 'испанский'],
            'citizenship' => 'вымышленная Республика Полярия',
            'profile_notes' => 'Полностью вымышленный персонаж. Рисует несуществующие острова и превращает семейные истории в маленькие комиксы.',
        ],
        'theo' => [
            'name' => 'Тео Миронович Озёрный', 'first_name' => 'Тео', 'middle_name' => 'Миронович', 'last_name' => 'Озёрный',
            'maiden_name' => null, 'previous_names' => ['Теодор Миронович Озёрный'], 'alternative_names' => ['Тео Озёрный', 'Дед Тео'],
            'birth_year' => 1941, 'birth_date' => '1941-06-07', 'relationship' => 'дедушка', 'gender' => 'male',
            'birth_place' => 'вымышленный посёлок Озёрный', 'death_date' => '2021-10-03', 'death_year' => 2021,
            'death_place' => 'вымышленный город Северный', 'burial_place' => 'вымышленное мемориальное поле Сосновый мыс',
            'residence' => 'вымышленный дом у озера в посёлке Озёрный', 'occupation' => 'столяр и мастер лодок',
            'languages' => ['русский', 'украинский', 'белорусский'], 'citizenship' => 'вымышленная Республика Полярия',
            'profile_notes' => 'Полностью вымышленный персонаж. Построил лодку «Северная звезда» и оставил семье ящик инструментов с подписями.',
        ],
    ];

    /** @var list<array{0:string,1:string,2:string}> */
    private const RELATIONSHIPS = [
        ['alex', 'mira', 'mother'], ['alex', 'victor', 'father'], ['alex', 'lina', 'sister'], ['alex', 'theo', 'grandfather'],
        ['mira', 'victor', 'spouse'], ['mira', 'lina', 'daughter'], ['mira', 'theo', 'father'],
        ['victor', 'lina', 'daughter'], ['lina', 'theo', 'grandfather'],
    ];

    /** @var list<string> */
    private const QUESTION_KEYS = [
        'roots-family-name', 'roots-oldest-story', 'childhood-first-memory', 'childhood-home-sounds',
        'family-celebrations', 'education-teacher', 'relationships-first-friend', 'work-first-money',
        'daily-weekend', 'food-signature',
    ];

    /** @var array<string, list<string>> */
    private const ANSWERS = [
        'alex' => [
            'Фамилия Доу выбрана для семейного архива после переезда; прежнюю фамилию Северин сохранили в документах.',
            'Самая старая история — как дед Тео построил лодку «Северная звезда» без готового чертежа.',
            'Первое воспоминание — бумажный змей над зелёным полем и голос мамы у старого деревянного моста.',
            'Дом звучал тиканьем часов, свистом чайника и потрескиванием отцовского радиоприёмника.',
            'Каждую осень мы зажигали фонари, пекли яблочный пирог и выбирали историю года.',
            'Госпожа Ларк научила сначала точно формулировать вопрос, а уже потом искать ответ.',
            'С Сэмом мы рисовали карты несуществующих островов и прятали их в школьной библиотеке.',
            'Первые деньги получил за каталогизацию открыток в вымышленной книжной лавке «Компас».',
            'В выходные я разбираю семейный архив, гуляю у озера и записываю один рассказ родственников.',
            'Моё блюдо — яблочный пирог с мёдом и корицей по маминой вымышленной карточке рецепта.',
        ],
        'mira' => [
            'В девичестве я была Озёрной; фамилию Доу взяла после свадьбы, а старые карточки подписываю обеими фамилиями.',
            'Отец рассказывал, что наш дом у озера строили всем посёлком после большой весенней воды.',
            'Помню солнечные полосы на полу библиотеки, где мама разрешала мне переставлять детские книги.',
            'В доме были слышны волны, скрип половиц, шелест страниц и стук отцовского столярного молотка.',
            'Праздник фонарей я придумала, чтобы каждый родственник раз в год рассказывал одну новую историю.',
            'Учитель истории Мирон Вельский показал, что обычная квитанция тоже может быть семейным источником.',
            'Моя первая подруга Эва помогала собирать подписи на открытках и составлять домашний каталог.',
            'Первую зарплату в библиотеке потратила на коробки без кислоты для хранения семейных писем.',
            'В воскресенье я пеку, звоню детям и подписываю фотографии, пока ещё помню обстоятельства съёмки.',
            'Фирменное блюдо — пирог «Фонарь» с яблоками, мёдом, корицей и вырезанной звездой сверху.',
        ],
        'victor' => [
            'Фамилию Доваль упростили до Доу в новом городе; обе формы я храню в инженерных и семейных бумагах.',
            'В семье рассказывали о прадеде, который измерял мост шагами, когда у него не было рулетки.',
            'Первое воспоминание — маленький металлический конструктор на кухонном столе и запах машинного масла.',
            'Мой детский дом звучал щелчками выключателей, трамваями и разговорами соседей через двор.',
            'На праздники я отвечаю за фонари, общий снимок и исправность старого семейного проигрывателя.',
            'Преподаватель Клим Ровный заставлял объяснять каждую формулу простыми словами.',
            'С другом Артом мы строили модели мостов из реек и спорили, какая выдержит больше книг.',
            'Первые деньги заработал ремонтом настольной лампы и купил точный набор отвёрток.',
            'По субботам ремонтирую мелкие вещи, гуляю с Мирой и дополняю тетрадь домашних изобретений.',
            'Лучше всего готовлю густой овощной суп по рецепту, который когда-то записал со слов Тео.',
        ],
        'lina' => [
            'Фамилия Доу для меня связана с новым началом; прежнюю фамилию Северина оставляю в ранних рисунках.',
            'Любимая старая история — дедушкина лодка, которая в каждом пересказе становилась чуть быстрее.',
            'Я помню красный мелок, огромный лист бумаги и Алекса, дорисовавшего на моей карте дракона.',
            'Дома звучали радио отца, страницы маминых книг, карандаши и шаги по длинному коридору.',
            'На Празднике фонарей я рисую ежегодную открытку и прошу каждого подписать её одной фразой.',
            'Учительница рисования Нора Белл объяснила, что наблюдение важнее идеальной линии.',
            'Первая подруга Майя обменивалась со мной комиксами и придумывала названия вымышленным городам.',
            'Первые деньги получила за карту для маленького кафе и купила хороший альбом для эскизов.',
            'В выходные рисую город, хожу на блошиный рынок и превращаю один семейный рассказ в комикс.',
            'Моё фирменное блюдо — цветные овощные галеты, похожие сверху на маленькие карты островов.',
        ],
        'theo' => [
            'Озёрными семью прозвали из-за дома у воды; имя Теодор я в быту сократил до Тео.',
            'Старшие рассказывали, как семья спасла столярные инструменты во время вымышленного паводка 1933 года.',
            'Раннее воспоминание — сосновая стружка, тёплая мастерская и свет от керосиновой лампы.',
            'Дом звучал плеском воды, пилой, птицами на крыше и вечерними песнями соседей.',
            'Я начал обычай вырезать маленькую деревянную звезду для каждого нового члена семьи.',
            'Мастер Савелий учил: сначала пойми волокно дерева, затем выбирай инструмент.',
            'С другом Яном мы вместе построили первый плот и потом много лет спорили, кто придумал руль.',
            'Первые деньги получил за табурет и отдал часть матери на новую крышу мастерской.',
            'В выходные чинил лодки, учил внуков работать рубанком и записывал погоду у озера.',
            'Лучше всего готовил уху «Северная звезда»; её точный состав каждый раз немного менялся.',
        ],
    ];

    /** @var list<array<string, mixed>> */
    private const EVENTS = [
        ['key' => 'theo-birth', 'title' => 'Рождение Тео Озёрного', 'event_type' => 'birth', 'occurred_on' => '1941-06-07', 'occurred_year' => 1941, 'date_precision' => 'exact', 'place' => 'вымышленный посёлок Озёрный', 'latitude' => 50.4101, 'longitude' => 30.2201, 'description' => 'Запись из вымышленной семейной книги посёлка.', 'confidence' => 'certain', 'people' => ['theo' => 'ребёнок']],
        ['key' => 'boat', 'title' => 'Спуск лодки «Северная звезда»', 'event_type' => 'achievement', 'occurred_on' => '1963-05-19', 'occurred_year' => 1963, 'date_precision' => 'exact', 'place' => 'вымышленное озеро Тихое', 'latitude' => 50.4352, 'longitude' => 30.1984, 'description' => 'Тео закончил свою первую большую лодку и устроил семейное испытание.', 'confidence' => 'likely', 'people' => ['theo' => 'мастер']],
        ['key' => 'mira-birth', 'title' => 'Рождение Миры Озёрной', 'event_type' => 'birth', 'occurred_on' => '1968-09-02', 'occurred_year' => 1968, 'date_precision' => 'exact', 'place' => 'вымышленный посёлок Озёрный', 'latitude' => 50.4101, 'longitude' => 30.2201, 'description' => 'Семейная запись о рождении Миры.', 'confidence' => 'certain', 'people' => ['mira' => 'ребёнок', 'theo' => 'отец']],
        ['key' => 'meeting', 'title' => 'Знакомство Миры и Виктора', 'event_type' => 'relationship', 'occurred_on' => null, 'occurred_year' => 1988, 'date_precision' => 'month', 'place' => 'вымышленная библиотека «Северное окно»', 'latitude' => 50.4510, 'longitude' => 30.2711, 'description' => 'Они познакомились у выставки старых городских планов.', 'confidence' => 'likely', 'people' => ['mira' => 'участница', 'victor' => 'участник']],
        ['key' => 'wedding', 'title' => 'Свадьба Миры и Виктора', 'event_type' => 'relationship', 'occurred_on' => '1991-08-24', 'occurred_year' => 1991, 'date_precision' => 'exact', 'place' => 'вымышленный сад Белых фонарей', 'latitude' => 50.4631, 'longitude' => 30.3012, 'description' => 'Небольшая семейная церемония; Тео подарил деревянную звезду.', 'confidence' => 'certain', 'people' => ['mira' => 'невеста', 'victor' => 'жених', 'theo' => 'отец невесты']],
        ['key' => 'alex-birth', 'title' => 'Рождение Алекса Доу', 'event_type' => 'birth', 'occurred_on' => '1995-04-18', 'occurred_year' => 1995, 'date_precision' => 'exact', 'place' => 'вымышленный город Северный', 'latitude' => 50.4720, 'longitude' => 30.3150, 'description' => 'Семья сохранила бирку, открытку Тео и запись Миры.', 'confidence' => 'certain', 'people' => ['alex' => 'ребёнок', 'mira' => 'мать', 'victor' => 'отец']],
        ['key' => 'lina-birth', 'title' => 'Рождение Лины Доу', 'event_type' => 'birth', 'occurred_on' => '1998-11-11', 'occurred_year' => 1998, 'date_precision' => 'exact', 'place' => 'вымышленный город Северный', 'latitude' => 50.4720, 'longitude' => 30.3150, 'description' => 'Алекс нарисовал для сестры первую карту сказочного острова.', 'confidence' => 'certain', 'people' => ['lina' => 'ребёнок', 'alex' => 'брат', 'mira' => 'мать', 'victor' => 'отец']],
        ['key' => 'relocation', 'title' => 'Переезд семьи в Старую гавань', 'event_type' => 'relocation', 'occurred_on' => null, 'occurred_year' => 2004, 'date_precision' => 'approximate', 'place' => 'вымышленный район Старой гавани', 'latitude' => 50.4891, 'longitude' => 30.3374, 'description' => 'Семья перевезла книги, мастерские инструменты и коробку открыток.', 'confidence' => 'disputed', 'people' => ['alex' => 'ребёнок', 'mira' => 'мать', 'victor' => 'отец', 'lina' => 'ребёнок']],
        ['key' => 'festival', 'title' => 'Первый семейный Праздник фонарей', 'event_type' => 'historical', 'occurred_on' => '2007-10-06', 'occurred_year' => 2007, 'date_precision' => 'exact', 'place' => 'вымышленный дом на улице Фонарей', 'latitude' => 50.4810, 'longitude' => 30.3290, 'description' => 'Мира предложила ежегодно выбирать одну историю и сохранять её в архиве.', 'confidence' => 'certain', 'people' => ['alex' => 'рассказчик', 'mira' => 'организатор', 'victor' => 'фотограф', 'lina' => 'иллюстратор', 'theo' => 'старший рассказчик']],
        ['key' => 'alex-graduation', 'title' => 'Окончание Алексом архивной школы', 'event_type' => 'education', 'occurred_on' => '2017-06-30', 'occurred_year' => 2017, 'date_precision' => 'exact', 'place' => 'вымышленный Институт памяти', 'latitude' => 50.5012, 'longitude' => 30.3558, 'description' => 'Дипломная работа была посвящена устным семейным историям.', 'confidence' => 'certain', 'people' => ['alex' => 'выпускник', 'mira' => 'гость', 'victor' => 'гость', 'lina' => 'гость']],
        ['key' => 'archive', 'title' => 'Создание цифрового архива семьи Доу', 'event_type' => 'achievement', 'occurred_on' => '2020-01-12', 'occurred_year' => 2020, 'date_precision' => 'exact', 'place' => 'вымышленный город Северный', 'latitude' => 50.4720, 'longitude' => 30.3150, 'description' => 'Алекс начал описывать фотографии, события, источники и противоречия.', 'confidence' => 'certain', 'people' => ['alex' => 'архивист', 'mira' => 'рассказчица', 'victor' => 'технический помощник', 'lina' => 'иллюстратор', 'theo' => 'герой историй']],
        ['key' => 'theo-loss', 'title' => 'Семья простилась с Тео', 'event_type' => 'loss', 'occurred_on' => '2021-10-03', 'occurred_year' => 2021, 'date_precision' => 'exact', 'place' => 'вымышленный город Северный', 'latitude' => 50.4720, 'longitude' => 30.3150, 'description' => 'Его инструменты, дневник погоды и модель лодки передали семейному архиву.', 'confidence' => 'certain', 'people' => ['theo' => 'умерший', 'mira' => 'дочь', 'alex' => 'внук', 'lina' => 'внучка']],
    ];

    /** @var list<array<string, string>> */
    private const CLAIMS = [
        ['subject' => 'theo', 'author' => 'mira', 'event' => 'boat', 'topic' => 'Дата спуска лодки', 'statement' => 'Лодку спустили 19 мая 1963 года.', 'source_type' => 'document', 'source_reference' => 'Вымышленная запись на обороте чертежа лодки', 'confidence' => 'likely', 'status' => 'supported'],
        ['subject' => 'theo', 'author' => 'victor', 'event' => 'boat', 'topic' => 'Дата спуска лодки', 'statement' => 'Испытание могло пройти неделей позже из-за сильного ветра.', 'source_type' => 'testimony', 'source_reference' => 'Вымышленный семейный разговор 2018 года', 'confidence' => 'disputed', 'status' => 'disputed'],
        ['subject' => 'mira', 'author' => 'mira', 'event' => 'meeting', 'topic' => 'Место знакомства', 'statement' => 'Мира встретила Виктора у выставки городских планов.', 'source_type' => 'testimony', 'source_reference' => 'Вымышленная аудиозапись семейного интервью', 'confidence' => 'likely', 'status' => 'supported'],
        ['subject' => 'victor', 'author' => 'victor', 'event' => 'meeting', 'topic' => 'Первая тема разговора', 'statement' => 'Первый разговор был о неправильной подписи под чертежом моста.', 'source_type' => 'testimony', 'source_reference' => 'Вымышленная заметка Виктора', 'confidence' => 'certain', 'status' => 'supported'],
        ['subject' => 'alex', 'author' => 'mira', 'event' => 'alex-birth', 'topic' => 'Время рождения', 'statement' => 'Алекс родился ранним утром, когда начался весенний дождь.', 'source_type' => 'document', 'source_reference' => 'Вымышленная семейная карточка рождения', 'confidence' => 'certain', 'status' => 'supported'],
        ['subject' => 'lina', 'author' => 'alex', 'event' => 'lina-birth', 'topic' => 'Первая карта Лины', 'statement' => 'Первую карту для Лины Алекс нарисовал в день её возвращения домой.', 'source_type' => 'photo', 'source_reference' => 'Вымышленная фотография рисунка без реального файла', 'confidence' => 'likely', 'status' => 'unverified'],
        ['subject' => 'alex', 'author' => 'victor', 'event' => 'relocation', 'topic' => 'Год переезда', 'statement' => 'Семья переехала в Старую гавань летом 2004 года.', 'source_type' => 'document', 'source_reference' => 'Вымышленная квитанция транспортной компании', 'confidence' => 'likely', 'status' => 'supported'],
        ['subject' => 'alex', 'author' => 'lina', 'event' => 'relocation', 'topic' => 'Год переезда', 'statement' => 'Лина помнит переезд как событие весны 2005 года.', 'source_type' => 'testimony', 'source_reference' => 'Вымышленное интервью Лины', 'confidence' => 'disputed', 'status' => 'disputed'],
        ['subject' => 'mira', 'author' => 'alex', 'event' => 'festival', 'topic' => 'Автор традиции', 'statement' => 'Идею Праздника фонарей предложила Мира.', 'source_type' => 'publication', 'source_reference' => 'Вымышленный семейный бюллетень №1', 'confidence' => 'certain', 'status' => 'supported'],
        ['subject' => 'alex', 'author' => 'alex', 'event' => 'archive', 'topic' => 'Начало цифрового архива', 'statement' => 'Первая структура архива создана 12 января 2020 года.', 'source_type' => 'document', 'source_reference' => 'Вымышленный журнал изменений архива', 'confidence' => 'certain', 'status' => 'supported'],
    ];

    /** @var array<string, list<array<string, mixed>>> */
    private const MEDICAL_RECORDS = [
        'alex' => [
            ['category' => 'allergy', 'title' => 'Сезонная аллергия на вымышленную серебряную полынь', 'details' => 'Лёгкие сезонные симптомы; запись создана только для демонстрации.', 'year' => 2012, 'status' => 'current', 'visibility' => 'workspace', 'source_reference' => 'Вымышленная медицинская карточка A-12', 'confidence' => 'certain'],
            ['category' => 'procedure', 'title' => 'Профилактический осмотр зрения', 'details' => 'Вымышленный плановый осмотр без выявленных проблем.', 'year' => 2024, 'status' => 'resolved', 'visibility' => 'private', 'source_reference' => 'Вымышленная справка A-24', 'confidence' => 'certain'],
        ],
        'mira' => [
            ['category' => 'condition', 'title' => 'Вымышленная мигрень', 'details' => 'Редкие приступы после длительной работы с мелким шрифтом.', 'year' => 1999, 'status' => 'current', 'visibility' => 'workspace', 'source_reference' => 'Вымышленная медицинская карточка M-99', 'confidence' => 'likely'],
            ['category' => 'trait', 'title' => 'Чувствительность к яркому свету', 'details' => 'Семейная особенность, указанная для проверки Discovery.', 'year' => 2001, 'status' => 'historical', 'visibility' => 'workspace', 'source_reference' => 'Вымышленный семейный опрос', 'confidence' => 'uncertain'],
        ],
        'victor' => [
            ['category' => 'allergy', 'title' => 'Аллергия на вымышленную смолу северной сосны', 'details' => 'Контактная реакция при работе без перчаток.', 'year' => 1987, 'status' => 'current', 'visibility' => 'workspace', 'source_reference' => 'Вымышленная производственная справка V-87', 'confidence' => 'certain'],
            ['category' => 'procedure', 'title' => 'Восстановление после спортивной травмы колена', 'details' => 'Вымышленный курс физиотерапии завершён без осложнений.', 'year' => 2006, 'status' => 'resolved', 'visibility' => 'private', 'source_reference' => 'Вымышленная выписка V-06', 'confidence' => 'certain'],
        ],
        'lina' => [
            ['category' => 'condition', 'title' => 'Вымышленная близорукость', 'details' => 'Использует очки при рисовании мелких деталей.', 'year' => 2010, 'status' => 'current', 'visibility' => 'workspace', 'source_reference' => 'Вымышленная справка L-10', 'confidence' => 'certain'],
            ['category' => 'medication', 'title' => 'Вымышленные увлажняющие капли', 'details' => 'Пример текущей записи о лекарстве без реального назначения.', 'year' => 2023, 'status' => 'current', 'visibility' => 'private', 'source_reference' => 'Вымышленная рекомендация L-23', 'confidence' => 'certain'],
        ],
        'theo' => [
            ['category' => 'trait', 'title' => 'Вымышленная семейная особенность слуха', 'details' => 'Запись добавлена для демонстрации наследственных совпадений.', 'year' => 1975, 'status' => 'historical', 'visibility' => 'workspace', 'source_reference' => 'Вымышленный семейный архив T-75', 'confidence' => 'likely'],
            ['category' => 'cause_of_death', 'title' => 'Естественные возрастные причины', 'details' => 'Полностью вымышленная медицинская запись демо-персонажа.', 'year' => 2021, 'status' => 'historical', 'visibility' => 'workspace', 'source_reference' => 'Вымышленная запись T-21', 'confidence' => 'certain'],
        ],
    ];

    public function __construct(
        private readonly FamilyRelationshipService $relationshipService,
        private readonly QuestionBank $questions,
    ) {}

    public function seed(User $user, FamilyWorkspace $workspace): void
    {
        DB::transaction(function () use ($user, $workspace): void {
            $people = $this->seedPeople($user, $workspace);
            $this->seedRelationships($user, $people);
            $this->seedAnswers($user, $people);
            $events = $this->seedEvents($user, $people);
            $this->seedClaims($user, $people, $events);
            $this->seedMedicalRecords($user, $people);

            $workspace->update([
                'name' => 'Семья Доу — полное демо',
                'description' => 'Полностью вымышленная витрина Family Chronicles: подробные профили, родство, 50 ответов, события, версии фактов и медицинские записи.',
            ]);
        });
    }

    /** @return array<string, FamilyPerson> */
    private function seedPeople(User $user, FamilyWorkspace $workspace): array
    {
        $owner = FamilyPerson::query()->where('family_workspace_id', $workspace->id)->where('linked_user_id', $user->id)->firstOrFail();
        $people = [];
        foreach (self::PEOPLE as $key => $attributes) {
            $common = [...$attributes, 'user_id' => $user->id, 'family_workspace_id' => $workspace->id, 'visibility' => 'workspace', 'locale' => 'ru', 'relatives_complete' => true];
            if ($key === 'alex') {
                $owner->update($common);
                $people[$key] = $owner->fresh();
            } else {
                $people[$key] = FamilyPerson::query()->create($common);
            }
        }

        return $people;
    }

    /** @param array<string, FamilyPerson> $people */
    private function seedRelationships(User $user, array $people): void
    {
        foreach (self::RELATIONSHIPS as [$personKey, $relatedKey, $relationship]) {
            $person = $people[$personKey];
            $related = $people[$relatedKey];
            FamilyRelationship::query()->create([
                'user_id' => $user->id, 'family_person_id' => $person->id, 'related_person_id' => $related->id,
                'pair_key' => FamilyRelationship::pairKey($person->id, $related->id), 'relationship' => $relationship,
                'inverse_relationship' => $this->relationshipService->inverseFor($relationship, $person),
                'notes' => 'Полностью вымышленная родственная связь из заполненного демо.',
            ]);
        }
    }

    /** @param array<string, FamilyPerson> $people */
    private function seedAnswers(User $user, array $people): void
    {
        foreach (self::ANSWERS as $personKey => $answers) {
            foreach (self::QUESTION_KEYS as $index => $questionKey) {
                if ($this->questions->find($questionKey) === null) {
                    continue;
                }
                BiographyAnswer::query()->create([
                    'user_id' => $user->id, 'family_person_id' => $people[$personKey]->id, 'question_key' => $questionKey,
                    'status' => 'answered', 'text' => $answers[$index], 'answered_at' => now()->subDays(count(self::QUESTION_KEYS) - $index),
                ]);
            }
        }
    }

    /**
     * @param  array<string, FamilyPerson>  $people
     * @return array<string, FamilyLifeEvent>
     */
    private function seedEvents(User $user, array $people): array
    {
        $events = [];
        foreach (self::EVENTS as $data) {
            $key = (string) $data['key'];
            $participants = $data['people'];
            unset($data['key'], $data['people']);
            $event = FamilyLifeEvent::query()->create([...$data, 'user_id' => $user->id]);
            $sync = [];
            foreach ($participants as $personKey => $role) {
                $sync[$people[$personKey]->id] = ['user_id' => $user->id, 'role' => $role];
            }
            $event->people()->sync($sync);
            $events[$key] = $event;
        }

        return $events;
    }

    /**
     * @param  array<string, FamilyPerson>  $people
     * @param  array<string, FamilyLifeEvent>  $events
     */
    private function seedClaims(User $user, array $people, array $events): void
    {
        foreach (self::CLAIMS as $data) {
            FamilyClaim::query()->create([
                'user_id' => $user->id, 'subject_person_id' => $people[$data['subject']]->id,
                'author_person_id' => $people[$data['author']]->id,
                'family_life_event_id' => $events[$data['event']]->id,
                'topic' => $data['topic'], 'statement' => $data['statement'], 'source_type' => $data['source_type'],
                'source_reference' => $data['source_reference'], 'confidence' => $data['confidence'], 'status' => $data['status'],
            ]);
        }
    }

    /** @param array<string, FamilyPerson> $people */
    private function seedMedicalRecords(User $user, array $people): void
    {
        foreach (self::MEDICAL_RECORDS as $personKey => $records) {
            foreach ($records as $record) {
                FamilyMedicalRecord::query()->create([...$record, 'user_id' => $user->id, 'family_person_id' => $people[$personKey]->id]);
            }
        }
    }
}
