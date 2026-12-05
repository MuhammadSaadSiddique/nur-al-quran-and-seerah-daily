package com.asloobulhayat.eternalecho.ui.kids

import kotlin.random.Random

enum class KidsPhase { PLAY, DONE }

data class KidsFeedback(val ok: Boolean, val text: String)

data class KidsChoice(
    val id: String,
    val label: String,
    val hint: String = "",
    val hintRtl: Boolean = false,
    val big: Boolean = false,
    val correct: Boolean = false,
)

data class KidsBalloon(
    val key: String,
    val letterId: String,
    val glyph: String,
    val name: String,
    val color: Long,
    val popped: Boolean = false,
    val left: Float = 0f,
)

sealed interface KidsBoard {
    data object Empty : KidsBoard
    data class Balloons(val target: KidsLetter, val balloons: List<KidsBalloon>, val got: Int, val need: Int) : KidsBoard
    data class Popup(val target: KidsLetter, val holes: List<KidsLetter>, val picked: Int?) : KidsBoard
    data class Memory(val cards: List<KidsCard>, val opened: List<String>, val found: Int, val pairs: Int, val busy: Boolean, val doneLine: String = "You matched every letter with its name.") : KidsBoard
    data class Order(val items: List<KidsStep>, val choices: List<KidsStep>, val placed: List<KidsStep>, val step: Int, val errors: Int, val shakeId: String?) : KidsBoard
    data class Prompt(
        val prompt: String?,
        val hero: String?,
        val heroNote: String?,
        val row: List<String?>?,
        val parts: List<String>?,
        val shown: Int,
        val hold: Boolean,
        val choices: List<KidsChoice>,
        val picked: String?,
        val praise: String,
        val why: String,
    ) : KidsBoard
    data class Race(val prompt: String, val answer: Boolean, val why: String, val picked: Boolean?) : KidsBoard
}

data class KidsCard(
    val uid: String,
    val pair: String,
    val label: String,
    val big: Boolean,
    val up: Boolean = false,
    val matched: Boolean = false,
)

data class KidsPlay(
    val round: Int = 1,
    val score: Int = 0,
    val moves: Int = 0,
    val phase: KidsPhase = KidsPhase.PLAY,
    val feedback: KidsFeedback? = null,
    val note: String = "",
    val board: KidsBoard = KidsBoard.Empty,
    val lastId: String? = null,
    val queue: List<String> = emptyList(),
    val token: Int = 0,
    val penaltyMs: Long = 0,
)

sealed interface KidsAction {
    data class Tap(val id: String) : KidsAction
    data object BalloonEscape : KidsAction
    data object PopupHide : KidsAction
    data object MemoryClose : KidsAction
    data object JoinReveal : KidsAction
    data object Next : KidsAction
    data object Restart : KidsAction
}

fun kidsFormatTime(timeMs: Long): String {
    val tenths = timeMs / 100
    val seconds = tenths / 10
    val fraction = tenths % 10
    if (seconds < 60) return "$seconds.${fraction}s"
    val minutes = seconds / 60
    val remain = (seconds % 60).toInt()
    return "$minutes:" + remain.toString().padStart(2, '0')
}

class KidsClock(private val nowMs: () -> Long) {
    private var bank = 0L
    private var segment: Long? = null

    fun now(): Long = bank + (segment?.let { nowMs() - it } ?: 0L)

    fun freeze() {
        val started = segment ?: return
        bank += nowMs() - started
        segment = null
    }

    fun resume() {
        if (segment == null) segment = nowMs()
    }

    fun reset() {
        bank = 0L
        segment = nowMs()
    }
}

private val balloonColors = listOf(0xFFEF6B5A, 0xFFF2C14E, 0xFF5B8DEF, 0xFF1F7A4D, 0xFFF08AB0, 0xFF7C6CF0)

fun startKids(game: KidsGame, random: Random = Random.Default): KidsPlay =
    deal(KidsPlay(), game, random)

