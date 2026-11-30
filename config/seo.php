<?php

/*
 * Search phrases per category slug: what people type in Google (with diacritics), used for the page
 * title, description, H1 and the generated intro/FAQ. The menu keeps the short category name.
 * A category missing here falls back to its own name.
 */
return [
    'categories' => [
        // Roots
        'centrale' => ['ro' => 'Centrale termice și cazane', 'ru' => 'Котлы отопления'],
        'conditionere' => ['ro' => 'Aparate de aer condiționat', 'ru' => 'Кондиционеры'],
        'boilere' => ['ro' => 'Boilere de apă caldă', 'ru' => 'Бойлеры для горячей воды'],
        'radiatoare' => ['ro' => 'Radiatoare pentru încălzire', 'ru' => 'Радиаторы отопления'],
        'arzatoare' => ['ro' => 'Arzătoare pentru cazane', 'ru' => 'Горелки для котлов'],
        'kit-de-evacuare' => ['ro' => 'Kituri de evacuare și coșuri de fum', 'ru' => 'Дымоходы и комплекты дымоудаления'],
        'podele-calde' => ['ro' => 'Încălzire prin pardoseală', 'ru' => 'Водяной тёплый пол'],
        'pompe-si-vase-de-expansiune' => ['ro' => 'Pompe și vase de expansiune', 'ru' => 'Насосы и расширительные баки'],
        'robineti-si-conexiuni' => ['ro' => 'Robinete și conexiuni', 'ru' => 'Краны и соединения'],
        'scule-piese-consumabile' => ['ro' => 'Scule, piese și consumabile', 'ru' => 'Инструменты, запчасти и расходники'],
        'termostate-si-stabilizatoare' => ['ro' => 'Termostate și stabilizatoare de tensiune', 'ru' => 'Термостаты и стабилизаторы напряжения'],
        'tevi-si-fitinguri' => ['ro' => 'Țevi și fitinguri', 'ru' => 'Трубы и фитинги'],

        // Centrale
        'cazane-pe-gaz' => ['ro' => 'Centrale termice pe gaz', 'ru' => 'Газовые котлы'],
        'cazane-electrice' => ['ro' => 'Centrale termice electrice', 'ru' => 'Электрические котлы'],
        'cazane-pe-combustibil-solid' => ['ro' => 'Cazane pe combustibil solid', 'ru' => 'Твердотопливные котлы'],

        // Conditionere
        'rezidentiale' => ['ro' => 'Aer condiționat pentru casă', 'ru' => 'Бытовые кондиционеры'],
        'comerciale' => ['ro' => 'Aer condiționat comercial', 'ru' => 'Коммерческие кондиционеры'],
        'convectoare' => ['ro' => 'Convectoare', 'ru' => 'Конвекторы'],
        'ventilatoare' => ['ro' => 'Ventilatoare', 'ru' => 'Вентиляторы'],
        'ventilare-prin-recuperare' => ['ro' => 'Ventilare cu recuperare de căldură', 'ru' => 'Вентиляция с рекуперацией тепла'],

        // Boilere
        'electrice' => ['ro' => 'Boilere electrice', 'ru' => 'Электрические бойлеры'],
        'mixte' => ['ro' => 'Boilere mixte', 'ru' => 'Комбинированные бойлеры'],

        // Pompe și vase
        'de-circulatie' => ['ro' => 'Pompe de circulație', 'ru' => 'Циркуляционные насосы'],
        'de-drenaj' => ['ro' => 'Pompe de drenaj', 'ru' => 'Дренажные насосы'],
        'hidrofoare' => ['ro' => 'Hidrofoare', 'ru' => 'Гидрофоры'],
        'submersibile' => ['ro' => 'Pompe submersibile', 'ru' => 'Погружные насосы'],
        'vase-de-expansiune' => ['ro' => 'Vase de expansiune', 'ru' => 'Расширительные баки'],
        'cu-suport' => ['ro' => 'Vase de expansiune cu suport', 'ru' => 'Расширительные баки с кронштейном'],
        'hidrofor' => ['ro' => 'Vase de expansiune pentru hidrofor', 'ru' => 'Расширительные баки для гидрофора'],
        'universale' => ['ro' => 'Vase de expansiune universale', 'ru' => 'Универсальные расширительные баки'],

        // Podele calde
        'casete-distribuitor' => ['ro' => 'Casete pentru distribuitoare', 'ru' => 'Коллекторные шкафы'],
        'componente' => ['ro' => 'Componente pentru încălzire prin pardoseală', 'ru' => 'Комплектующие для тёплого пола'],
        'distribuitoare' => ['ro' => 'Distribuitoare pentru încălzire', 'ru' => 'Коллекторы для отопления'],

        // Radiatoare
        'aluminiu' => ['ro' => 'Radiatoare din aluminiu', 'ru' => 'Алюминиевые радиаторы'],
        'bimetal' => ['ro' => 'Radiatoare bimetal', 'ru' => 'Биметаллические радиаторы'],
        'otel' => ['ro' => 'Radiatoare din oțel', 'ru' => 'Стальные радиаторы'],
        'baie' => ['ro' => 'Radiatoare pentru baie', 'ru' => 'Радиаторы для ванной'],
        'accesorii' => ['ro' => 'Accesorii pentru radiatoare', 'ru' => 'Аксессуары для радиаторов'],

        // Arzătoare
        'gaz' => ['ro' => 'Arzătoare pe gaz', 'ru' => 'Газовые горелки'],
        'motorina' => ['ro' => 'Arzătoare pe motorină', 'ru' => 'Дизельные горелки'],
        'combinate' => ['ro' => 'Arzătoare combinate', 'ru' => 'Комбинированные горелки'],

        // Kit de evacuare
        'cosuri-de-fum' => ['ro' => 'Coșuri de fum', 'ru' => 'Дымоходы'],
        'cot-coaxial' => ['ro' => 'Coturi coaxiale', 'ru' => 'Коаксиальные отводы'],

        // Termostate și stabilizatoare
        'termostate' => ['ro' => 'Termostate pentru centrale', 'ru' => 'Термостаты для котлов'],
        'stabilizatoare' => ['ro' => 'Stabilizatoare de tensiune', 'ru' => 'Стабилизаторы напряжения'],
        'detectoare-de-gaz' => ['ro' => 'Detectoare de gaz', 'ru' => 'Датчики утечки газа'],
        'detectoare-de-fum' => ['ro' => 'Detectoare de fum', 'ru' => 'Датчики дыма'],
        'regulatoare-de-gaz' => ['ro' => 'Regulatoare de gaz', 'ru' => 'Газовые редукторы'],

        // Robinete și conexiuni
        'robineti' => ['ro' => 'Robinete', 'ru' => 'Краны'],
        'robineti-apa' => ['ro' => 'Robinete pentru apă', 'ru' => 'Краны для воды'],
        'robineti-gaz' => ['ro' => 'Robinete pentru gaz', 'ru' => 'Газовые краны'],
        'robineti-radiatoare' => ['ro' => 'Robinete pentru radiatoare', 'ru' => 'Радиаторные краны'],
        'accesorii-robineti-si-conexiuni' => ['ro' => 'Accesorii pentru robinete', 'ru' => 'Аксессуары для кранов'],
        'consumabile_robineti' => ['ro' => 'Consumabile pentru robinete', 'ru' => 'Расходники для кранов'],
        'accesorii-pentru-baie' => ['ro' => 'Accesorii pentru baie', 'ru' => 'Аксессуары для ванной'],
        'contoare-de-apa' => ['ro' => 'Contoare de apă', 'ru' => 'Счётчики воды'],
        'furtuni' => ['ro' => 'Furtunuri flexibile', 'ru' => 'Гибкие шланги'],
        'garnitura-pentru-furtuni' => ['ro' => 'Garnituri pentru furtunuri', 'ru' => 'Прокладки для шлангов'],
        'reductoare-de-presiune' => ['ro' => 'Reductoare de presiune', 'ru' => 'Редукторы давления'],

        // Țevi și fitinguri
        'conducta-de-apa' => ['ro' => 'Țevi pentru apă', 'ru' => 'Водопроводные трубы'],
        'fitinguri' => ['ro' => 'Fitinguri pentru țevi de apă', 'ru' => 'Фитинги для водопровода'],
        'accesorii-tevi-fitinguri' => ['ro' => 'Accesorii pentru țevi', 'ru' => 'Аксессуары для труб'],
        'cupru' => ['ro' => 'Țevi și fitinguri din cupru', 'ru' => 'Медные трубы и фитинги'],
        'fiting-cupru' => ['ro' => 'Fitinguri din cupru', 'ru' => 'Медные фитинги'],
        'teava-cupru' => ['ro' => 'Țeavă de cupru', 'ru' => 'Медная труба'],
        'pexal' => ['ro' => 'Țevi și fitinguri Pexal', 'ru' => 'Трубы и фитинги Pexal'],
        'fiting-pexal' => ['ro' => 'Fitinguri Pexal', 'ru' => 'Фитинги Pexal'],
        'teava-pexal' => ['ro' => 'Țeavă Pexal metal-plastic', 'ru' => 'Металлопластиковая труба Pexal'],
        'pp' => ['ro' => 'Țevi și fitinguri PP', 'ru' => 'Трубы и фитинги PP'],
        'fiting-pp' => ['ro' => 'Fitinguri PP', 'ru' => 'Фитинги PP'],
        'teava-pp' => ['ro' => 'Țeavă PP', 'ru' => 'Труба PP'],
        'ppr' => ['ro' => 'Țevi și fitinguri PPR', 'ru' => 'Трубы и фитинги PPR'],
        'fiting-ppr' => ['ro' => 'Fitinguri PPR', 'ru' => 'Фитинги PPR'],
        'teava-ppr' => ['ro' => 'Țeavă PPR', 'ru' => 'Труба PPR'],
        'pvc' => ['ro' => 'Țevi și fitinguri PVC', 'ru' => 'Трубы и фитинги PVC'],
        'fiting-pvc' => ['ro' => 'Fitinguri PVC', 'ru' => 'Фитинги PVC'],
        'teava-pvc' => ['ro' => 'Țeavă PVC', 'ru' => 'Труба PVC'],
        'fiting-alama' => ['ro' => 'Fitinguri din alamă', 'ru' => 'Латунные фитинги'],
        'fonta' => ['ro' => 'Fitinguri din fontă', 'ru' => 'Чугунные фитинги'],
        'zinc' => ['ro' => 'Fitinguri zincate', 'ru' => 'Оцинкованные фитинги'],
        'izolatie' => ['ro' => 'Izolație pentru țevi', 'ru' => 'Изоляция для труб'],

        // Scule, piese, consumabile
        'scule' => ['ro' => 'Scule pentru instalații', 'ru' => 'Инструмент для монтажа'],
        'piese' => ['ro' => 'Piese de schimb', 'ru' => 'Запчасти'],
        'consumabile-scule-piese-consumabile' => ['ro' => 'Consumabile pentru instalații', 'ru' => 'Расходные материалы для монтажа'],
    ],

    /* Root category slugs whose products Kazinst installs and puts into service (FAQ + description text). */
    'installed' => ['centrale', 'conditionere', 'boilere', 'radiatoare', 'arzatoare', 'podele-calde', 'pompe-si-vase-de-expansiune'],
];
