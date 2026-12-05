package com.asloobulhayat.eternalecho.ui.kids

enum class KidsType {
    BALLOON, POPUP, MEMORY, SEQUENCE, MISSING, ODD, DOTS, SHAPES, JOIN, HARAKAT, READ, WEIGHT, CHOICE, RACE
}

data class KidsGame(
    val slug: String,
    val title: String,
    val blurb: String,
    val category: String,
    val type: KidsType,
    val tone: Long,
    val ink: Boolean = false,
    val rounds: Int,
    val style: String? = null,
    val pairs: Int = 4,
    val bank: String? = null,
    val note: String? = null,
)

data class KidsLetter(
    val id: String,
    val glyph: String,
    val name: String,
    val dots: Int,
    val heavy: Boolean?,
    val joins: Boolean,
)

data class KidsMark(val id: String, val name: String, val mark: String, val place: String)

data class KidsSound(val glyph: String, val name: String, val sound: String)

data class KidsJoin(val parts: List<String>, val joined: String, val decoys: List<String>)

data class KidsPromptItem(
    val id: String,
    val prompt: String,
    val label: String,
    val hint: String,
    val hintRtl: Boolean,
    val why: String,
)

data class KidsFact(val id: String, val prompt: String, val answer: Boolean, val why: String)

data class KidsStep(
    val id: String,
    val name: String,
    val glyph: String? = null,
    val hint: String? = null,
    val number: Int? = null,
)

data class KidsFamily(val id: String, val ids: List<String>)

data class KidsMadd(val id: String, val glyph: String, val name: String, val long: Boolean, val why: String)

data class KidsBounce(val id: String, val glyph: String, val name: String, val bounce: Boolean, val why: String)

data class KidsNumber(val id: String, val glyph: String, val name: String)

