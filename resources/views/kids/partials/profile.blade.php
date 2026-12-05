<form @submit.prevent="saveProfile" class="rounded-[28px] bg-[#0C271F] border border-[#153F32] p-5 space-y-4">
    <div>
        <p class="text-xs font-black uppercase tracking-[0.2em] text-[#10B981]">Kids mode</p>
        <h2 class="text-2xl font-black text-[#E6F5EE] mt-1">Who is playing?</h2>
        <p class="text-sm text-[#A3C7B9] mt-1">Name, age, and class are used on the leaderboard and the picture at the end.</p>
    </div>
    <label class="block">
        <span class="text-xs font-black uppercase tracking-widest text-[#A3C7B9]">Child's name</span>
        <input x-model="name" required maxlength="40" autocomplete="nickname"
            class="mt-1 w-full rounded-2xl bg-[#051B14] border border-[#245D4B] px-4 py-3 text-[#E6F5EE] font-bold outline-none focus:border-[#10B981]">
    </label>
    <div class="grid grid-cols-2 gap-3">
        <label class="block">
            <span class="text-xs font-black uppercase tracking-widest text-[#A3C7B9]">Age</span>
            <select x-model.number="age" class="mt-1 w-full rounded-2xl bg-[#051B14] border border-[#245D4B] px-4 py-3 text-[#E6F5EE] font-bold outline-none">
                @for($year = 4; $year <= 16; $year++)
                    <option value="{{ $year }}">{{ $year }}</option>
                @endfor
            </select>
        </label>
        <label class="block">
            <span class="text-xs font-black uppercase tracking-widest text-[#A3C7B9]">Class</span>
            <input x-model="className" required maxlength="24" placeholder="3"
                class="mt-1 w-full rounded-2xl bg-[#051B14] border border-[#245D4B] px-4 py-3 text-[#E6F5EE] font-bold outline-none focus:border-[#10B981]">
        </label>
    </div>
    <p x-show="error" x-text="error" class="text-sm font-bold text-[#FBBF24]"></p>
    <button type="submit" :disabled="saving" class="px-5 py-3 rounded-2xl bg-[#10B981] text-[#022C22] font-black disabled:opacity-60">
        <span x-text="saving ? 'Saving…' : (player ? 'Save' : 'Start playing')"></span>
    </button>
</form>
