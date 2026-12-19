package com.asloobulhayat.eternalecho.ui.adaptive

import androidx.compose.foundation.clickable
import androidx.compose.foundation.layout.*
import androidx.compose.foundation.rememberScrollState
import androidx.compose.foundation.verticalScroll
import androidx.compose.material.icons.Icons
import androidx.compose.material.icons.automirrored.filled.MenuBook
import androidx.compose.material.icons.filled.Home
import androidx.compose.material.icons.filled.Info
import androidx.compose.material.icons.filled.LibraryBooks
import androidx.compose.material.icons.filled.MoreHoriz
import androidx.compose.material.icons.filled.Search
import androidx.compose.material.icons.filled.Star
import androidx.compose.material.icons.outlined.Person
import androidx.compose.material3.*
import androidx.compose.runtime.Composable
import androidx.compose.runtime.getValue
import androidx.compose.runtime.mutableStateOf
import androidx.compose.runtime.remember
import androidx.compose.runtime.setValue
import androidx.compose.ui.Modifier
import androidx.compose.ui.text.style.TextOverflow
import androidx.compose.ui.unit.dp
import androidx.compose.ui.unit.sp
import com.asloobulhayat.eternalecho.config.AppConfig

data class NavigationDestination(
    val index: Int,
    val title: String,
    val icon: androidx.compose.ui.graphics.vector.ImageVector
)

val defaultNavigationDestinations: List<NavigationDestination>
    get() = buildList {
        add(NavigationDestination(0, "Home", Icons.Default.Home))
        add(NavigationDestination(10, "Surahs", Icons.AutoMirrored.Filled.MenuBook))
        add(NavigationDestination(6, "Books", Icons.Default.LibraryBooks))
        if (AppConfig.IS_LENS_FEATURE_ENABLED) {
            add(NavigationDestination(5, "Lens", Icons.Default.Search))
        }
        add(NavigationDestination(2, "Seerah", Icons.Outlined.Person))
        add(NavigationDestination(3, "History", Icons.Default.Info))
        add(NavigationDestination(1, "Rank", Icons.Default.Star))
    }