object KidsCatalog {
    val games: List<KidsGame> = listOf(
        game("balloon-pop", "Balloon Pop", "Pop every balloon that carries the letter shown at the top.", "LETTERS", KidsType.BALLOON, 0xFFE7F3FB, 5),
        game("letter-pop-up", "Letter Pop-Up", "Letters pop out of holes. Tap the right one before it hides.", "LETTERS", KidsType.POPUP, 0xFFFBF3C4, 6),
        game("memory-cards", "Memory Cards", "Turn the cards and match each letter with its name.", "LETTERS", KidsType.MEMORY, 0xFFF3E9FB, 1, pairs = 4),
        game("letter-train", "Letter Train", "Tap the letters in Qaida order and build a train.", "LETTERS", KidsType.SEQUENCE, 0xFFFDE8DF, 4, style = "train"),
        game("missing-letter", "Missing Letter", "One letter is missing from the row. Which one fits?", "LETTERS", KidsType.MISSING, 0xFFE5F6EF, 6),
        game("odd-one-out", "Odd One Out", "All the letters match except one. Can you spot it?", "LETTERS", KidsType.ODD, 0xFFFDE7F0, 6),
        game("dot-detective", "Dot Detective", "One dot, two dots or three? Find the right letter.", "LETTERS", KidsType.DOTS, 0xFFE7F6E8, 6),
        game("lookalike-family", "Lookalike Family", "Tap the letter that does not belong with the others.", "LETTERS", KidsType.ODD, 0xFFFDE7F0, 6, bank = "families"),
        game("arabic-numbers", "Arabic Numbers", "Turn the cards and match each number with its name.", "LETTERS", KidsType.MEMORY, 0xFFF3E9FB, 1, pairs = 4, bank = "numbers"),
        game("letter-shapes", "Letter Shapes", "Letters change shape when they join. Find the letter from its joined shape.", "QAIDA & TAJWEED", KidsType.SHAPES, 0xFFEDF6E4, 6),
        game("join-the-letters", "Join the Letters", "See the letters one by one, then pick how they look written together.", "QAIDA & TAJWEED", KidsType.JOIN, 0xFFFDE8DF, 6),
        game("harakat-hero", "Harakat Hero", "Zabar, zer, pesh and more: name the mark on the letter.", "QAIDA & TAJWEED", KidsType.HARAKAT, 0xFFFBF3C4, 6),
        game("read-it-right", "Read It Right", "Ba, bi or bu? Find the letter with the mark that makes the sound.", "QAIDA & TAJWEED", KidsType.READ, 0xFFE7F3FB, 6),
        game("heavy-or-light", "Heavy or Light", "Is the letter read with a full mouth or a thin sound?", "QAIDA & TAJWEED", KidsType.WEIGHT, 0xFF12382F, 6, ink = true),
        game("long-or-short", "Long or Short", "Is the sound one short vowel, or stretched by alif, waw, or ya?", "QAIDA & TAJWEED", KidsType.WEIGHT, 0xFFE7F3FB, 6, bank = "madd", note = "One vowel is short. Alif, waw, or ya can stretch it."),
        game("bounce-letters", "Bounce Letters", "Qaf, Taw, Ba, Jeem, and Dal bounce when they are quiet.", "QAIDA & TAJWEED", KidsType.WEIGHT, 0xFF12382F, 6, ink = true, bank = "qalqalah", note = "A quiet letter has a sukoon, or you stop on it."),
        game("an-in-un", "An, In, Un", "Two marks add an n sound. Is it an, in, or un?", "QAIDA & TAJWEED", KidsType.HARAKAT, 0xFFFBF3C4, 6, bank = "tanween", note = "Tanween is two marks: two zabar, two zer, or two pesh."),
        game("dua-time", "Dua Time", "Pick the right dua for each moment of the day.", "DUAS & SALAH", KidsType.CHOICE, 0xFFE5F6EF, 6, bank = "duas"),
        game("wudu-steps", "Wudu Steps", "Put the steps of wudu in the right order.", "DUAS & SALAH", KidsType.SEQUENCE, 0xFFE7F3FB, 2, style = "steps", bank = "wudu", note = "This is the usual order. The ears are wiped with the head."),
        game("salah-steps", "Salah Steps", "From takbir to salam: tap the steps of salah in order.", "DUAS & SALAH", KidsType.SEQUENCE, 0xFFF3E9FB, 2, style = "steps", bank = "salah", note = "These are the main steps. In each rak'ah, sujud is done twice."),
        game("prayer-clock", "Prayer Clock", "From dawn to night: tap the five prayers in order.", "DUAS & SALAH", KidsType.SEQUENCE, 0xFFE7F3FB, 2, style = "steps", bank = "prayers", note = "Fajr, Zuhr, Asr, Maghrib, then Isha."),
        game("seerah-path", "Seerah Path", "Read the clue and name the place or the moment.", "SEERAH", KidsType.CHOICE, 0xFFFDE7F0, 6, bank = "seerah"),
        game("who-was-there", "Who Was There", "Read what the person did, then tap the name.", "SEERAH", KidsType.CHOICE, 0xFFF3E9FB, 6, bank = "companions"),
        game("first-then-next", "First, Then, Next", "Put three moments from the Prophet's life in order.", "SEERAH", KidsType.SEQUENCE, 0xFFE5F6EF, 2, style = "steps", bank = "seerah-steps", note = "These moments follow one another in the life of the Prophet, peace and blessings be upon him."),
        game("surah-order", "Surah Order", "Put the short surahs in the order they come in the Quran.", "ISLAM QUIZ", KidsType.SEQUENCE, 0xFFEDF6E4, 2, style = "steps", bank = "surahs"),
        game("surah-meanings", "Surah Meanings", "Read the surah name and pick what it means.", "ISLAM QUIZ", KidsType.CHOICE, 0xFFEDF6E4, 6, bank = "meanings"),
        game("islamic-months", "Islamic Months", "From Muharram to Dhul Hijjah: tap the Hijri months in order.", "ISLAM QUIZ", KidsType.SEQUENCE, 0xFF12382F, 2, style = "steps", bank = "months", ink = true),
        game("five-pillars", "Five Pillars", "Tap the five pillars in the order children usually learn them.", "ISLAM QUIZ", KidsType.SEQUENCE, 0xFFEDF6E4, 2, style = "steps", bank = "pillars", note = "Shahadah, salah, zakat, fasting, then Hajj."),
        game("prophet-stories", "Prophet Stories", "Read the clue and name the prophet.", "ISLAM QUIZ", KidsType.CHOICE, 0xFFFDE7F0, 6, bank = "prophets"),
        game("quiz-race", "Quiz Race", "True or false? Every right answer moves your car forward.", "ISLAM QUIZ", KidsType.RACE, 0xFFFDE7F0, 8),
        game("manners-race", "Manners Race", "True or false? Good manners move your car forward.", "ISLAM QUIZ", KidsType.RACE, 0xFFFDE7F0, 8, bank = "manners"),
    )

    fun find(slug: String): KidsGame? = games.find { it.slug == slug }