fun reduceKids(play: KidsPlay, game: KidsGame, action: KidsAction, random: Random = Random.Default): KidsPlay {
    if (action is KidsAction.Restart) return startKids(game, random)
    if (play.phase != KidsPhase.PLAY && action !is KidsAction.Restart) return play
    return when (action) {
        is KidsAction.Tap -> tap(play, action.id)
        KidsAction.BalloonEscape -> {
            val board = play.board as? KidsBoard.Balloons ?: return play
            if (play.feedback != null || board.got >= board.need) play
            else finish(penalize(play), false, "A ${board.target.name} floated away. Pop every ${board.target.glyph}.")
        }
        KidsAction.PopupHide -> {
            val board = play.board as? KidsBoard.Popup ?: return play
            if (play.feedback != null) play
            else finish(penalize(play), false, "${board.target.name} hid. Watch for ${board.target.glyph}.")
        }
        KidsAction.MemoryClose -> closeMemory(play)
        KidsAction.JoinReveal -> revealJoin(play)
        KidsAction.Next -> advance(play, game, random)
        KidsAction.Restart -> play
    }
}

fun kidsStars(game: KidsGame, play: KidsPlay): Int {
    if (play.phase != KidsPhase.DONE) return 0
    return 3
}

fun kidsSummary(game: KidsGame, play: KidsPlay): String {
    if (game.type == KidsType.MEMORY) return "${game.pairs} pairs in ${play.moves} turns"
    return "${play.score} of ${game.rounds} clear"
}

fun kidsCarFraction(game: KidsGame, play: KidsPlay): Float {
    if (game.rounds == 0) return 0f
    return (play.score.toFloat() / game.rounds * 0.88f).coerceIn(0f, 0.88f)
}

private fun deal(play: KidsPlay, game: KidsGame, random: Random): KidsPlay = when (game.type) {
    KidsType.BALLOON -> dealBalloon(play, random)
    KidsType.POPUP -> dealPopup(play, random)
    KidsType.MEMORY -> dealMemory(play, game, random)
    KidsType.SEQUENCE -> dealSequence(play, game, random)
    KidsType.MISSING -> dealMissing(play, random)
    KidsType.ODD -> dealOdd(play, game, random)
    KidsType.DOTS -> dealDots(play, random)
    KidsType.SHAPES -> dealShapes(play, random)
    KidsType.JOIN -> dealJoin(play, random)
    KidsType.HARAKAT -> dealHarakat(play, game, random)
    KidsType.READ -> dealRead(play, random)
    KidsType.WEIGHT -> dealWeight(play, game, random)
    KidsType.CHOICE -> dealChoice(play, game, random)
    KidsType.RACE -> dealRace(play, game, random)
}.copy(feedback = null, note = "")

private fun tap(play: KidsPlay, id: String): KidsPlay {
    if (play.feedback != null) return play
    return when (val board = play.board) {
        is KidsBoard.Balloons -> tapBalloon(play, board, id)
        is KidsBoard.Popup -> id.toIntOrNull()?.let { tapPopup(play, board, it) } ?: play
        is KidsBoard.Memory -> tapMemory(play, board, id)
        is KidsBoard.Order -> tapOrder(play, board, id)
        is KidsBoard.Prompt -> tapPrompt(play, board, id)
        is KidsBoard.Race -> tapRace(play, board, id)
        KidsBoard.Empty -> play
    }
}

private fun dealBalloon(play: KidsPlay, random: Random): KidsPlay {
    val target = pick(KidsCatalog.letters, random, play.lastId) { it.id }
    val others = KidsCatalog.letters.filter { it.id != target.id }
    val balloons = buildList {
        repeat(3) { add(makeBalloon(target, it, random)) }
        repeat(4) { add(makeBalloon(pick(others, random) { it.id }, it + 3, random)) }
    }.shuffled(random).mapIndexed { index, balloon -> balloon.copy(left = 4f + index * 12f) }
    return play.copy(
        lastId = target.id,
        token = play.token + 1,
        board = KidsBoard.Balloons(target, balloons, 0, 3),
    )
}

private fun makeBalloon(letter: KidsLetter, index: Int, random: Random) = KidsBalloon(
    key = "${letter.id}-$index-${random.nextInt(1_000_000)}",
    letterId = letter.id,
    glyph = letter.glyph,
    name = letter.name,
    color = balloonColors[index % balloonColors.size],
)

