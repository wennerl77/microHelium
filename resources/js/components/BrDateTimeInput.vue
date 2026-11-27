<script setup>
import { ref, watch } from 'vue';
import BrDateInput from './BrDateInput.vue';
import { HOURS_24, MINUTES_60, joinIsoDateTime, splitIsoDateTime } from '../lib/datetime.js';

const props = defineProps({
    modelValue: { type: String, default: '' },
    name: { type: String, default: undefined },
    required: { type: Boolean, default: false },
    disabled: { type: Boolean, default: false },
    ariaInvalid: { type: [Boolean, String], default: undefined },
    ariaDescribedby: { type: String, default: undefined },
});

const emit = defineEmits(['update:modelValue']);
const initial = splitIsoDateTime(props.modelValue);
const dateIso = ref(initial.dateIso);
const hour = ref(initial.hour);
const minute = ref(initial.minute);

watch(() => props.modelValue, value => {
    const parts = splitIsoDateTime(value);
    if (parts.dateIso || !value) dateIso.value = parts.dateIso;
    if (parts.hour || !value) hour.value = parts.hour;
    if (parts.minute || !value) minute.value = parts.minute;
});

function emitCombined() {
    emit('update:modelValue', joinIsoDateTime(dateIso.value, hour.value, minute.value));
}

function onDateUpdate(value) {
    dateIso.value = value;
    emitCombined();
}

function onHourChange(event) {
    hour.value = event.target.value;
    emitCombined();
}

function onMinuteChange(event) {
    minute.value = event.target.value;
    emitCombined();
}
</script>

<template>
    <div class="br-datetime-group">
        <BrDateInput
            :model-value="dateIso"
            :name="name"
            :required="required"
            :disabled="disabled"
            :aria-invalid="ariaInvalid"
            :aria-describedby="ariaDescribedby"
            @update:model-value="onDateUpdate"
        />
        <div class="br-time-selects">
            <select
                :value="hour"
                :required="required"
                :disabled="disabled"
                aria-label="Hora (00 a 23)"
                :aria-invalid="ariaInvalid"
                @change="onHourChange"
            >
                <option value="">HH</option>
                <option v-for="hh in HOURS_24" :key="hh" :value="hh">{{ hh }}</option>
            </select>
            <span aria-hidden="true">:</span>
            <select
                :value="minute"
                :required="required"
                :disabled="disabled"
                aria-label="Minuto (00 a 59)"
                :aria-invalid="ariaInvalid"
                @change="onMinuteChange"
            >
                <option value="">MM</option>
                <option v-for="mm in MINUTES_60" :key="mm" :value="mm">{{ mm }}</option>
            </select>
        </div>
    </div>
</template>

<style scoped>
.br-datetime-group {
    display: flex;
    flex-wrap: wrap;
    gap: 0.5rem;
    align-items: center;
}
.br-datetime-group > :first-child {
    flex: 1 1 8.5rem;
    min-width: 8.5rem;
}
.br-time-selects {
    display: flex;
    align-items: center;
    gap: 0.375rem;
    flex-shrink: 0;
}
.br-time-selects select {
    width: 4.5rem;
    font-variant-numeric: tabular-nums;
}
</style>