    val letters: List<KidsLetter> = listOf(
        letter("alif", "ا", "Alif", 0, false, false),
        letter("ba", "ب", "Ba", 1, false, true),
        letter("ta", "ت", "Ta", 2, false, true),
        letter("tha", "ث", "Tha", 3, false, true),
        letter("jeem", "ج", "Jeem", 1, false, true),
        letter("hah", "ح", "Ha", 0, false, true),
        letter("kha", "خ", "Kha", 1, true, true),
        letter("dal", "د", "Dal", 0, false, false),
        letter("dhal", "ذ", "Dhal", 1, false, false),
        letter("ra", "ر", "Ra", 0, null, false),
        letter("zay", "ز", "Zay", 1, false, false),
        letter("seen", "س", "Seen", 0, false, true),
        letter("sheen", "ش", "Sheen", 3, false, true),
        letter("sad", "ص", "Sad", 0, true, true),
        letter("dad", "ض", "Dad", 1, true, true),
        letter("taw", "ط", "Taw", 0, true, true),
        letter("zaw", "ظ", "Zaw", 1, true, true),
        letter("ain", "ع", "Ain", 0, false, true),
        letter("ghain", "غ", "Ghain", 1, true, true),
        letter("fa", "ف", "Fa", 1, false, true),
        letter("qaf", "ق", "Qaf", 2, true, true),
        letter("kaf", "ك", "Kaf", 0, false, true),
        letter("lam", "ل", "Lam", 0, null, true),
        letter("meem", "م", "Meem", 0, false, true),
        letter("noon", "ن", "Noon", 1, false, true),
        letter("waw", "و", "Waw", 0, false, false),
        letter("heh", "ه", "Heh", 0, false, true),
        letter("ya", "ي", "Ya", 2, false, true),
    )

    val marks: List<KidsMark> = listOf(
        KidsMark("zabar", "Zabar", "\u064E", "above the letter"),
        KidsMark("zer", "Zer", "\u0650", "below the letter"),
        KidsMark("pesh", "Pesh", "\u064F", "above the letter"),
        KidsMark("jazm", "Jazm", "\u0652", "above the letter"),
        KidsMark("shadda", "Shadda", "\u0651", "above the letter"),
    )

    val sounds: List<KidsSound> = listOf(
        KidsSound("ب", "Ba", "b"),
        KidsSound("ت", "Ta", "t"),
        KidsSound("م", "Meem", "m"),
        KidsSound("ل", "Lam", "l"),
        KidsSound("ن", "Noon", "n"),
        KidsSound("س", "Seen", "s"),
    )

    val joins: List<KidsJoin> = listOf(
        KidsJoin(listOf("ب", "ا"), "با", listOf("اب", "تا")),
        KidsJoin(listOf("م", "ا"), "ما", listOf("ام", "نا")),
        KidsJoin(listOf("ل", "ا"), "لا", listOf("ال", "ما")),
        KidsJoin(listOf("ن", "و", "ر"), "نور", listOf("رون", "نوم")),
        KidsJoin(listOf("ق", "ل", "م"), "قلم", listOf("لقم", "مقل")),
        KidsJoin(listOf("ع", "ل", "م"), "علم", listOf("لمع", "عمل")),
        KidsJoin(listOf("ك", "ت", "ب"), "كتب", listOf("بتك", "تكب")),
        KidsJoin(listOf("ب", "س", "م"), "بسم", listOf("سبم", "مسب")),
    )

