<?php

/**
 * Finds the code of a wilaya of Algeria from its name, in French, English or Arabic.
 *
 *     WilayaFinder::find('Algiers');          // "16"
 *     WilayaFinder::find('wilaya de bejaia'); // "06"
 *     WilayaFinder::find('Constantin');       // "25", a small typing error is accepted
 *     WilayaFinder::find('Paris');            // null
 *
 * PHP 8.1 or later, with the mbstring extension. Add the namespace of your project.
 * Division of 2026, in 69 wilayas. The names are written as they can be found in a file: add yours.
 */
final class WilayaFinder
{
    private const NAMES = [
        '01' => ['Adrar', 'أدرار'],
        '02' => ['Chlef', 'الشلف'],
        '03' => ['Laghouat', 'الأغواط', 'El Aghouat'],
        '04' => ['Oum El Bouaghi', 'أم البواقي', 'OEB'],
        '05' => ['Batna', 'باتنة'],
        '06' => ['Béjaïa', 'بجاية', 'Bgayet'],
        '07' => ['Biskra', 'بسكرة'],
        '08' => ['Béchar', 'بشار'],
        '09' => ['Blida', 'البليدة'],
        '10' => ['Bouira', 'البويرة'],
        '11' => ['Tamanrasset', 'تمنراست', 'Tamanghasset', 'تامنغست', 'تمنغست'],
        '12' => ['Tébessa', 'تبسة'],
        '13' => ['Tlemcen', 'تلمسان', 'Telemcen'],
        '14' => ['Tiaret', 'تيارت'],
        '15' => ['Tizi Ouzou', 'تيزي وزو'],
        '16' => ['Alger', 'Algiers', 'الجزائر', 'El Djazair', 'Alger Centre', 'الجزائر العاصمة'],
        '17' => ['Djelfa', 'الجلفة'],
        '18' => ['Jijel', 'جيجل'],
        '19' => ['Sétif', 'سطيف'],
        '20' => ['Saïda', 'سعيدة'],
        '21' => ['Skikda', 'سكيكدة'],
        '22' => ['Sidi Bel Abbès', 'سيدي بلعباس', 'SBA', 'Sidi Bel Abbas'],
        '23' => ['Annaba', 'عنابة'],
        '24' => ['Guelma', 'قالمة'],
        '25' => ['Constantine', 'قسنطينة', 'Ksentina', 'Qacentina'],
        '26' => ['Médéa', 'المدية'],
        '27' => ['Mostaganem', 'مستغانم'],
        '28' => ['M\'Sila', 'المسيلة'],
        '29' => ['Mascara', 'معسكر', 'Mouaskar'],
        '30' => ['Ouargla', 'ورقلة', 'Wargla'],
        '31' => ['Oran', 'وهران', 'Wahran', 'Ouahran'],
        '32' => ['El Bayadh', 'البيض'],
        '33' => ['Illizi', 'إليزي'],
        '34' => ['Bordj Bou Arreridj', 'برج بوعريريج', 'BBA', 'Bordj'],
        '35' => ['Boumerdès', 'بومرداس'],
        '36' => ['El Tarf', 'الطارف', 'Taref'],
        '37' => ['Tindouf', 'تندوف'],
        '38' => ['Tissemsilt', 'تيسمسيلت'],
        '39' => ['El Oued', 'الوادي', 'Oued Souf', 'Souf', 'وادي سوف'],
        '40' => ['Khenchela', 'خنشلة'],
        '41' => ['Souk Ahras', 'سوق أهراس'],
        '42' => ['Tipaza', 'تيبازة', 'Tipasa'],
        '43' => ['Mila', 'ميلة'],
        '44' => ['Aïn Defla', 'عين الدفلة', 'عين الدفلى'],
        '45' => ['Naâma', 'النعامة'],
        '46' => ['Aïn Témouchent', 'عين تيموشنت'],
        '47' => ['Ghardaïa', 'غرداية'],
        '48' => ['Relizane', 'غليزان', 'Ghelizane'],
        '49' => ['Timimoun', 'تيميمون'],
        '50' => ['Bordj Badji Mokhtar', 'برج باجي مختار', 'BBM'],
        '51' => ['Ouled Djellal', 'أولاد جلال'],
        '52' => ['Béni Abbès', 'بني عباس'],
        '53' => ['In Salah', 'عين صالح', 'Ain Salah', 'إن صالح'],
        '54' => ['In Guezzam', 'عين قزام', 'Ain Guezzam', 'إن قزام'],
        '55' => ['Touggourt', 'تقرت', 'توقرت'],
        '56' => ['Djanet', 'جانت'],
        '57' => ['El Meghaier', 'المغير', 'El M\'Ghair'],
        '58' => ['El Menia', 'المنيعة', 'El Meniaa', 'El Golea'],
        '59' => ['Aflou', 'أفلو', 'Aflo'],
        '60' => ['Barika', 'بريكة'],
        '61' => ['El Kantara', 'القنطرة'],
        '62' => ['Bir El Ater', 'بئر العاتر', 'Bir-El-Ater', 'Bir Ater'],
        '63' => ['El Aricha', 'العريشة', 'Aricha'],
        '64' => ['Ksar Chellala', 'قصر الشلالة', 'Kasr Chellala'],
        '65' => ['Aïn Oussera', 'عين وسارة', 'Ain Oussara', 'Ain Ouessara', 'Ain Wessara'],
        '66' => ['Messaad', 'مسعد', 'Messad'],
        '67' => ['Ksar El Boukhari', 'قصر البخاري', 'Ksar Boukhari'],
        '68' => ['Bou Saâda', 'بوسعادة', 'Boussaada', 'Bousaada', 'بو سعادة'],
        '69' => ['El Abiodh Sidi Cheikh', 'الأبيض سيدي الشيخ', 'Labiodh Sidi Cheikh'],
    ];

