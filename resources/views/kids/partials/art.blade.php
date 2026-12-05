@switch($art)
    @case('balloons')
        <svg viewBox="0 0 120 72" class="w-28 h-16" aria-hidden="true">
            <line x1="28" y1="34" x2="28" y2="58" stroke="#94a3b8" stroke-width="1.5"/>
            <line x1="60" y1="30" x2="60" y2="58" stroke="#94a3b8" stroke-width="1.5"/>
            <line x1="92" y1="34" x2="92" y2="58" stroke="#94a3b8" stroke-width="1.5"/>
            <ellipse cx="28" cy="24" rx="12" ry="15" fill="#ef6b5a"/>
            <ellipse cx="60" cy="20" rx="12" ry="15" fill="#f2c14e"/>
            <ellipse cx="92" cy="24" rx="12" ry="15" fill="#5b8def"/>
        </svg>
        @break
    @case('holes')
        <svg viewBox="0 0 120 72" class="w-28 h-16" aria-hidden="true">
            <ellipse cx="28" cy="50" rx="16" ry="8" fill="#8a5a3a"/>
            <ellipse cx="64" cy="54" rx="16" ry="8" fill="#8a5a3a"/>
            <ellipse cx="96" cy="50" rx="14" ry="7" fill="#8a5a3a"/>
            <rect x="54" y="22" width="20" height="22" rx="8" fill="#ef6b5a"/>
        </svg>
        @break
    @case('cards')
        <svg viewBox="0 0 120 72" class="w-28 h-16" aria-hidden="true">
            <rect x="34" y="14" width="28" height="40" rx="6" fill="#7c6cf0" transform="rotate(-8 48 34)"/>
            <rect x="58" y="16" width="28" height="40" rx="6" fill="#f2f0ff"/>
            <rect x="62" y="20" width="20" height="32" rx="4" fill="#f08ab0"/>
        </svg>
        @break
    @case('train')
        <svg viewBox="0 0 120 72" class="w-28 h-16" aria-hidden="true">
            <rect x="8" y="28" width="30" height="20" rx="4" fill="#1f7a4d"/>
            <rect x="44" y="28" width="30" height="20" rx="4" fill="#f2c14e"/>
            <rect x="80" y="28" width="30" height="20" rx="4" fill="#5b8def"/>
            <circle cx="18" cy="52" r="4" fill="#334155"/>
            <circle cx="32" cy="52" r="4" fill="#334155"/>
            <circle cx="54" cy="52" r="4" fill="#334155"/>
            <circle cx="68" cy="52" r="4" fill="#334155"/>
            <circle cx="90" cy="52" r="4" fill="#334155"/>
            <circle cx="104" cy="52" r="4" fill="#334155"/>
        </svg>
        @break
    @case('missing')
        <svg viewBox="0 0 120 72" class="w-28 h-16" aria-hidden="true">
            <rect x="10" y="20" width="26" height="32" rx="6" fill="none" stroke="#1f7a4d" stroke-width="3"/>
            <rect x="46" y="20" width="26" height="32" rx="6" fill="none" stroke="#ef6b5a" stroke-width="3" stroke-dasharray="5 4"/>
            <text x="59" y="42" text-anchor="middle" font-size="16" font-weight="700" fill="#ef6b5a">?</text>
            <rect x="82" y="20" width="26" height="32" rx="6" fill="none" stroke="#1f7a4d" stroke-width="3"/>
        </svg>
        @break
    @case('odd')
        <svg viewBox="0 0 120 72" class="w-28 h-16" aria-hidden="true">
            <rect x="14" y="22" width="26" height="26" rx="6" fill="#f08ab0"/>
            <rect x="48" y="22" width="26" height="26" rx="6" fill="#f08ab0"/>
            <rect x="82" y="22" width="26" height="26" rx="6" fill="#1f7a4d"/>
        </svg>
        @break
    @case('dots')
        <svg viewBox="0 0 120 72" class="w-28 h-16" aria-hidden="true">
            <circle cx="52" cy="32" r="16" fill="none" stroke="#ef6b5a" stroke-width="4"/>
            <line x1="64" y1="44" x2="80" y2="58" stroke="#ef6b5a" stroke-width="4" stroke-linecap="round"/>
            <circle cx="86" cy="22" r="4" fill="#334155"/>
            <circle cx="98" cy="18" r="4" fill="#334155"/>
            <circle cx="108" cy="26" r="4" fill="#334155"/>
        </svg>
        @break
    @case('shapes')
        <svg viewBox="0 0 120 72" class="w-28 h-16" aria-hidden="true">
            <rect x="28" y="14" width="64" height="12" rx="3" fill="#1f7a4d"/>
            <rect x="40" y="30" width="52" height="12" rx="3" fill="#ef6b5a"/>
            <rect x="52" y="46" width="40" height="12" rx="3" fill="#f2c14e"/>
        </svg>
        @break
    @case('join')
        <svg viewBox="0 0 120 72" class="w-28 h-16" aria-hidden="true">
            <rect x="16" y="20" width="28" height="28" rx="6" fill="none" stroke="#ef6b5a" stroke-width="3"/>
            <text x="62" y="42" text-anchor="middle" font-size="20" font-weight="700" fill="#ef6b5a">+</text>
            <rect x="76" y="20" width="28" height="28" rx="6" fill="none" stroke="#ef6b5a" stroke-width="3"/>
        </svg>
        @break
    @case('harakat')
        <svg viewBox="0 0 120 72" class="w-28 h-16" aria-hidden="true">
            <path d="M36 40h48" stroke="#1f7a4d" stroke-width="6" stroke-linecap="round"/>
            <circle cx="86" cy="40" r="5" fill="#1f7a4d"/>
            <path d="M46 28c8-10 20-10 28 0" fill="none" stroke="#1f7a4d" stroke-width="4" stroke-linecap="round"/>
        </svg>
        @break
    @case('read')
        <svg viewBox="0 0 120 72" class="w-28 h-16" aria-hidden="true">
            <rect x="28" y="14" width="64" height="36" rx="12" fill="#dbeafe"/>
            <path d="M48 50 l8 10 8-10" fill="#dbeafe"/>
            <path d="M46 32h28" stroke="#ef6b5a" stroke-width="4" stroke-linecap="round"/>
        </svg>
        @break
    @case('scale')
        <svg viewBox="0 0 120 72" class="w-28 h-16" aria-hidden="true">
            <path d="M60 16 v36" stroke="#f8d48a" stroke-width="4" stroke-linecap="round"/>
            <path d="M28 28 h64" stroke="#f8d48a" stroke-width="4" stroke-linecap="round"/>
            <path d="M28 28 l-12 16 h24z" fill="#f8d48a"/>
            <circle cx="92" cy="24" r="8" fill="none" stroke="#f8d48a" stroke-width="3"/>
        </svg>
        @break
    @case('dua')
        <svg viewBox="0 0 120 72" class="w-28 h-16" aria-hidden="true">
            <path d="M60 58c-16-10-28-14-36-14 2-16 16-28 36-34 20 6 34 18 36 34-8 0-20 4-36 14z" fill="#1f7a4d"/>
        </svg>
        @break
    @case('wudu')
        <svg viewBox="0 0 120 72" class="w-28 h-16" aria-hidden="true">
            <path d="M36 16c8 10 8 16 0 26-8-10-8-16 0-26z" fill="#5b8def"/>
            <path d="M60 12c10 12 10 20 0 32-10-12-10-20 0-32z" fill="#5b8def"/>
            <path d="M84 18c8 10 8 16 0 24-8-8-8-14 0-24z" fill="#5b8def"/>
        </svg>
        @break
    @case('salah')
        <svg viewBox="0 0 120 72" class="w-28 h-16" aria-hidden="true">
            <path d="M40 58 V36 a20 20 0 0 1 40 0 V58z" fill="#7c6cf0"/>
            <rect x="52" y="34" width="16" height="10" rx="3" fill="#f8d48a"/>
        </svg>
        @break
    @case('surah')
        <svg viewBox="0 0 120 72" class="w-28 h-16" aria-hidden="true">
            <rect x="24" y="16" width="18" height="10" rx="2" fill="#f2c14e"/>
            <rect x="46" y="16" width="50" height="10" rx="2" fill="#1f7a4d"/>
            <rect x="24" y="32" width="34" height="10" rx="2" fill="#ef6b5a"/>
            <rect x="62" y="32" width="34" height="10" rx="2" fill="#5b8def"/>
            <rect x="24" y="48" width="72" height="10" rx="2" fill="#7c6cf0"/>
        </svg>
        @break
    @case('months')
        <svg viewBox="0 0 120 72" class="w-28 h-16" aria-hidden="true">
            <path d="M70 16a18 18 0 1 0 0 36 14 14 0 1 1 0-36z" fill="#f8d48a"/>
            <circle cx="86" cy="20" r="3" fill="#f8d48a"/>
        </svg>
        @break
    @case('book')
        <svg viewBox="0 0 120 72" class="w-28 h-16" aria-hidden="true">
            <path d="M60 22c-8 4-20 6-32 6v28c12 0 24-2 32-8 8 6 20 8 32 8V28c-12 0-24-2-32-6z" fill="#ef6b5a"/>
            <path d="M60 22v32" stroke="#fff7ed" stroke-width="2"/>
        </svg>
        @break
    @default
        <svg viewBox="0 0 120 72" class="w-28 h-16" aria-hidden="true">
            <rect x="16" y="36" width="22" height="14" rx="4" fill="#f08ab0"/>
            <circle cx="22" cy="52" r="4" fill="#334155"/>
            <circle cx="34" cy="52" r="4" fill="#334155"/>
            <path d="M42 42 h36" stroke="#334155" stroke-width="3" stroke-dasharray="6 5"/>
            <path d="M86 28 v22" stroke="#334155" stroke-width="3"/>
            <path d="M86 28 h12 v8 h-12z" fill="#1f7a4d"/>
        </svg>
@endswitch