    val duas: List<KidsPromptItem> = listOf(
        prompt("before-eat", "Before you eat", "In the name of Allah.", "بِسْمِ اللَّهِ", true, "Before eating, we begin with Bismillah."),
        prompt("after-eat", "After you eat", "Praise be to Allah, who fed me this and provided it for me.", "الْحَمْدُ لِلَّهِ الَّذِي أَطْعَمَنِي هَذَا وَرَزَقَنِيهِ", true, "After eating, we thank Allah for the food."),
        prompt("sleep", "Before you sleep", "In Your name, O Allah, I die and I live.", "بِاسْمِكَ اللَّهُمَّ أَمُوتُ وَأَحْيَا", true, "Before sleep, we say this dua."),
        prompt("wake", "When you wake", "Praise be to Allah, who gave us life after death, and to Him is the return.", "الْحَمْدُ لِلَّهِ الَّذِي أَحْيَانَا بَعْدَ مَا أَمَاتَنَا وَإِلَيْهِ النُّشُور", true, "When we wake, we praise Allah for giving us life again."),
        prompt("enter-bath", "Entering the bathroom", "O Allah, I seek refuge in You from evil.", "اللَّهُمَّ إِنِّي أَعُوذُ بِكَ مِنَ الْخُبُثِ وَالْخَبَائِثِ", true, "We ask Allah for protection before entering the bathroom."),
        prompt("leave-bath", "Leaving the bathroom", "I ask Your forgiveness.", "غُفْرَانَكَ", true, "Leaving the bathroom, we say Ghufranaka."),
        prompt("leave-home", "Leaving the house", "In the name of Allah, I place my trust in Allah.", "بِسْمِ اللَّهِ تَوَكَّلْتُ عَلَى اللَّهِ", true, "Leaving home, we go out in Allah's name and trust."),
        prompt("masjid", "Entering the masjid", "O Allah, open for me the doors of Your mercy.", "اللَّهُمَّ افْتَحْ لِي أَبْوَابَ رَحْمَتِكَ", true, "Entering the masjid, we ask Allah to open the doors of mercy."),
        prompt("sneeze", "When you sneeze", "Praise be to Allah.", "الْحَمْدُ لِلَّهِ", true, "After a sneeze, we say Alhamdulillah."),
        prompt("enter-home", "Entering the house", "In the name of Allah we enter, and upon Allah our Lord we rely.", "بِسْمِ اللَّهِ وَلَجْنَا، وَعَلَى اللَّهِ رَبِّنَا تَوَكَّلْنَا", true, "Entering home, we mention Allah's name."),
    )

    val prophets: List<KidsPromptItem> = listOf(
        story("nuh", "Nuh", "Allah told him to build an ark. A flood came, and the believers were saved in it.", false),
        story("ibrahim", "Ibrahim", "His people worshiped idols. They threw him into a fire, and Allah made the fire cool and safe.", false),
        story("musa", "Musa", "Allah spoke to him and sent him to Firawn. A path opened through the sea for the believers.", false),
        story("yusuf", "Yusuf", "His brothers left him in a well. Allah later raised him to a high place in Egypt.", false),
        story("yunus", "Yunus", "A great fish swallowed him, and he called to Allah in the darkness.", false),
        story("sulayman", "Sulayman", "Allah gave him a kingdom. He understood the speech of birds, and the wind carried him.", false),
        story("ayyub", "Ayyub", "He became ill and lost what he had. He stayed patient and kept trusting Allah.", false),
        story("isa", "Isa", "He was born to Maryam with no father. As a baby, he said that he was a servant of Allah.", false),
        story("muhammad", "Muhammad", "He is the last messenger. The Quran was revealed to him, beginning in the cave of Hira in Makkah.", true),
        story("ismail", "Ismail", "He was the son of Ibrahim. He stayed in Makkah with his mother Hajar, and Zamzam sprang up for them.", false),
        story("dawud", "Dawud", "Allah gave him the Zabur. He was a king, and iron became soft in his hands.", false),
        story("yaqub", "Yaqub", "He was the father of Yusuf. He waited with patience until Allah brought his son back.", false),
    )

    val facts: List<KidsFact> = listOf(
        fact("Muslims pray five times a day.", true, "The five prayers are Fajr, Zuhr, Asr, Maghrib, and Isha."),
        fact("The Quran has 114 surahs.", true, "The Quran has 114 surahs."),
        fact("Ramadan is the ninth Islamic month.", true, "Ramadan is the ninth month. Muharram is the first."),
        fact("Hajj is performed in Dhul Hijjah.", true, "Hajj takes place in Dhul Hijjah."),
        fact("The qibla is the Ka'bah in Makkah.", true, "We face the Ka'bah in Makkah."),
        fact("Wudu is made before salah.", true, "We make wudu, then we stand for salah."),
        fact("There are twelve months in the Islamic year.", true, "The Hijri year has twelve months."),
        fact("Al-Fatiha is the first surah of the Quran.", true, "Al-Fatiha is first. An-Nas is last."),
        fact("Eid al-Fitr comes after Ramadan.", true, "Eid al-Fitr is the celebration after the fasting of Ramadan."),
        fact("Sawm means fasting.", true, "Sawm is fasting. Zakat is giving a set share of wealth."),
        fact("Muslims pray three times a day.", false, "Muslims pray five times a day."),
        fact("The Quran has 30 surahs.", false, "The Quran has 114 surahs. It is divided into 30 juz."),
        fact("Ramadan is the first Islamic month.", false, "Muharram is the first month. Ramadan is the ninth."),
        fact("The qibla is Madinah.", false, "The qibla is the Ka'bah in Makkah."),
        fact("An-Nas is the first surah.", false, "Al-Fatiha is the first surah. An-Nas is the last."),
        fact("Jumu'ah is the Monday prayer.", false, "Jumu'ah is the Friday prayer."),
    )

