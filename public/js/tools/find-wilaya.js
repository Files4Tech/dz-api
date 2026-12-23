// Finds the code of a wilaya of Algeria from its name, in French, English or Arabic.
//
//   findWilaya('Algiers')          // "16"
//   findWilaya('wilaya de bejaia') // "06"
//   findWilaya('Constantin')       // "25", a small typing error is accepted
//   findWilaya('Paris')            // null
//
// Division of 2026, in 69 wilayas. The names are written as they can be found in a file: add yours.
const WILAYA_NAMES = {
    "01": ["Adrar", "أدرار"],
    "02": ["Chlef", "الشلف"],
    "03": ["Laghouat", "الأغواط", "El Aghouat"],
    "04": ["Oum El Bouaghi", "أم البواقي", "OEB"],
    "05": ["Batna", "باتنة"],
    "06": ["Béjaïa", "بجاية", "Bgayet"],
    "07": ["Biskra", "بسكرة"],
    "08": ["Béchar", "بشار"],
    "09": ["Blida", "البليدة"],
    "10": ["Bouira", "البويرة"],
    "11": ["Tamanrasset", "تمنراست", "Tamanghasset", "تامنغست", "تمنغست"],
    "12": ["Tébessa", "تبسة"],
    "13": ["Tlemcen", "تلمسان", "Telemcen"],
    "14": ["Tiaret", "تيارت"],
    "15": ["Tizi Ouzou", "تيزي وزو"],
    "16": ["Alger", "Algiers", "الجزائر", "El Djazair", "Alger Centre", "الجزائر العاصمة"],
    "17": ["Djelfa", "الجلفة"],
    "18": ["Jijel", "جيجل"],
    "19": ["Sétif", "سطيف"],
    "20": ["Saïda", "سعيدة"],
    "21": ["Skikda", "سكيكدة"],
    "22": ["Sidi Bel Abbès", "سيدي بلعباس", "SBA", "Sidi Bel Abbas"],
    "23": ["Annaba", "عنابة"],
    "24": ["Guelma", "قالمة"],
    "25": ["Constantine", "قسنطينة", "Ksentina", "Qacentina"],
    "26": ["Médéa", "المدية"],
    "27": ["Mostaganem", "مستغانم"],
    "28": ["M'Sila", "المسيلة"],
    "29": ["Mascara", "معسكر", "Mouaskar"],
    "30": ["Ouargla", "ورقلة", "Wargla"],
    "31": ["Oran", "وهران", "Wahran", "Ouahran"],
    "32": ["El Bayadh", "البيض"],
    "33": ["Illizi", "إليزي"],
    "34": ["Bordj Bou Arreridj", "برج بوعريريج", "BBA", "Bordj"],
    "35": ["Boumerdès", "بومرداس"],
    "36": ["El Tarf", "الطارف", "Taref"],
    "37": ["Tindouf", "تندوف"],
    "38": ["Tissemsilt", "تيسمسيلت"],
    "39": ["El Oued", "الوادي", "Oued Souf", "Souf", "وادي سوف"],
    "40": ["Khenchela", "خنشلة"],
    "41": ["Souk Ahras", "سوق أهراس"],
    "42": ["Tipaza", "تيبازة", "Tipasa"],
    "43": ["Mila", "ميلة"],
    "44": ["Aïn Defla", "عين الدفلة", "عين الدفلى"],
    "45": ["Naâma", "النعامة"],
    "46": ["Aïn Témouchent", "عين تيموشنت"],
    "47": ["Ghardaïa", "غرداية"],
    "48": ["Relizane", "غليزان", "Ghelizane"],
    "49": ["Timimoun", "تيميمون"],
    "50": ["Bordj Badji Mokhtar", "برج باجي مختار", "BBM"],
    "51": ["Ouled Djellal", "أولاد جلال"],
    "52": ["Béni Abbès", "بني عباس"],
    "53": ["In Salah", "عين صالح", "Ain Salah", "إن صالح"],
    "54": ["In Guezzam", "عين قزام", "Ain Guezzam", "إن قزام"],
    "55": ["Touggourt", "تقرت", "توقرت"],
    "56": ["Djanet", "جانت"],
    "57": ["El Meghaier", "المغير", "El M'Ghair"],
    "58": ["El Menia", "المنيعة", "El Meniaa", "El Golea"],
    "59": ["Aflou", "أفلو", "Aflo"],
    "60": ["Barika", "بريكة"],
    "61": ["El Kantara", "القنطرة"],
    "62": ["Bir El Ater", "بئر العاتر", "Bir-El-Ater", "Bir Ater"],
    "63": ["El Aricha", "العريشة", "Aricha"],
    "64": ["Ksar Chellala", "قصر الشلالة", "Kasr Chellala"],
    "65": ["Aïn Oussera", "عين وسارة", "Ain Oussara", "Ain Ouessara", "Ain Wessara"],
    "66": ["Messaad", "مسعد", "Messad"],
    "67": ["Ksar El Boukhari", "قصر البخاري", "Ksar Boukhari"],
    "68": ["Bou Saâda", "بوسعادة", "Boussaada", "Bousaada", "بو سعادة"],
    "69": ["El Abiodh Sidi Cheikh", "الأبيض سيدي الشيخ", "Labiodh Sidi Cheikh"],
};