private fun tapBalloon(play: KidsPlay, board: KidsBoard.Balloons, key: String): KidsPlay {
    val balloon = board.balloons.find { it.key == key } ?: return play
    if (balloon.popped) return play
    val updated = board.balloons.map { if (it.key == key) it.copy(popped = true) else it }
    return if (balloon.letterId == board.target.id) {
        val got = board.got + 1
        val next = play.copy(note = "", board = board.copy(balloons = updated, got = got))
        if (got >= board.need) finish(next, true, "You popped every ${board.target.name}.") else next
    } else {
        penalize(play).copy(board = board.copy(balloons = updated), note = "That one is ${balloon.name}.")
    }
}

private fun dealPopup(play: KidsPlay, random: Random): KidsPlay {
    val target = pick(KidsCatalog.letters, random, play.lastId) { it.id }
    val decoys = KidsCatalog.letters.filter { it.id != target.id }.shuffled(random).take(2)
    return play.copy(
        lastId = target.id,
        token = play.token + 1,
        board = KidsBoard.Popup(target, (decoys + target).shuffled(random), null),
    )
}

private fun tapPopup(play: KidsPlay, board: KidsBoard.Popup, index: Int): KidsPlay {
    val letter = board.holes.getOrNull(index) ?: return play
    val next = play.copy(board = board.copy(picked = index))
    return if (letter.id == board.target.id) {
        finish(next, true, "That is ${letter.name}.")
    } else {
        finish(penalize(next), false, "That is ${letter.name}. We wanted ${board.target.name}.")
    }
}

private fun dealMemory(play: KidsPlay, game: KidsGame, random: Random): KidsPlay {
    val numbers = game.bank == "numbers"
    val chosen = if (numbers) {
        KidsCatalog.numbers.shuffled(random).take(game.pairs).map { KidsLetter(it.id, it.glyph, it.name, 0, false, false) }
    } else {
        KidsCatalog.letters.shuffled(random).take(game.pairs)
    }
    val cards = chosen.flatMap { letter ->
        listOf(
            KidsCard("${letter.id}-glyph", letter.id, letter.glyph, true),
            KidsCard("${letter.id}-name", letter.id, letter.name, false),
        )
    }.shuffled(random)
    val doneLine = if (numbers) "You matched every number with its name." else "You matched every letter with its name."
    return play.copy(
        token = play.token + 1,
        moves = 0,
        board = KidsBoard.Memory(cards, emptyList(), 0, chosen.size, false, doneLine),
    )
}

private fun tapMemory(play: KidsPlay, board: KidsBoard.Memory, uid: String): KidsPlay {
    val card = board.cards.find { it.uid == uid } ?: return play
    if (board.busy || card.up || card.matched) return play
    val opened = board.opened + uid
    val cards = board.cards.map { if (it.uid == uid) it.copy(up = true) else it }
    val moved = play.copy(moves = play.moves + 1, board = board.copy(cards = cards, opened = opened))
    if (opened.size < 2) return moved
    val first = cards.first { it.uid == opened[0] }
    val second = cards.first { it.uid == opened[1] }
    return if (first.pair == second.pair) {
        val matched = cards.map { if (it.uid == first.uid || it.uid == second.uid) it.copy(matched = true) else it }
        val found = board.found + 1
        val updated = moved.copy(board = board.copy(cards = matched, opened = emptyList(), found = found, busy = false))
        if (found >= board.pairs) {
            finish(updated.copy(score = board.pairs - 1), true, board.doneLine)
        } else {
            updated
        }
    } else {
        penalize(moved).copy(board = (moved.board as KidsBoard.Memory).copy(busy = true))
    }
}

private fun closeMemory(play: KidsPlay): KidsPlay {
    val board = play.board as? KidsBoard.Memory ?: return play
    if (!board.busy) return play
    val cards = board.cards.map { card ->
        if (card.uid in board.opened && !card.matched) card.copy(up = false) else card
    }
    return play.copy(board = board.copy(cards = cards, opened = emptyList(), busy = false))
}