    val wudu: List<KidsStep> = listOf(
        KidsStep("hands", "Wash the hands"),
        KidsStep("mouth", "Rinse the mouth"),
        KidsStep("nose", "Rinse the nose"),
        KidsStep("face", "Wash the face"),
        KidsStep("arms", "Wash the arms"),
        KidsStep("head", "Wipe the head"),
        KidsStep("feet", "Wash the feet"),
    )

    val salah: List<KidsStep> = listOf(
        KidsStep("takbir", "Takbir", hint = "Allahu akbar"),
        KidsStep("fatiha", "Al-Fatiha", hint = "Recite while standing"),
        KidsStep("ruku", "Ruku", hint = "Bow"),
        KidsStep("sujud", "Sujud", hint = "Forehead on the ground"),
        KidsStep("tashahhud", "Tashahhud", hint = "The sitting dua"),
        KidsStep("salam", "Salam", hint = "Assalamu alaikum"),
    )

    val surahs: List<KidsStep> = listOf(
        KidsStep("fil", "Al-Fil", hint = "الفيل", number = 105),
        KidsStep("quraysh", "Quraysh", hint = "قريش", number = 106),
        KidsStep("maun", "Al-Ma'un", hint = "الماعون", number = 107),
        KidsStep("kawthar", "Al-Kawthar", hint = "الكوثر", number = 108),
        KidsStep("kafirun", "Al-Kafirun", hint = "الكافرون", number = 109),
        KidsStep("nasr", "An-Nasr", hint = "النصر", number = 110),
        KidsStep("masad", "Al-Masad", hint = "المسد", number = 111),
        KidsStep("ikhlas", "Al-Ikhlas", hint = "الإخلاص", number = 112),
        KidsStep("falaq", "Al-Falaq", hint = "الفلق", number = 113),
        KidsStep("nas", "An-Nas", hint = "الناس", number = 114),
    )

    val prayers: List<KidsStep> = listOf(
        KidsStep("fajr", "Fajr", hint = "At dawn"),
        KidsStep("zuhr", "Zuhr", hint = "After midday"),
        KidsStep("asr", "Asr", hint = "Afternoon"),
        KidsStep("maghrib", "Maghrib", hint = "At sunset"),
        KidsStep("isha", "Isha", hint = "At night"),
    )

    val pillars: List<KidsStep> = listOf(
        KidsStep("shahadah", "Shahadah", hint = "The testimony of faith"),
        KidsStep("salah", "Salah", hint = "Five prayers each day"),
        KidsStep("zakat", "Zakat", hint = "A set share of wealth"),
        KidsStep("sawm", "Sawm", hint = "Fasting in Ramadan"),
        KidsStep("hajj", "Hajj", hint = "Pilgrimage to Makkah"),
    )

    val seerahEarly: List<KidsStep> = listOf(
        KidsStep("born", "Born in Makkah", hint = "The city of his birth"),
        KidsStep("halimah", "Nursed by Halimah", hint = "She cared for him as a baby"),
        KidsStep("hira", "Revelation in Hira", hint = "The first words of the Quran"),
    )

    val seerahHijrah: List<KidsStep> = listOf(
        KidsStep("thawr", "Hid with Abu Bakr", hint = "In the cave of Thawr"),
        KidsStep("quba", "Stopped at Quba", hint = "He built a masjid here"),
        KidsStep("madinah", "Entered Madinah", hint = "The city of the Hijrah"),
    )

    val families: List<KidsFamily> = listOf(
        KidsFamily("ba", listOf("ba", "ta", "tha")),
        KidsFamily("jeem", listOf("jeem", "hah", "kha")),
        KidsFamily("dal", listOf("dal", "dhal")),
        KidsFamily("ra", listOf("ra", "zay")),
        KidsFamily("seen", listOf("seen", "sheen")),
        KidsFamily("sad", listOf("sad", "dad")),
        KidsFamily("taw", listOf("taw", "zaw")),
        KidsFamily("ain", listOf("ain", "ghain")),
        KidsFamily("fa", listOf("fa", "qaf")),
    )

