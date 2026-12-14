"""Finds the code of a wilaya of Algeria from its name, in French, English or Arabic.

    find_wilaya("Algiers")           # "16"
    find_wilaya("wilaya de bejaia")  # "06"
    find_wilaya("Constantin")        # "25", a small typing error is accepted
    find_wilaya("Paris")             # None

Division of 2026, in 69 wilayas. The names are written as they can be found in a file: add yours.
"""

import re
import unicodedata

WILAYA_NAMES = {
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
}


def normalize(text):
    """ "Wilaya d'El-Oued" and "el oued" become "oued", "الأغواط" becomes "اغواط"."""
    text = unicodedata.normalize("NFKD", str(text if text is not None else ""))
    # The accents, the Arabic vowels and the tatweel.
    text = "".join(c for c in text if not unicodedata.category(c).startswith("M") and c != "\u0640").lower()
    text = re.sub("[’‘`´]", "'", text)
    text = re.sub("[إأآٱ]", "ا", text).replace("ى", "ي").replace("ة", "ه")
    text = re.sub(r"(?:[^\w']|[\d_])+", " ", text).strip()
    text = re.sub(r"^(wilaya|province|ولايه)( of| de| du)? (d')?", "", text)
    text = re.sub(r"^(el|al) |^ال(?=...)", "", text)
    return re.sub("[ ']", "", text)


INDEX = {normalize(name): code for code, names in WILAYA_NAMES.items() for name in names}


def count_typing_errors(a, b):
    """Levenshtein distance: the number of letters to add, remove or replace."""
    previous = list(range(len(b) + 1))
    for i, letter in enumerate(a, 1):
        current = [i]
        for j, other in enumerate(b, 1):
            current.append(min(previous[j] + 1, current[-1] + 1, previous[j - 1] + (letter != other)))
        previous = current
    return previous[-1]


def find_wilaya(text):
    # The text is only a code: "6", "06" or 6.
    number = re.fullmatch(r"\s*0*([0-9]{1,2})\s*", str(text))
    if number:
        code = number[1].zfill(2)
        return code if code in WILAYA_NAMES else None

    name = normalize(text)
    if name in INDEX:
        return INDEX[name]

    # Short names must be exact: "Mila" and "Bila" are too close to guess.
    limit = 2 if len(name) >= 8 else 1 if len(name) >= 5 else 0
    errors = {known: count_typing_errors(name, known) for known in INDEX if limit and len(known) >= 5}
    best = min(errors.values(), default=limit + 1)
    if best > limit:
        return None

    # Two wilayas as close as each other: no guess.
    codes = {INDEX[known] for known, count in errors.items() if count == best}
    return codes.pop() if len(codes) == 1 else None
