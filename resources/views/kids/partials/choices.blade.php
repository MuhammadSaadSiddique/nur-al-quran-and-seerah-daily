<div class="grid gap-2" :class="(game.type === 'weight' || game.type === 'odd' || game.type === 'harakat') ? 'grid-cols-2' : 'grid-cols-1'">
    <template x-for="choice in view.choices" :key="choice.id">
        <button type="button" @click="choose(choice)" :disabled="!!(roundLocked || view.hold)"
            class="w-full px-4 py-4 rounded-2xl border-2 text-left disabled:opacity-70"
            :class="choiceClass(choice)">
            <span class="block font-black text-[#E6F5EE]" :class="choice.big ? 'font-arabic text-4xl text-center' : 'text-lg'" x-text="choice.label"></span>
            <span x-show="choice.hint && !choice.big" class="block text-sm font-bold text-[#A3C7B9] mt-1" :class="choice.hintRtl ? 'font-arabic' : ''" :dir="choice.hintRtl ? 'rtl' : 'ltr'" x-text="choice.hint"></span>
            <span x-show="choice.hint && choice.big" class="block text-center text-xs font-bold text-[#A3C7B9]" x-text="choice.hint"></span>
        </button>
    </template>
</div>