    val numbers: List<KidsNumber> = listOf(
        KidsNumber("one", "١", "One"),
        KidsNumber("two", "٢", "Two"),
        KidsNumber("three", "٣", "Three"),
        KidsNumber("four", "٤", "Four"),
        KidsNumber("five", "٥", "Five"),
        KidsNumber("six", "٦", "Six"),
        KidsNumber("seven", "٧", "Seven"),
        KidsNumber("eight", "٨", "Eight"),
        KidsNumber("nine", "٩", "Nine"),
        KidsNumber("ten", "١٠", "Ten"),
    )

    val madd: List<KidsMadd> = listOf(
        KidsMadd("ba-a", "بَ", "Ba", false, "Ba is short. Zabar alone is one short sound."),
        KidsMadd("ba-aa", "بَا", "Baa", true, "Baa is long. Alif stretches the zabar."),
        KidsMadd("bi", "بِ", "Bi", false, "Bi is short. Zer alone is one short sound."),
        KidsMadd("bee", "بِي", "Bee", true, "Bee is long. Ya stretches the zer."),
        KidsMadd("bu", "بُ", "Bu", false, "Bu is short. Pesh alone is one short sound."),
        KidsMadd("boo", "بُو", "Boo", true, "Boo is long. Waw stretches the pesh."),
        KidsMadd("ma", "مَ", "Ma", false, "Ma is short. Zabar alone is one short sound."),
        KidsMadd("maa", "مَا", "Maa", true, "Maa is long. Alif stretches the zabar."),
        KidsMadd("si", "سِ", "Si", false, "Si is short. Zer alone is one short sound."),
        KidsMadd("see", "سِي", "See", true, "See is long. Ya stretches the zer."),
        KidsMadd("nu", "نُ", "Nu", false, "Nu is short. Pesh alone is one short sound."),
        KidsMadd("noo", "نُو", "Noo", true, "Noo is long. Waw stretches the pesh."),
    )

    private const val bounceLine = "The letters that bounce are Qaf, Taw, Ba, Jeem, and Dal."

    val qalqalah: List<KidsBounce> = listOf(
        KidsBounce("qaf", "قْ", "Qaf", true, "Qaf bounces when it is quiet. $bounceLine"),
        KidsBounce("taw", "طْ", "Taw", true, "Taw bounces when it is quiet. $bounceLine"),
        KidsBounce("ba", "بْ", "Ba", true, "Ba bounces when it is quiet. $bounceLine"),
        KidsBounce("jeem", "جْ", "Jeem", true, "Jeem bounces when it is quiet. $bounceLine"),
        KidsBounce("dal", "دْ", "Dal", true, "Dal bounces when it is quiet. $bounceLine"),
        KidsBounce("seen", "سْ", "Seen", false, "Seen stays quiet. $bounceLine"),
        KidsBounce("meem", "مْ", "Meem", false, "Meem stays quiet. $bounceLine"),
        KidsBounce("noon", "نْ", "Noon", false, "Noon stays quiet. $bounceLine"),
        KidsBounce("lam", "لْ", "Lam", false, "Lam stays quiet. $bounceLine"),
        KidsBounce("kha", "خْ", "Kha", false, "Kha stays quiet. $bounceLine"),
        KidsBounce("fa", "فْ", "Fa", false, "Fa stays quiet. $bounceLine"),
        KidsBounce("ain", "عْ", "Ain", false, "Ain stays quiet. $bounceLine"),
    )

    val tanween: List<KidsMark> = listOf(
        KidsMark("an", "An", "\u064B", "An is two zabar above the letter. It adds the sound n."),
        KidsMark("in", "In", "\u064D", "In is two zer below the letter. It adds the sound n."),
        KidsMark("un", "Un", "\u064C", "Un is two pesh above the letter. It adds the sound n."),
    )