@OptIn(ExperimentalMaterial3Api::class)
@Composable
fun AdaptiveNavigationScaffold(
    adaptiveInfo: WindowAdaptiveInfo,
    selectedTab: Int,
    onTabSelected: (Int) -> Unit,
    topBar: @Composable () -> Unit,
    modifier: Modifier = Modifier,
    destinations: List<NavigationDestination> = defaultNavigationDestinations,
    content: @Composable (PaddingValues) -> Unit
) {
    val layout = flexibleNavigation(
        destinations = destinations,
        indexOf = { it.index },
        screenWidthDp = adaptiveInfo.screenWidthDp,
        useRail = adaptiveInfo.shouldUseNavigationRail,
    )
    var moreOpen by remember { mutableStateOf(false) }

    if (adaptiveInfo.shouldUseNavigationRail) {
        Row(
            modifier = modifier
                .fillMaxSize()
                .statusBarsPadding()
                .navigationBarsPadding()
                .displayCutoutPadding()
        ) {
            NavigationRail(
                containerColor = MaterialTheme.colorScheme.surface,
                contentColor = MaterialTheme.colorScheme.onSurface,
                modifier = Modifier.fillMaxHeight()
            ) {
                Column(
                    modifier = Modifier
                        .weight(1f)
                        .verticalScroll(rememberScrollState())
                ) {
                    Spacer(modifier = Modifier.height(8.dp))
                    for (dest in layout.visible) {
                        NavigationRailItem(
                            selected = selectedTab == dest.index,
                            onClick = { onTabSelected(dest.index) },
                            icon = { Icon(dest.icon, contentDescription = dest.title) },
                            colors = NavigationRailItemDefaults.colors(
                                selectedIconColor = MaterialTheme.colorScheme.primary,
                                selectedTextColor = MaterialTheme.colorScheme.primary,
                                indicatorColor = MaterialTheme.colorScheme.primary.copy(alpha = 0.22f),
                                unselectedIconColor = MaterialTheme.colorScheme.onSurfaceVariant,
                                unselectedTextColor = MaterialTheme.colorScheme.onSurfaceVariant
                            ),
                            label = {
                                Text(
                                    dest.title,
                                    maxLines = 1,
                                    overflow = TextOverflow.Ellipsis
                                )
                            }
                        )
                    }
                }
            }

            Column(
                modifier = Modifier
                    .weight(1f)
                    .fillMaxHeight()
            ) {
                topBar()
                Box(modifier = Modifier.weight(1f).fillMaxWidth()) {
                    content(PaddingValues(0.dp))
                }
            }
        }
    } else {
        Scaffold(
            topBar = topBar,
            bottomBar = {
                NavigationBar(
                    containerColor = MaterialTheme.colorScheme.surface,
                    tonalElevation = 0.dp
                ) {
                    for (dest in layout.visible) {
                        NavigationBarItem(
                            selected = selectedTab == dest.index,
                            onClick = { onTabSelected(dest.index) },
                            icon = { Icon(dest.icon, contentDescription = dest.title) },
                            label = {
                                Text(
                                    dest.title,
                                    maxLines = 1,
                                    overflow = TextOverflow.Ellipsis,
                                    fontSize = 11.sp
                                )
                            },
                            colors = NavigationBarItemDefaults.colors(
                                selectedIconColor = MaterialTheme.colorScheme.primary,
                                selectedTextColor = MaterialTheme.colorScheme.primary,
                                indicatorColor = MaterialTheme.colorScheme.primary.copy(alpha = 0.22f),
                                unselectedIconColor = MaterialTheme.colorScheme.onSurfaceVariant,
                                unselectedTextColor = MaterialTheme.colorScheme.onSurfaceVariant
                            )
                        )
                    }
                    if (layout.overflow.isNotEmpty()) {
                        NavigationBarItem(
                            selected = layout.overflow.any { it.index == selectedTab },
                            onClick = { moreOpen = true },
                            icon = { Icon(Icons.Default.MoreHoriz, contentDescription = "More") },
                            label = {
                                Text("More", maxLines = 1, fontSize = 11.sp)
                            },
                            colors = NavigationBarItemDefaults.colors(
                                selectedIconColor = MaterialTheme.colorScheme.primary,
                                selectedTextColor = MaterialTheme.colorScheme.primary,
                                indicatorColor = MaterialTheme.colorScheme.primary.copy(alpha = 0.22f),
                                unselectedIconColor = MaterialTheme.colorScheme.onSurfaceVariant,
                                unselectedTextColor = MaterialTheme.colorScheme.onSurfaceVariant
                            )
                        )
                    }
                }
            },
            modifier = modifier.fillMaxSize()
        ) { paddingValues ->
            content(paddingValues)
        }

        if (moreOpen) {
            ModalBottomSheet(onDismissRequest = { moreOpen = false }) {
                Text(
                    "More",
                    style = MaterialTheme.typography.titleMedium,
                    modifier = Modifier.padding(horizontal = 24.dp, vertical = 8.dp)
                )
                for (dest in layout.overflow) {
                    ListItem(
                        headlineContent = { Text(dest.title) },
                        leadingContent = { Icon(dest.icon, contentDescription = null) },
                        modifier = Modifier.clickable {
                            moreOpen = false
                            onTabSelected(dest.index)
                        },
                        colors = if (selectedTab == dest.index) {
                            ListItemDefaults.colors(
                                containerColor = MaterialTheme.colorScheme.secondaryContainer
                            )
                        } else {
                            ListItemDefaults.colors()
                        }
                    )
                }
                Spacer(modifier = Modifier.height(24.dp))
            }
        }
    }
}