private fun dealSequence(play: KidsPlay, game: KidsGame, random: Random): KidsPlay {
    val sequence = if (game.style == "train") {
        val start = (play.round - 1) * 7
        KidsCatalog.letters.slice(start until start + 7).map { KidsStep(it.id, it.name, glyph = it.glyph) }
    } else {
        KidsCatalog.sequences(game)[play.round - 1]
    }
    return play.copy(
        token = play.token + 1,
        board = KidsBoard.Order(sequence, sequence.shuffled(random), emptyList(), 0, 0, null),
    )
}

private fun tapOrder(play: KidsPlay, board: KidsBoard.Order, id: String): KidsPlay {
    if (board.placed.any { it.id == id }) return play
    val expect = board.items[board.step]
    if (id != expect.id) {
        return penalize(play).copy(
            note = "Not yet. ${expect.name} comes next.",
            board = board.copy(errors = board.errors + 1, shakeId = id),
        )
    }
    val placed = board.placed + expect
    val step = board.step + 1
    return if (step >= board.items.size) {
        val clean = board.errors == 0
        val names = board.items.joinToString(", ") { it.name }
        finish(
            play.copy(board = board.copy(placed = placed, step = step, shakeId = null), note = ""),
            clean,
            if (clean) "In order: $names." else "You found the order. One tap was early, so this round is not clear.",
        )
    } else {
        play.copy(note = "", board = board.copy(placed = placed, step = step, shakeId = null))
    }
}

private fun dealMissing(play: KidsPlay, random: Random): KidsPlay {
    val letters = KidsCatalog.letters
    val start = random.nextInt(letters.size - 3)
    val window = letters.slice(start until start + 4)
    val hideAt = random.nextInt(window.size)
    val hidden = window[hideAt]
    val decoys = letters.filter { letter -> window.none { it.id == letter.id } }.shuffled(random).take(2)
    return promptPlay(
        play,
        KidsBoard.Prompt(
            prompt = null,
            hero = null,
            heroNote = null,
            row = window.mapIndexed { index, letter -> if (index == hideAt) null else letter.glyph },
            parts = null,
            shown = 0,
            hold = false,
            choices = asChoices(listOf(hidden) + decoys, hidden.id, big = true).shuffled(random),
            picked = null,
            praise = "${hidden.name} belongs in that space.",
            why = "The missing letter is ${hidden.name} (${hidden.glyph}).",
        ),
    )
}

private fun dealOdd(play: KidsPlay, game: KidsGame, random: Random): KidsPlay {
    if (game.bank == "families") return dealFamily(play, random)
    val same = pick(KidsCatalog.letters, random) { it.id }
    val other = pick(KidsCatalog.letters.filter { it.id != same.id }, random) { it.id }
    val cells = listOf(same, same, same, other).mapIndexed { index, letter ->
        KidsChoice("cell-$index", letter.glyph, big = true, correct = index == 3)
    }.shuffled(random)
    return promptPlay(
        play,
        KidsBoard.Prompt(
            prompt = null,
            hero = null,
            heroNote = null,
            row = null,
            parts = null,
            shown = 0,
            hold = false,
            choices = cells,
            picked = null,
            praise = "${other.name} is the different letter.",
            why = "Three are ${same.name}. ${other.name} is the odd one.",
        ),
    )
}

private fun dealFamily(play: KidsPlay, random: Random): KidsPlay {
    val family = KidsCatalog.families.random(random)
    val members = family.ids.map { id -> KidsCatalog.letters.first { it.id == id } }
    val outsider = pick(KidsCatalog.letters.filter { it.id !in family.ids }, random) { it.id }
    val cells = (members + outsider).mapIndexed { index, letter ->
        KidsChoice("cell-$index", letter.glyph, hint = letter.name, big = true, correct = letter.id == outsider.id)
    }.shuffled(random)
    val names = nameList(members.map { it.name })
    return promptPlay(
        play,
        KidsBoard.Prompt(
            prompt = "Which letter does not belong?",
            hero = null,
            heroNote = null,
            row = null,
            parts = null,
            shown = 0,
            hold = false,
            choices = cells,
            picked = null,
            praise = "${outsider.name} does not belong. $names belong together.",
            why = "$names look alike. ${outsider.name} is from another family.",
        ),
    )
}

private fun nameList(names: List<String>): String = when (names.size) {
    0 -> ""
    1 -> names[0]
    2 -> "${names[0]} and ${names[1]}"
    else -> names.dropLast(1).joinToString(", ") + ", and " + names.last()
}