    private const LETTERS = [
        'à' => 'a', 'â' => 'a', 'ä' => 'a', 'á' => 'a', 'ã' => 'a', 'ç' => 'c', 'é' => 'e', 'è' => 'e', 'ê' => 'e', 'ë' => 'e',
        'î' => 'i', 'ï' => 'i', 'í' => 'i', 'ì' => 'i', 'ô' => 'o', 'ö' => 'o', 'ó' => 'o', 'ò' => 'o', 'ù' => 'u', 'û' => 'u', 'ü' => 'u', 'ú' => 'u',
        '’' => "'", '‘' => "'", '`' => "'", '´' => "'",
        'إ' => 'ا', 'أ' => 'ا', 'آ' => 'ا', 'ٱ' => 'ا', 'ى' => 'ي', 'ة' => 'ه', 'ؤ' => 'و', 'ئ' => 'ي',
    ];

    /** @var array<string, string>|null the codes, indexed by normalized name */
    private static ?array $index = null;

    public static function find(string|int|null $text): ?string
    {
        // The text is only a code: "6", "06" or 6.
        if (preg_match('/^\s*0*(\d{1,2})\s*$/D', (string) $text, $number)) {
            $code = str_pad($number[1], 2, '0', \STR_PAD_LEFT);

            return isset(self::NAMES[$code]) ? $code : null;
        }

        $index = self::$index ??= self::createIndex();
        $name = self::normalize((string) $text);
        if (isset($index[$name])) {
            return $index[$name];
        }

        // Short names must be exact: "Mila" and "Bila" are too close to guess.
        $length = mb_strlen($name);
        $best = $length >= 8 ? 2 : ($length >= 5 ? 1 : 0);
        $codes = [];
        foreach ($index as $known => $code) {
            if (0 === $best || mb_strlen($known) < 5) {
                continue;
            }
            $errors = self::countTypingErrors($name, $known);
            if ($errors < $best) {
                $codes = [];
                $best = $errors;
            }
            if ($errors === $best) {
                $codes[$code] = $code;
            }
        }

        // Two wilayas as close as each other: no guess.
        return 1 === count($codes) ? reset($codes) : null;
    }

    /**
     * "Wilaya d'El-Oued" and "el oued" become "oued", "الأغواط" becomes "اغواط".
     */
    private static function normalize(string $text): string
    {
        $text = strtr(mb_strtolower($text), self::LETTERS);
        $text = (string) preg_replace(
            [
                '/[\p{M}\x{0640}]/u', // The Arabic vowels and the tatweel.
                "/[^\p{L}']+/u",
                '/^ | $/',
                "/^(wilaya|province|ولايه)( of| de| du)? (d')?/u",
                '/^(el|al) |^ال(?=...)/u',
            ],
            ['', ' ', '', '', ''],
            $text,
        );

        return str_replace([' ', "'"], '', $text);
    }

    /**
     * @return array<string, string>
     */
    private static function createIndex(): array
    {
        $index = [];
        foreach (self::NAMES as $code => $names) {
            foreach ($names as $name) {
                // PHP turns the keys "10" to "69" into integers.
                $index[self::normalize($name)] = (string) $code;
            }
        }

        return $index;
    }

    /**
     * Levenshtein distance: the number of letters to add, remove or replace. The function
     * levenshtein() of PHP counts the bytes, and an Arabic letter has two bytes.
     */
    private static function countTypingErrors(string $a, string $b): int
    {
        $lettersOfB = mb_str_split($b);
        $previous = range(0, count($lettersOfB));
        foreach (mb_str_split($a) as $i => $letter) {
            $current = [$i + 1];
            foreach ($lettersOfB as $j => $other) {
                $current[] = min($previous[$j + 1] + 1, $current[$j] + 1, $previous[$j] + ($letter === $other ? 0 : 1));
            }
            $previous = $current;
        }

        return end($previous);
    }
}