    val seerah: List<KidsPromptItem> = listOf(
        prompt("hira", "The first words of the Quran came down in this cave.", "Cave of Hira", "غار حراء", true, "The Prophet, peace and blessings be upon him, received the first revelation in the cave of Hira."),
        prompt("makkah", "He was born in this city.", "Makkah", "مكة", true, "The Prophet, peace and blessings be upon him, was born in Makkah."),
        prompt("elephant", "He was born in the year an army came to Makkah with an elephant.", "Year of the Elephant", "عام الفيل", true, "The Prophet, peace and blessings be upon him, was born in the Year of the Elephant."),
        prompt("thawr", "He hid in this cave with Abu Bakr during the Hijrah.", "Cave of Thawr", "غار ثور", true, "The Prophet, peace and blessings be upon him, hid with Abu Bakr in the cave of Thawr on the way to Madinah."),
        prompt("quba", "He built the first masjid here, just before Madinah.", "Quba", "قباء", true, "The Prophet, peace and blessings be upon him, built the first masjid at Quba."),
        prompt("madinah", "He settled in this city after leaving Makkah.", "Madinah", "المدينة", true, "The Prophet, peace and blessings be upon him, made the Hijrah to Madinah."),
        prompt("taif", "The people of this town turned him away, and he asked Allah to guide them.", "Ta'if", "الطائف", true, "In Ta'if, the Prophet, peace and blessings be upon him, asked Allah to guide the people who turned him away."),
        prompt("nabawi", "This is the masjid he built where he settled.", "Masjid an-Nabawi", "المسجد النبوي", true, "The Prophet, peace and blessings be upon him, built Masjid an-Nabawi in Madinah."),
    )

    val companions: List<KidsPromptItem> = listOf(
        prompt("aminah", "She was his mother.", "Aminah", "آمنة", true, "Aminah was the mother of the Prophet, peace and blessings be upon him."),
        prompt("halimah", "She nursed him in the desert when he was a baby.", "Halimah", "حليمة", true, "Halimah nursed the Prophet, peace and blessings be upon him, when he was a baby."),
        prompt("muttalib", "His grandfather cared for him when he was a boy.", "Abdul Muttalib", "عبد المطلب", true, "Abdul Muttalib was the grandfather of the Prophet, peace and blessings be upon him, and cared for him as a boy."),
        prompt("khadijah", "She was his wife, and the first person to believe him.", "Khadijah", "خديجة", true, "Khadijah, may Allah be pleased with her, was the wife of the Prophet, peace and blessings be upon him, and the first to believe him."),
        prompt("abu-bakr", "He traveled with him and hid in the cave on the way to Madinah.", "Abu Bakr", "أبو بكر", true, "Abu Bakr, may Allah be pleased with him, traveled with the Prophet, peace and blessings be upon him, and hid with him in the cave."),
        prompt("ali", "He was his young cousin, and one of the first to believe.", "Ali", "علي", true, "Ali, may Allah be pleased with him, was a young cousin of the Prophet, peace and blessings be upon him, and one of the first to believe."),
        prompt("bilal", "He called the Muslims to prayer.", "Bilal", "بلال", true, "Bilal, may Allah be pleased with him, called the adhan."),
        prompt("anas", "He was a boy in Madinah who served him.", "Anas", "أنس", true, "Anas, may Allah be pleased with him, served the Prophet, peace and blessings be upon him, in Madinah when he was a boy."),
    )

    val meanings: List<KidsPromptItem> = listOf(
        prompt("fatiha", "What does Al-Fatiha mean?", "The Opening", "الفاتحة", true, "Al-Fatiha means the Opening. It is the first surah."),
        prompt("fil", "What does Al-Fil mean?", "The Elephant", "الفيل", true, "Al-Fil means the Elephant."),
        prompt("quraysh", "What does Quraysh mean?", "The people of Quraysh", "قريش", true, "Quraysh is the name of the people of Makkah."),
        prompt("maun", "What does Al-Ma'un mean?", "Small kindnesses", "الماعون", true, "Al-Ma'un means the small kindnesses people share."),
        prompt("kawthar", "What does Al-Kawthar mean?", "Abundance", "الكوثر", true, "Al-Kawthar means abundance."),
        prompt("kafirun", "What does Al-Kafirun mean?", "The Disbelievers", "الكافرون", true, "Al-Kafirun means the Disbelievers."),
        prompt("nasr", "What does An-Nasr mean?", "The Help", "النصر", true, "An-Nasr means the help of Allah."),
        prompt("masad", "What does Al-Masad mean?", "Palm fiber", "المسد", true, "Al-Masad means palm fiber."),
        prompt("ikhlas", "What does Al-Ikhlas mean?", "Sincerity", "الإخلاص", true, "Al-Ikhlas means sincerity."),
        prompt("falaq", "What does Al-Falaq mean?", "The Daybreak", "الفلق", true, "Al-Falaq means the Daybreak."),
        prompt("nas", "What does An-Nas mean?", "Mankind", "الناس", true, "An-Nas means mankind."),
    )