private fun dealDots(play: KidsPlay, random: Random): KidsPlay {
    val ask = listOf(0, 1, 2, 3).random(random)
    val pool = KidsCatalog.letters.filter { it.dots == ask }
    val answer = pick(pool, random, play.lastId) { it.id }
    val decoys = KidsCatalog.letters.filter { it.dots != ask }.shuffled(random).take(2)
    val dotWord = if (ask == 1) "1 dot" else "$ask dots"
    return promptPlay(
        play.copy(lastId = answer.id),
        KidsBoard.Prompt(
            prompt = "Find the letter with $dotWord.",
            hero = null,
            heroNote = null,
            row = null,
            parts = null,
            shown = 0,
            hold = false,
            choices = asChoices(listOf(answer) + decoys, answer.id, big = true).shuffled(random),
            picked = null,
            praise = "${answer.name} has $dotWord.",
            why = "Look at the dots. ${answer.name} (${answer.glyph}) has $dotWord.",
        ),
    )
}

private fun dealShapes(play: KidsPlay, random: Random): KidsPlay {
    val pool = KidsCatalog.letters.filter { it.joins }
    val answer = pick(pool, random, play.lastId) { it.id }
    val decoys = pool.filter { it.id != answer.id }.shuffled(random).take(2)
    val choices = asChoices(listOf(answer) + decoys, answer.id, big = false).map { it.copy(hint = "") }.shuffled(random)
    return promptPlay(
        play.copy(lastId = answer.id),
        KidsBoard.Prompt(
            prompt = "Which letter is this at the start of a word?",
            hero = answer.glyph + "\u0640",
            heroNote = null,
            row = null,
            parts = null,
            shown = 0,
            hold = false,
            choices = choices,
            picked = null,
            praise = "This is ${answer.name} when it joins.",
            why = "${answer.name} (${answer.glyph}) changes shape when a letter follows it.",
        ),
    )
}

private fun dealJoin(play: KidsPlay, random: Random): KidsPlay {
    val row = KidsCatalog.joins.random(random)
    val choices = (
        listOf(KidsChoice("joined", row.joined, big = true, correct = true)) +
            row.decoys.mapIndexed { index, word -> KidsChoice("decoy-$index", word, big = true, correct = false) }
        ).shuffled(random)
    return promptPlay(
        play,
        KidsBoard.Prompt(
            prompt = null,
            hero = null,
            heroNote = null,
            row = null,
            parts = row.parts,
            shown = 1,
            hold = true,
            choices = choices,
            picked = null,
            praise = "${row.parts.joinToString(" then ")} is written ${row.joined}.",
            why = "Together, those letters are written ${row.joined}.",
        ),
    )
}

private fun revealJoin(play: KidsPlay): KidsPlay {
    val board = play.board as? KidsBoard.Prompt ?: return play
    val parts = board.parts ?: return play
    if (!board.hold || play.feedback != null) return play
    return if (board.shown >= parts.size) {
        play.copy(board = board.copy(hold = false))
    } else {
        play.copy(board = board.copy(shown = board.shown + 1))
    }
}

private fun dealHarakat(play: KidsPlay, game: KidsGame, random: Random): KidsPlay {
    if (game.bank == "tanween") return dealTanween(play, random)
    val bases = KidsCatalog.letters.filter { it.id in setOf("ba", "ta", "meem", "lam", "noon", "seen") }
    val base = pick(bases, random) { it.id }
    val mark = pick(KidsCatalog.marks, random, play.lastId) { it.id }
    var options = KidsCatalog.marks.shuffled(random).take(4)
    if (options.none { it.id == mark.id }) options = listOf(mark) + options.drop(1)
    return promptPlay(
        play.copy(lastId = mark.id),
        KidsBoard.Prompt(
            prompt = "What is this mark called?",
            hero = base.glyph + mark.mark,
            heroNote = null,
            row = null,
            parts = null,
            shown = 0,
            hold = false,
            choices = options.shuffled(random).map { KidsChoice(it.id, it.name, correct = it.id == mark.id) },
            picked = null,
            praise = "That mark is ${mark.name}. It sits ${mark.place}.",
            why = "The mark ${mark.place} is called ${mark.name}.",
        ),
    )
}

