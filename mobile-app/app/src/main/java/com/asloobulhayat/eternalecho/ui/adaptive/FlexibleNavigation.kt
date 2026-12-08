package com.asloobulhayat.eternalecho.ui.adaptive

import androidx.compose.ui.unit.Dp
import androidx.compose.ui.unit.dp

data class FlexibleNavigation<T>(
    val visible: List<T>,
    val overflow: List<T>,
)

/**
 * Home, Surahs, and Books stay on screen first. Extra sections move into More
 * when a phone bottom bar cannot hold every destination.
 */
private val compactNavPriority = listOf(0, 10, 6, 2, 5, 3, 1, 4)

fun <T> flexibleNavigation(
    destinations: List<T>,
    indexOf: (T) -> Int,
    screenWidthDp: Dp,
    useRail: Boolean,
): FlexibleNavigation<T> {
    val maxSlots = if (screenWidthDp < 360.dp) 4 else 5
    if (useRail || destinations.size <= maxSlots) {
        return FlexibleNavigation(destinations, emptyList())
    }
    val visibleCount = (maxSlots - 1).coerceAtLeast(1)
    val ranked = destinations.sortedBy { item ->
        val rank = compactNavPriority.indexOf(indexOf(item))
        if (rank < 0) compactNavPriority.size else rank
    }
    val keep = ranked.take(visibleCount).map(indexOf).toSet()
    return FlexibleNavigation(
        visible = destinations.filter { indexOf(it) in keep },
        overflow = destinations.filter { indexOf(it) !in keep },
    )
}
