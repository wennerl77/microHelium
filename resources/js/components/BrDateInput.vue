<script setup>
import { ref, watch } from 'vue';
import { isoDateToBr, maskBrDate, parseBrDateToIso } from '../lib/datetime.js';

const props = defineProps({
    modelValue: { type: String, default: '' },
    name: { type: String, default: undefined },
    required: { type: Boolean, default: false },
    disabled: { type: Boolean, default: false },
    ariaInvalid: { type: [Boolean, String], default: undefined },
    ariaDescribedby: { type: String, default: undefined },
    ariaLabel: { type: String, default: 'Data (dd/mm/aaaa)' },
});

const emit = defineEmits(['update:modelValue']);
const display = ref(isoDateToBr(props.modelValue));
const inputEl = ref(null);

watch(() => props.modelValue, value => {
    const nextBr = isoDateToBr(value);
    if (value && nextBr && nextBr !== display.value) {
        display.value = nextBr;
    } else if (!value && parseBrDateToIso(display.value)) {
        display.value = '';
    }
});

function validate(el, raw) {
    if (!el) return;
    if (!raw.trim()) {
        el.setCustomValidity('');
        return;
    }
    el.setCustomValidity(parseBrDateToIso(raw) ? '' : 'Informe uma data válida no formato dd/mm/aaaa.');
}

function onInput(event) {
    const masked = maskBrDate(event.target.value);
    display.value = masked;
    event.target.value = masked;
    validate(event.target, masked);
    emit('update:modelValue', parseBrDateToIso(masked) || '');
}

function onBlur(event) {
    validate(event.target, display.value);
}
</script>

<template>
    <input
        ref="inputEl"
        type="text"
        :name="name"
        :value="display"
        inputmode="numeric"
        maxlength="10"
        placeholder="dd/mm/aaaa"
        autocomplete="off"
        :required="required"
        :disabled="disabled"
        :aria-invalid="ariaInvalid"
        :aria-describedby="ariaDescribedby"
        :aria-label="ariaLabel"
        @input="onInput"
        @blur="onBlur"
    >
</template>