private fun dealTanween(play: KidsPlay, random: Random): KidsPlay {
    val bases = KidsCatalog.letters.filter { it.id in setOf("ba", "ta", "meem", "lam", "noon", "seen") }
    val base = pick(bases, random) { it.id }
    val mark = pick(KidsCatalog.tanween, random, play.lastId) { it.id }
    return promptPlay(
        play.copy(lastId = mark.id),
        KidsBoard.Prompt(
            prompt = "An, in, or un?",
            hero = base.glyph + mark.mark,
            heroNote = null,
            row = null,
            parts = null,
            shown = 0,
            hold = false,
            choices = KidsCatalog.tanween.shuffled(random).map { KidsChoice(it.id, it.name, correct = it.id == mark.id) },
            picked = null,
            praise = mark.place,
            why = mark.place,
        ),
    )
}

private fun dealRead(play: KidsPlay, random: Random): KidsPlay {
    val vowels = listOf(
        Triple("a", "a", "zabar"),
        Triple("i", "i", "zer"),
        Triple("u", "u", "pesh"),
    )
    val base = pick(KidsCatalog.sounds, random, play.lastId) { it.glyph }
    val vowel = vowels.random(random)
    val marks = KidsCatalog.marks.associateBy { it.id }
    val spoken = base.sound + vowel.second
    val mark = marks.getValue(vowel.third)
    return promptPlay(
        play.copy(lastId = base.glyph),
        KidsBoard.Prompt(
            prompt = "Which one says $spoken?",
            hero = null,
            heroNote = null,
            row = null,
            parts = null,
            shown = 0,
            hold = false,
            choices = vowels.shuffled(random).map { item ->
                val itemMark = marks.getValue(item.third)
                KidsChoice(item.first, base.glyph + itemMark.mark, big = true, correct = item.first == vowel.first)
            },
            picked = null,
            praise = "$spoken is ${base.name} with ${mark.name}.",
            why = "$spoken needs ${mark.name}, the mark ${mark.place}.",
        ),
    )
}

private fun dealWeight(play: KidsPlay, game: KidsGame, random: Random): KidsPlay = when (game.bank) {
    "madd" -> dealMadd(play, random)
    "qalqalah" -> dealBounce(play, random)
    else -> dealHeavy(play, random)
}

private fun dealMadd(play: KidsPlay, random: Random): KidsPlay {
    val row = pick(KidsCatalog.madd, random, play.lastId) { it.id }
    val choices = listOf(
        KidsChoice("short", "Short", correct = !row.long),
        KidsChoice("long", "Long", correct = row.long),
    ).shuffled(random)
    return promptPlay(
        play.copy(lastId = row.id),
        KidsBoard.Prompt(
            prompt = "Short, or long?",
            hero = row.glyph,
            heroNote = row.name,
            row = null,
            parts = null,
            shown = 0,
            hold = false,
            choices = choices,
            picked = null,
            praise = row.why,
            why = row.why,
        ),
    )
}

private fun dealBounce(play: KidsPlay, random: Random): KidsPlay {
    val row = pick(KidsCatalog.qalqalah, random, play.lastId) { it.id }
    val choices = listOf(
        KidsChoice("bounce", "It bounces", correct = row.bounce),
        KidsChoice("quiet", "It stays quiet", correct = !row.bounce),
    ).shuffled(random)
    return promptPlay(
        play.copy(lastId = row.id),
        KidsBoard.Prompt(
            prompt = "Does this letter bounce?",
            hero = row.glyph,
            heroNote = row.name,
            row = null,
            parts = null,
            shown = 0,
            hold = false,
            choices = choices,
            picked = null,
            praise = row.why,
            why = row.why,
        ),
    )
}