// "Wilaya d'El-Oued" and "el oued" become "oued", "الأغواط" becomes "اغواط".
const normalizeWilaya = (text) => String(text ?? '')
    .normalize('NFKD').replace(/[\p{M}\u0640]/gu, '') // The accents, the Arabic vowels and the tatweel.
    .toLowerCase()
    .replace(/[’‘`´]/g, "'")
    .replace(/[إأآٱ]/g, 'ا').replace(/ى/g, 'ي').replace(/ة/g, 'ه')
    .replace(/[^\p{L}']+/gu, ' ').trim()
    .replace(/^(wilaya|province|ولايه)( of| de| du)? (d')?/, '')
    .replace(/^(el|al) |^ال(?=...)/, '')
    .replace(/[ ']/g, '');

const WILAYA_INDEX = new Map(Object.entries(WILAYA_NAMES)
    .flatMap(([code, names]) => names.map((name) => [normalizeWilaya(name), code])));

// Levenshtein distance: the number of letters to add, remove or replace.
const countTypingErrors = (a, b) => {
    let previous = Array.from({ length: b.length + 1 }, (_, index) => index);
    for (let i = 1; i <= a.length; i += 1) {
        const current = [i];
        for (let j = 1; j <= b.length; j += 1) {
            current[j] = Math.min(previous[j] + 1, current[j - 1] + 1, previous[j - 1] + (a[i - 1] === b[j - 1] ? 0 : 1));
        }
        previous = current;
    }

    return previous[b.length];
};

function findWilaya(text) {
    // The text is only a code: "6", "06" or 6.
    const number = /^\s*0*(\d{1,2})\s*$/.exec(String(text ?? ''));
    if (number) {
        const code = number[1].padStart(2, '0');
        return code in WILAYA_NAMES ? code : null;
    }

    const name = normalizeWilaya(text);
    if (WILAYA_INDEX.has(name)) {
        return WILAYA_INDEX.get(name);
    }

    // Short names must be exact: "Mila" and "Bila" are too close to guess.
    let best = name.length >= 8 ? 2 : name.length >= 5 ? 1 : 0;
    let codes = new Set();
    WILAYA_INDEX.forEach((code, known) => {
        if (best === 0 || known.length < 5) {
            return;
        }
        const errors = countTypingErrors(name, known);
        if (errors < best) {
            codes = new Set();
            best = errors;
        }
        if (errors === best) {
            codes.add(code);
        }
    });

    // Two wilayas as close as each other: no guess.
    return codes.size === 1 ? [...codes][0] : null;
}