    val manners: List<KidsFact> = listOf(
        fact("We eat with the right hand.", true, "We eat and drink with the right hand."),
        fact("We say salam when we meet a Muslim.", true, "Salam is the greeting of a Muslim."),
        fact("We begin eating with Bismillah.", true, "Before eating, we begin with Bismillah."),
        fact("We say Alhamdulillah after a sneeze.", true, "After a sneeze, we say Alhamdulillah."),
        fact("We speak gently to our parents.", true, "We speak kindly to our parents."),
        fact("We enter the masjid with the right foot.", true, "We step into the masjid with the right foot."),
        fact("We share food with someone who needs it.", true, "Sharing food is a good manner."),
        fact("We waste food on purpose.", false, "We do not waste what Allah provides."),
        fact("We laugh when someone is hurt.", false, "We do not laugh at a person's pain."),
        fact("We enter the bathroom with the right foot.", false, "We enter the bathroom with the left foot."),
        fact("We say unkind words when we are angry.", false, "Anger is not a reason to speak unkindly."),
        fact("We stand for salah without wudu.", false, "We make wudu, then we stand for salah."),
    )

    val months: List<KidsStep> = listOf(
        KidsStep("muharram", "Muharram", hint = "محرم"),
        KidsStep("safar", "Safar", hint = "صفر"),
        KidsStep("rabi1", "Rabi al-Awwal", hint = "ربيع الأول"),
        KidsStep("rabi2", "Rabi al-Thani", hint = "ربيع الثاني"),
        KidsStep("jumada1", "Jumada al-Ula", hint = "جمادى الأولى"),
        KidsStep("jumada2", "Jumada al-Akhirah", hint = "جمادى الآخرة"),
        KidsStep("rajab", "Rajab", hint = "رجب"),
        KidsStep("shaban", "Sha'ban", hint = "شعبان"),
        KidsStep("ramadan", "Ramadan", hint = "رمضان"),
        KidsStep("shawwal", "Shawwal", hint = "شوال"),
        KidsStep("qadah", "Dhul Qa'dah", hint = "ذو القعدة"),
        KidsStep("hijjah", "Dhul Hijjah", hint = "ذو الحجة"),
    )

    fun sequences(game: KidsGame): List<List<KidsStep>> = when (game.bank) {
        "wudu" -> listOf(wudu, wudu)
        "salah" -> listOf(salah, salah)
        "surahs" -> listOf(surahs.take(5), surahs.drop(5))
        "months" -> listOf(months.take(6), months.drop(6))
        "prayers" -> listOf(prayers, prayers)
        "pillars" -> listOf(pillars, pillars)
        "seerah-steps" -> listOf(seerahEarly, seerahHijrah)
        else -> emptyList()
    }

    fun prompts(game: KidsGame): List<KidsPromptItem> = when (game.bank) {
        "prophets" -> prophets
        "seerah" -> seerah
        "companions" -> companions
        "meanings" -> meanings
        else -> duas
    }

    fun factsFor(game: KidsGame): List<KidsFact> = if (game.bank == "manners") manners else facts

    private fun game(
        slug: String,
        title: String,
        blurb: String,
        category: String,
        type: KidsType,
        tone: Long,
        rounds: Int,
        ink: Boolean = false,
        style: String? = null,
        pairs: Int = 4,
        bank: String? = null,
        note: String? = null,
    ) = KidsGame(slug, title, blurb, category, type, tone, ink, rounds, style, pairs, bank, note)

    private fun letter(id: String, glyph: String, name: String, dots: Int, heavy: Boolean?, joins: Boolean) =
        KidsLetter(id, glyph, name, dots, heavy, joins)

    private fun prompt(id: String, moment: String, english: String, arabic: String, rtl: Boolean, why: String) =
        KidsPromptItem(id, moment, english, arabic, rtl, why)

    private fun story(id: String, name: String, clue: String, last: Boolean): KidsPromptItem {
        val honorific = if (last) "peace and blessings be upon him" else "peace be upon him"
        val prefix = if (last) "peace and blessings be upon him. " else "peace be upon him. "
        return KidsPromptItem(id, clue, name, honorific, false, "$name — $prefix$clue")
    }

    private fun fact(prompt: String, answer: Boolean, why: String) =
        KidsFact(prompt.hashCode().toUInt().toString(16), prompt, answer, why)
}