private fun dealHeavy(play: KidsPlay, random: Random): KidsPlay {
    val pool = KidsCatalog.letters.filter { it.heavy != null }
    val letter = pick(pool, random, play.lastId) { it.id }
    val kind = if (letter.heavy == true) "full mouth" else "thin sound"
    val choices = listOf(
        KidsChoice("heavy", "Full mouth", correct = letter.heavy == true),
        KidsChoice("light", "Thin sound", correct = letter.heavy == false),
    ).shuffled(random)
    return promptPlay(
        play.copy(lastId = letter.id),
        KidsBoard.Prompt(
            prompt = "Full mouth, or a thin sound?",
            hero = letter.glyph,
            heroNote = letter.name,
            row = null,
            parts = null,
            shown = 0,
            hold = false,
            choices = choices,
            picked = null,
            praise = "${letter.name} is read with a $kind.",
            why = "${letter.name} (${letter.glyph}) is read with a $kind. The full-mouth letters are Kha, Sad, Dad, Taw, Zaw, Ghain, and Qaf.",
        ),
    )
}

private fun dealChoice(play: KidsPlay, game: KidsGame, random: Random): KidsPlay {
    val items = KidsCatalog.prompts(game)
    val queue = if (play.queue.size >= game.rounds) play.queue else items.map { it.id }.shuffled(random).take(game.rounds)
    val item = items.first { it.id == queue[play.round - 1] }
    val decoys = items.filter { it.id != item.id }.shuffled(random).take(2)
    val choices = (listOf(item) + decoys).shuffled(random).map { choice ->
        KidsChoice(choice.id, choice.label, choice.hint, choice.hintRtl, correct = choice.id == item.id)
    }
    return promptPlay(
        play.copy(queue = queue),
        KidsBoard.Prompt(item.prompt, null, null, null, null, 0, false, choices, null, item.why, item.why),
    )
}

private fun dealRace(play: KidsPlay, game: KidsGame, random: Random): KidsPlay {
    val facts = KidsCatalog.factsFor(game)
    val queue = if (play.queue.size >= game.rounds) play.queue else facts.map { it.id }.shuffled(random).take(game.rounds)
    val item = facts.first { it.id == queue[play.round - 1] }
    return play.copy(
        queue = queue,
        token = play.token + 1,
        board = KidsBoard.Race(item.prompt, item.answer, item.why, null),
    )
}

private fun tapPrompt(play: KidsPlay, board: KidsBoard.Prompt, id: String): KidsPlay {
    if (board.hold) return play
    val choice = board.choices.find { it.id == id } ?: return play
    val next = play.copy(board = board.copy(picked = id))
    val answered = if (choice.correct) next else penalize(next)
    return finish(answered, choice.correct, if (choice.correct) board.praise else board.why)
}

private fun tapRace(play: KidsPlay, board: KidsBoard.Race, id: String): KidsPlay {
    val value = when (id) {
        "true" -> true
        "false" -> false
        else -> return play
    }
    val next = play.copy(board = board.copy(picked = value))
    val correct = value == board.answer
    return finish(if (correct) next else penalize(next), correct, board.why)
}

private fun promptPlay(play: KidsPlay, board: KidsBoard.Prompt) =
    play.copy(token = play.token + 1, board = board)

private fun asChoices(letters: List<KidsLetter>, answerId: String, big: Boolean) = letters.map { letter ->
    KidsChoice(
        id = letter.id,
        label = if (big) letter.glyph else letter.name,
        hint = if (big) letter.name else letter.glyph,
        big = big,
        correct = letter.id == answerId,
    )
}

private fun advance(play: KidsPlay, game: KidsGame, random: Random): KidsPlay {
    if (play.feedback == null) return play
    return if (play.round >= game.rounds) {
        play.copy(phase = KidsPhase.DONE, feedback = null, note = "")
    } else {
        deal(play.copy(round = play.round + 1, feedback = null, note = ""), game, random)
    }
}

private fun penalize(play: KidsPlay) = play.copy(penaltyMs = play.penaltyMs + 5_000)

private fun finish(play: KidsPlay, ok: Boolean, text: String): KidsPlay {
    if (play.feedback != null) return play
    return play.copy(
        score = play.score + if (ok) 1 else 0,
        feedback = KidsFeedback(ok, text),
        note = "",
    )
}

private fun <T> pick(list: List<T>, random: Random, avoid: String? = null, id: (T) -> String): T {
    val pool = if (avoid != null && list.size > 1) {
        val filtered = list.filter { id(it) != avoid }
        if (filtered.isNotEmpty()) filtered else list
    } else {
        list
    }
    return pool[random.nextInt(pool.size)]
}
