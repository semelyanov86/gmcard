<script setup lang="ts">
import PremiumOption from '@/components/Promo/PremiumOption.vue';
import { firstErrorOf } from '@/lib/promoForm';
import type { PremiumOptionsAccessModel, PremiumOptionsModel } from '@/types/promo/PremiumOptions';

const props = defineProps<{
    access: PremiumOptionsAccessModel;
    errors: Partial<Record<string, string>>;
}>();

const options = defineModel<PremiumOptionsModel>({ required: true });

const NOT_IN_PLAN = 'Опция не входит в ваш тариф. ';

function change(changes: Partial<PremiumOptionsModel>): void {
    options.value = { ...options.value, ...changes };
}
</script>

<template>
    <section class="mt-8 flex flex-col rounded-2xl bg-white p-8 max-md:p-4">
        <div class="flex w-full flex-row items-center justify-between max-md:flex-col max-md:items-start">
            <h3 class="w-auto font-bold max-md:mb-2 max-md:w-full">Дополнительные опции (зависят от тарифа)</h3>
            <!-- A new tab keeps what is already entered in the form. -->
            <a :href="route('tarif.plans')" target="_blank" rel="noopener" class="w-auto text-blue-700 hover:underline max-md:w-full">
                Смотреть тарифы
            </a>
        </div>
        <div class="my-5 h-px w-full bg-black/20"></div>
        <PremiumOption
            :model-value="options.raise_every_hours"
            label="Поднимать акцию на первое место"
            before="Поднимать акцию на первое место каждые"
            after="ч."
            :hint="`${props.access.can_raise ? '' : NOT_IN_PLAN}От 1 до ${props.access.max_raise_hours} часов. Работает, пока акция активна.`"
            :max="props.access.max_raise_hours"
            :initial="24"
            :is-allowed="props.access.can_raise"
            :error="firstErrorOf(props.errors, 'premium_options.raise_every_hours')"
            @update:model-value="change({ raise_every_hours: $event })"
        />
        <div class="my-5 h-px w-full bg-black/20"></div>
        <PremiumOption
            :model-value="options.restart_for_days"
            label="Автоматически перезапускать акцию после завершения"
            before="Автоматически перезапускать акцию после завершения на"
            after="дн."
            :hint="`${props.access.can_restart ? '' : NOT_IN_PLAN}От 1 до ${props.access.max_restart_days} дней. Перезапуск бесплатный: если по тарифу нет свободного места, акция останется завершённой.`"
            :max="props.access.max_restart_days"
            :initial="7"
            :is-allowed="props.access.can_restart"
            :error="firstErrorOf(props.errors, 'premium_options.restart_for_days')"
            @update:model-value="change({ restart_for_days: $event })"
        />
    </section>
</template>
